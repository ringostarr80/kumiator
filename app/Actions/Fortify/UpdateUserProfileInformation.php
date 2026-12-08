<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Models\User;
use App\Rules\DisplayText;
use App\Services\Upload\Contracts\ProfilePhotoOptimizerContract;
use App\Services\Upload\Contracts\UploadLimitResolverContract;
use App\Services\Upload\Exceptions\ProfilePhotoOptimizationException;
use App\Services\Upload\Exceptions\ProfilePhotoStorageException;
use App\Services\User\Contracts\UserEmailChangerContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;
use Spatie\Activitylog\Facades\Activity;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    use DetectsFailedCurrentPassword;

    private const EMAIL_CHANGE_MAX_REQUESTS = 5;
    private const EMAIL_CHANGE_DECAY_SECONDS = 3_600;

    public function __construct(
        private readonly UserEmailChangerContract $emailChanger,
        private readonly UploadLimitResolverContract $uploadLimitResolver,
        private readonly ProfilePhotoOptimizerContract $profilePhotoOptimizer,
        private readonly Timebox $timebox,
    ) {
    }

    /**
     * Validate and update the given user's profile information.
     *
     * Der Name wird unmittelbar gespeichert; ein E-Mail-Wechsel löst den
     * zweistufigen Deferred-Flow im `UserEmailChanger`-Service aus — die
     * `email`-Spalte am User wird erst beim Klick auf den Confirm-Link
     * (Mail an die neue Adresse) getauscht. Bis dahin bleibt die alte
     * Adresse für Login + Recovery aktiv (Hijack-Schutz, Tippfehler-Sicherheit).
     *
     * @param array<string, mixed> $input
     */
    public function update(User $user, array $input): void
    {
        $photoMaxKilobytes = $this->uploadLimitResolver->resolveProfilePhotoLimit()->kilobytes();
        $acceptedExtensions = $this->uploadLimitResolver->resolveProfilePhotoAcceptedExtensions();

        // Auf die kanonische Form ziehen, bevor irgendetwas sie liest: Der
        // Änderungs-Vergleich und der Abgleich mit bestehenden Konten müssen
        // dieselbe Normalform benutzen, die auch gespeichert wird.
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = User::normalizeEmail($input['email']);
        }

        // Eine reine Schreibweisen-Abweichung der eigenen Adresse ist KEINE
        // Änderung und darf weder Re-Auth noch den Deferred-Flow auslösen.
        $newEmail = $input['email'] ?? null;
        $emailChanged = !is_string($newEmail) || $newEmail !== $user->email;

        try {
            Validator::make($input, [
                'name' => [
                    'required',
                    'string',
                    'max:255',
                    // Nur ein geänderter Name: Ein gespeicherter, den die Regel ablehnt,
                    // sperrte sonst jedes Speichern des Profils, auch von Foto und Adresse.
                    Rule::when(
                        ($input['name'] ?? null) !== $user->name,
                        [DisplayText::RULE],
                    ),
                ],
                // Kein `unique`: Die Meldung verriete jedem Mitglied, ob eine
                // Adresse vergeben ist. Den Konflikt fängt der Wechsel selbst ab.
                'email' => ['required', 'email', 'max:255'],
                'photo' => ['nullable', 'mimes:' . implode(',', $acceptedExtensions), 'max:' . $photoMaxKilobytes],
                // Re-Auth nur beim E-Mail-Wechsel: Eine gekaperte Session darf
                // den Deferred-Flow nicht anstoßen können — der Confirm-Link
                // ginge an die Angreifer-Adresse, und der erfolgreiche Confirm
                // entwertet den Cancel-Link der alten Adresse sofort.
                'current_password' => $emailChanged
                    ? $this->currentPasswordRules($user, $input)
                    : ['nullable', 'string'],
            ], [
                'current_password.required' => __('app.email_change_current_password_required'),
            ])->validateWithBag('updateProfileInformation');
        } catch (ValidationException $e) {
            $this->recordFailedCurrentPasswordCheck($user, $input, $e);

            throw $e;
        }

        // Jeder Antrag verschickt Mails an eine frei eingegebene Adresse; ohne
        // Deckel ließe sich so jedes Postfach fortlaufend anschreiben. Vor dem
        // Foto-Upload, damit ein abgewiesener Antrag nichts speichert.
        if ($emailChanged) {
            $throttleKey = 'email-change-request:' . $user->id;

            // Hochzählen und Prüfen in einem Schritt: Getrennt läsen
            // gleichzeitige Anträge alle denselben Stand und kämen alle durch.
            if (RateLimiter::hit($throttleKey, self::EMAIL_CHANGE_DECAY_SECONDS) > self::EMAIL_CHANGE_MAX_REQUESTS) {
                throw ValidationException::withMessages([
                    'email' => __('app.email_change_too_many_requests'),
                ])->errorBag('updateProfileInformation');
            }
        }

        // Validierung oben erzwingt `string` für beide Felder.
        /** @var string $name */
        $name = $input['name'];

        /** @var string $email */
        $email = $input['email'];

        // Alten Pfad snapshotten: Die Datei dahinter wird erst NACH einem
        // erfolgreichen Commit gelöscht (s. unten), nicht synchron in der
        // Transaktion — ein Rollback könnte sie sonst nicht wiederherstellen.
        $previousPhotoPath = $this->stringOrNull($user->getAttribute('profile_photo_path'));

        // Die neue Foto-Datei VOR der Transaktion auf die Platte legen: ein
        // Datei-Schreibvorgang ist nicht rückrollbar und gehört darum nicht in
        // die DB-Transaktion. In der Transaktion wird nur der Pfad-Zeiger atomar
        // mit Name + E-Mail-Antrag umgelegt.
        $photoDisk = $user->profilePhotoDiskName();
        $newPhotoPath = $this->storeProfilePhoto($input['photo'] ?? null, $photoDisk);

        // Denselben Entscheid, der oben die Re-Auth-Regel setzt, an den
        // Deferred-Flow durchreichen (null = keine Änderung) — ein zweiter
        // Vergleich gegen $user->email könnte von der Re-Auth-Pflicht abweichen.
        $emailChangeRequest = $emailChanged
            ? $email
            : null;

        $committed = false;

        try {
            // Atomar: Foto-Pfad, Name und der Deferred-E-Mail-Antrag (samt ihrer
            // Audit-Einträge) committen gemeinsam oder gar nicht. Sonst bliebe bei
            // einem Fehler im E-Mail-Schritt ein bereits gespeicherter und
            // auditierter Foto-Pfad oder ein hängender `pending_email`-Teilzustand
            // zurück. Die Confirm-/Cancel-Mails sind `ShouldQueueAfterCommit` und
            // gehen damit erst nach erfolgreichem Commit raus — ein Rollback
            // verschickt keine Mail für eine nicht persistierte Änderung.
            $atomicUpdate = function () use (
                $user,
                $name,
                $emailChangeRequest,
                $newPhotoPath,
                $previousPhotoPath,
                &$committed,
            ): void {
                // Sobald der PDO-Commit durch ist, ist die neue Datei die
                // persistierte — ab hier darf der Rollback-Arm sie nicht mehr
                // löschen. Der Callback läuft vor den ShouldQueueAfterCommit-
                // Pushes des E-Mail-Wechsels (früher registriert); scheitert danach
                // ein solcher Push, ist der Commit längst erfolgt.
                DB::afterCommit(function () use (&$committed): void {
                    $committed = true;
                });

                $this->persistProfileChanges($user, $name, $emailChangeRequest, $newPhotoPath, $previousPhotoPath);
            };

            // Die neue Adresse entscheidet, ob der Antrag einen Bestätigungslink,
            // einen Hinweis an den Inhaber oder nichts an sie verschickt; ohne
            // Mindestdauer verriete das die Antwortzeit. Um die Transaktion statt
            // in ihr, damit das Warten keine Schreibsperre hält und die Mails nach
            // dem Commit mitzählen. Ohne neue Adresse gibt es nichts zu verbergen.
            $this->timebox->call(
                static fn () => DB::transaction($atomicUpdate),
                $emailChanged ? Config::integer('auth.timebox_duration') : 0,
            );
        } catch (\Throwable $e) {
            // Nur bei echtem Rollback aufräumen: zeigt die DB nach dem Fehler
            // wieder auf das alte Foto, muss die neue Datei weg, sonst verwaist
            // sie. Ist der Commit dagegen schon durch und erst ein
            // After-Commit-Seiteneffekt (Mail-Push) gescheitert, bleibt die
            // committete Datei — ihr Pfad ist persistiert.
            if (!$committed && $newPhotoPath !== null) {
                Storage::disk($photoDisk)->delete($newPhotoPath);
            }

            throw $e;
        }

        // Erst nach erfolgreichem Commit: die alte, jetzt ersetzte Datei löschen.
        if ($newPhotoPath !== null && $previousPhotoPath !== null) {
            Storage::disk($photoDisk)->delete($previousPhotoPath);
        }
    }

    private function storeProfilePhoto(mixed $photo, string $disk): ?string
    {
        if (!$photo instanceof UploadedFile) {
            return null;
        }

        // Optimierung VOR der Transaktion: schlägt der Bomben-/Decode-Schutz
        // an, wird das als Feld-Validierung gemeldet, ohne dafür eine (leere)
        // Transaktion zu öffnen. Nicht das Original speichern: der Optimizer
        // rechnet das Foto auf ein quadratisches AVIF-Thumbnail herunter
        // (inkl. EXIF-Korrektur). Pixel-/Decode-/Encode-Fehler bestehen
        // `mimes:`+`max:`, sind aber kein Server-Defekt: Die Maße liegen erst
        // nach dem Decode vor — als Feld-Fehler melden, nicht als HTTP 500.
        try {
            $optimizedPhoto = $this->profilePhotoOptimizer->optimize($photo);
        } catch (ProfilePhotoOptimizationException $e) {
            throw ValidationException::withMessages([
                'photo' => $e->getMessage(),
            ])->errorBag('updateProfileInformation');
        }

        $storedPath = $optimizedPhoto->storePublicly('profile-photos', ['disk' => $disk]);

        // Der Optimizer gibt das Thumbnail in einer tempnam()-Datei zurück,
        // die PHP nicht selbst wegräumt (kein $_FILES-Upload). storePublicly()
        // kopiert per Stream — ohne dieses Löschen bliebe pro Upload eine
        // verwaiste AVIF-Datei in sys_get_temp_dir() liegen.
        File::delete($optimizedPhoto->getRealPath());

        if ($storedPath === false) {
            // Die Disk läuft auf `throw => false`, ein Schreibfehler (Platte
            // voll, S3 down) liefert also `false`. Nicht still als „kein Foto"
            // behandeln: sonst committen Name/E-Mail, die UI meldet Erfolg und
            // das Foto fehlt kommentarlos. Hart abbrechen (vor der Transaktion,
            // nichts committet), damit der Infra-Fehler als reportete 500 sichtbar wird.
            throw new ProfilePhotoStorageException('Failed to store the profile photo.');
        }

        return $storedPath;
    }

    /**
     * Schreibt Foto-Pfad, Name und den Deferred-E-Mail-Antrag innerhalb der
     * aufrufenden `update()`-Transaktion — die Atomaritäts- und
     * After-Commit-Begründung steht dort.
     */
    private function persistProfileChanges(
        User $user,
        string $name,
        ?string $emailChangeRequest,
        ?string $newPhotoPath,
        ?string $previousPhotoPath,
    ): void {
        if ($newPhotoPath !== null) {
            $user->forceFill(['profile_photo_path' => $newPhotoPath])->saveOrFail();

            Activity::useLog(ActivityChannel::USER->value)
                ->event(ActivityEvent::PROFILE_PHOTO_UPDATED->value)
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'profile_photo_path' => $newPhotoPath,
                    'previous_profile_photo_path' => $previousPhotoPath,
                ])
                ->log('');
        }

        $user->forceFill(['name' => $name])->saveOrFail();

        if ($emailChangeRequest !== null) {
            $this->emailChanger->requestChange($user, $emailChangeRequest);
        }
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_string($value)
            ? $value
            : null;
    }

    /**
     * Auditiert NUR die geprüften Fehlschläge der Re-Auth — den Mismatch des
     * aktuellen Passworts und das korrekte Passwort an einem Konto mit
     * abgeschaltetem Passwort-Login (beides Forensik-Signale für eine gekaperte
     * Session) —, nicht den `required`-Verstoß: Der ist ein UX-Eingabefehler
     * ohne Sicherheitsaussage. Audit-Symmetrie zum
     * `password_update_failed`-Event beim Passwort-Wechsel.
     *
     * Das Schreiben delegiert an den `UserEmailChanger`-Service, weil dort
     * alle `email_change_*`-Audits inkl. des E-Mail-Hashings liegen — Actions
     * dürfen den konkreten `AuditEmailHasher` laut Architektur-Regel nicht
     * direkt nutzen.
     *
     * @param array<string, mixed> $input
     */
    private function recordFailedCurrentPasswordCheck(User $user, array $input, ValidationException $e): void
    {
        $failureReason = $this->failedCurrentPasswordReason($e);

        if ($failureReason === null) {
            return;
        }

        $attemptedEmail = $input['email'] ?? null;

        $this->emailChanger->recordRequestFailed(
            $user,
            is_string($attemptedEmail) ? $attemptedEmail : null,
            $failureReason,
        );
    }
}
