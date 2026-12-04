<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\ActivityFailureReason;
use App\Enums\EmailChangeCancellationReason;
use App\Models\User;
use App\Notifications\EmailChangeRequestedNotification;
use App\Notifications\EmailChangeTargetTakenNotification;
use App\Notifications\VerifyEmailChangeNotification;
use App\Services\Audit\AuditEmailHasher;
use App\Services\User\Contracts\UserEmailChangerContract;
use App\Services\User\Exceptions\EmailChangeConflictException;
use App\Services\User\Exceptions\EmailChangeTargetNotEligibleException;
use App\Services\User\Exceptions\EmailChangeTokenExpiredException;
use App\Services\User\Exceptions\EmailChangeTokenInvalidException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Facades\Activity;
use Spatie\Activitylog\Support\ActivityLogger;

/**
 * Konkretes Verfahren der zweistufigen E-Mail-Änderung. Siehe Contract für
 * den Lebenszyklus und die Begründung der Sicherheits-Entscheidungen.
 *
 * Klartext-Tokens: je Aktion ein eigener `bin2hex(random_bytes(32))`-Token
 * (64 Hex-Zeichen) — der Confirm-Token geht in die Mail an die NEUE, der
 * Cancel-Token in die Mail an die ALTE Adresse. Getrennt, damit die
 * Cancel-Mail niemanden zum Bestätigen befähigt (siehe Contract).
 * Persistiert wird ausschließlich `hash('sha256', $plainToken)` je Spalte;
 * der Klartext wandert nur durch die URL in der Mail. Bei Confirm/Cancel
 * wird der eingehende URL-Parameter erneut gehasht und nur gegen die Spalte
 * der jeweiligen Aktion verglichen — `hash_equals` ist hier nicht zwingend
 * notwendig (Hash-Lookup über `where(...)->first()` verrät keine
 * Teil-Treffer), aber auch nicht schädlich; wir bleiben beim einfachen
 * Equality-Lookup.
 */
final class UserEmailChanger implements UserEmailChangerContract
{
    private const TOKEN_TTL_MINUTES = 60;
    private const HOLDER_NOTICE_DECAY_SECONDS = 3_600;

    public function requestChange(User $user, string $newEmail): void
    {
        $plainConfirmToken = bin2hex(random_bytes(32));
        $plainCancelToken = bin2hex(random_bytes(32));

        // Pending-State und sein Audit-Eintrag gemeinsam klammern: wirft der
        // Insert, darf kein Pending-Wechsel ohne Spur zurückbleiben.
        DB::transaction(function () use ($user, $newEmail, $plainConfirmToken, $plainCancelToken): void {
            $supersededEmail = $user->pending_email;

            if ($supersededEmail !== null) {
                // Der Overwrite unten beendet einen laufenden Antrag, ohne dass
                // er je bestätigt oder abgebrochen wurde. Ohne dieses Event
                // bliebe er im Log offen: `email_changed` trägt bewusst keine
                // Properties, sodass sich aus zwei `email_change_requested` mit
                // verschiedenem Ziel-Hash nicht mehr ablesen ließe, welcher der
                // beiden durchging. Causer ist hier — anders als bei den
                // übrigen Abbruch-Gründen — bekannt: derselbe re-authentifizierte
                // User, der den neuen Antrag stellt.
                Activity::useLog(ActivityChannel::AUTH->value)
                    ->event(ActivityEvent::EMAIL_CHANGE_CANCELLED->value)
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties([
                        'pending_email_hash' => AuditEmailHasher::hash($supersededEmail),
                        'cancelled_via' => EmailChangeCancellationReason::SUPERSEDED_BY_NEW_REQUEST->value,
                    ])
                    ->log('');
            }

            $user->forceFill([
                'pending_email' => $newEmail,
                'pending_email_confirm_token_hash' => hash('sha256', $plainConfirmToken),
                'pending_email_cancel_token_hash' => hash('sha256', $plainCancelToken),
                'pending_email_sent_at' => Carbon::now(),
            ])->saveOrFail();

            // DSGVO Art. 5(1)(c): `pending_email` kann eine fremde Adresse sein
            // (Tippfehler des Antragstellers, oder ein Angreifer auf einem
            // übernommenen Konto, der gegen eine Wegwerf-Adresse wechselt).
            // Klartext-Speicherung über 365 Tage wäre Datenverarbeitung Dritter
            // ohne Rechtsgrundlage. Hash erlaubt Korrelation (wiederholte
            // Versuche an dieselbe Zieladresse), ohne den Klartext zu halten —
            // dasselbe Muster wie `login_failed` (siehe `AuditEmailHasher`).
            Activity::useLog(ActivityChannel::AUTH->value)
                ->event(ActivityEvent::EMAIL_CHANGE_REQUESTED->value)
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties(['pending_email_hash' => AuditEmailHasher::hash($newEmail)])
                ->log('');
        });

        // Gehört die Adresse schon einem anderen Konto, trüge der Confirm-Link
        // den Namen des Antragstellers in ein fremdes Postfach und scheiterte
        // beim Bestätigen ohnehin am Konflikt. Der Inhaber erfährt stattdessen
        // nur, dass jemand seine Adresse eintragen wollte. Der Antrag selbst
        // läuft wie bei einer freien Adresse, sonst verriete das Profil, ob
        // eine Adresse vergeben ist. Ein ausgetretenes Konto schreibt der
        // Verein nicht mehr an.
        $holder = User::queryByEmail($newEmail)
            ->withTrashed()
            ->whereKeyNot($user->getKey())
            ->first();

        // `Notification::locale()` aus `SetLocale` gilt nur für den nächsten
        // Versand. Ohne eigene Sprache rendert der Worker jede weitere Mail
        // dieses Antrags in `APP_LOCALE` — auch die Warnung an die alte Adresse.
        $locale = App::getLocale();

        // Mail-Versand erst nach dem Commit: ein nicht-rollbackbarer
        // Seiteneffekt. Rollt die Transaktion zurück, darf kein Confirm-/Cancel-
        // Link für einen nicht persistierten Pending-Wechsel rausgehen.
        if ($holder === null) {
            Notification::route('mail', $newEmail)->notify(
                (new VerifyEmailChangeNotification($user, $plainConfirmToken, $newEmail))->locale($locale),
            );
        } elseif (!$holder->trashed()) {
            // Mehrere Anträge, auch von verschiedenen Mitgliedern, sollen den
            // Inhaber nicht fortlaufend anschreiben. Überzählige Hinweise
            // entfallen still; der Antragsteller sieht ohnehin nicht, ob einer
            // verschickt wurde.
            $holderNoticeKey = 'email-change-target-notice:' . $holder->id;

            // Hochzählen und Prüfen in einem Schritt: Getrennt läsen
            // gleichzeitige Anträge alle denselben Stand und kämen alle durch.
            if (RateLimiter::hit($holderNoticeKey, self::HOLDER_NOTICE_DECAY_SECONDS) <= 1) {
                $holder->notify((new EmailChangeTargetTakenNotification())->locale($locale));
            }
        }

        Notification::route('mail', $user->email)->notify(
            (new EmailChangeRequestedNotification($user, $plainCancelToken, $newEmail))->locale($locale),
        );
    }

    public function recordRequestFailed(
        User $user,
        ?string $attemptedEmail,
        ActivityFailureReason $failureReason,
    ): void {
        Activity::useLog(ActivityChannel::AUTH->value)
            ->event(ActivityEvent::EMAIL_CHANGE_REQUEST_FAILED->value)
            ->causedBy($user)
            ->performedOn($user)
            ->withProperties([
                'failure_reason' => $failureReason->value,
                'pending_email_hash' => AuditEmailHasher::hash($attemptedEmail),
            ])
            ->log('');
    }

    public function confirmChange(string $plainToken): User
    {
        $user = $this->resolveUserByToken($plainToken, 'pending_email_confirm_token_hash');

        if ($user === null) {
            $this->recordCancelTokenOnConfirm($plainToken);

            throw new EmailChangeTokenInvalidException();
        }

        if ($this->isExpired($user)) {
            // Konsolidiert auf `cancelChangeForUser()`: erzeugt einen
            // `email_change_cancelled`-Eintrag mit `cancelled_via='expired_on_confirm'`
            // (parallel zu `ttl_expired` aus dem cron-Pfad `cancelExpired()`).
            // Damit ist die State-Mutation `clearPendingFields()` durchgängig
            // auditiert — vorher gab es eine stille Mutation ohne Log.
            $this->cancelChangeForUser($user, EmailChangeCancellationReason::EXPIRED_ON_CONFIRM);
            throw new EmailChangeTokenExpiredException();
        }

        if ($user->trashed()) {
            // Keine State-Mutation, aber forensisch relevant: jemand mit
            // Token-Zugriff versucht, einen gelöschten Account zu reaktivieren.
            // Eigener Event-Code (kein `cancelled`-Eintrag), weil nichts
            // abgebrochen wird — der Pending-State bleibt unverändert, der
            // Account ist nur nicht mehr eligible.
            Activity::useLog(ActivityChannel::AUTH->value)
                ->event(ActivityEvent::EMAIL_CHANGE_CONFIRMATION_REJECTED->value)
                ->causedByAnonymous()
                ->performedOn($user)
                ->withProperties(['reason' => 'target_not_eligible'])
                ->log('');

            throw new EmailChangeTargetNotEligibleException();
        }

        $pendingEmail = $user->pending_email;

        // `withTrashed()`: auch ein soft-gelöschter Halter blockiert den
        // Tausch — er kann per Restore zurückkommen, und der DB-Unique-Index
        // verbietet das Duplikat ohnehin. Ohne den Scope liefe der Save unten
        // in eine unbehandelte Unique-Verletzung statt in den Conflict-Pfad.
        $taken = User::query()
            ->withTrashed()
            ->where('email', $pendingEmail)
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($taken) {
            // Analog zum expired-Pfad: State-Mutation via `cancelChangeForUser()`
            // mit `cancelled_via='target_taken_on_confirm'`. Dokumentiert sowohl
            // den Confirm-Fehlversuch als auch die durchgeführte Bereinigung
            // der `pending_email*`-Felder in einem einzigen Eintrag.
            $this->cancelChangeForUser($user, EmailChangeCancellationReason::TARGET_TAKEN_ON_CONFIRM);
            throw new EmailChangeConflictException();
        }

        try {
            // Swap und sein `email_changed`-Audit gemeinsam klammern: wirft der
            // Insert nach dem committeten Swap, bliebe eine sicherheitsrelevante
            // Identitätsänderung committet, aber unauditiert (DSGVO Art. 32) —
            // bei bereits verbrauchtem Token. Der Rollback hält den Token gültig.
            DB::transaction(function () use ($user, $pendingEmail): void {
                $user->forceFill([
                    'email' => $pendingEmail,
                    'email_verified_at' => Carbon::now(),
                    'pending_email' => null,
                    'pending_email_confirm_token_hash' => null,
                    'pending_email_cancel_token_hash' => null,
                    'pending_email_sent_at' => null,
                ])->saveOrFail();

                // Bewusst keine Properties: `subject` und `causer` zeigen beide
                // auf den User selbst, der Vorgang ist damit eindeutig
                // zuordenbar. Die alte Adresse 365 Tage zusätzlich vorzuhalten
                // geht über Art. 5(1)(c) Datenminimierung hinaus.
                Activity::useLog(ActivityChannel::AUTH->value)
                    ->event(ActivityEvent::EMAIL_CHANGED->value)
                    ->causedBy($user)
                    ->performedOn($user)
                    ->log('');
            });
        } catch (UniqueConstraintViolationException) {
            // Race zwischen der `exists()`-Prüfung oben und diesem Save: ein
            // paralleler Confirm hat die Zieladresse zwischenzeitlich belegt.
            // Der Unique-Index ist die eigentliche Serialisierung — die rohe
            // Verletzung in denselben Conflict-Pfad wie die Vorprüfung
            // übersetzen. `refresh()` verwirft die dirty, aber nicht
            // persistierten `email`/`pending_*`-Attribute: sonst loggte
            // `cancelChangeForUser()` einen leeren `pending_email`-Hash und
            // liefe beim eigenen Save erneut in den Unique-Index.
            $user->refresh();
            $this->cancelChangeForUser($user, EmailChangeCancellationReason::TARGET_TAKEN_ON_CONFIRM);

            throw new EmailChangeConflictException();
        }

        return $user;
    }

    public function cancelChange(string $plainToken): void
    {
        $user = $this->resolveUserByToken($plainToken, 'pending_email_cancel_token_hash');

        if ($user === null) {
            return;
        }

        $this->cancelChangeForUser($user, EmailChangeCancellationReason::RECIPIENT_REVOKED);
    }

    public function cancelExpired(): int
    {
        $cutoff = Carbon::now()->subMinutes(self::TOKEN_TTL_MINUTES);

        $expired = User::query()
            ->withTrashed()
            ->whereNotNull('pending_email_confirm_token_hash')
            ->where('pending_email_sent_at', '<', $cutoff)
            ->get();

        foreach ($expired as $user) {
            $this->cancelChangeForUser($user, EmailChangeCancellationReason::TTL_EXPIRED);
        }

        return $expired->count();
    }

    public function cancelOpenChange(User $user, EmailChangeCancellationReason $reason): void
    {
        if ($user->pending_email_confirm_token_hash === null) {
            return;
        }

        $this->cancelChangeForUser($user, $reason, anonymousCauser: false);
    }

    /**
     * Über einen Link aus der Mail hat nicht unbedingt geklickt, wer gerade
     * angemeldet ist, und beim Ablauf handelt niemand. Diese Abbrüche bleiben
     * deshalb anonym.
     */
    private function cancelChangeForUser(
        User $user,
        EmailChangeCancellationReason $cancelledVia,
        bool $anonymousCauser = true,
    ): void {
        $pendingEmail = $user->pending_email;

        // Feld-Bereinigung und ihr Audit-Eintrag gemeinsam klammern: wirft der
        // Insert, darf der Pending-State nicht halb geräumt zurückbleiben.
        DB::transaction(function () use ($user, $pendingEmail, $cancelledVia, $anonymousCauser): void {
            $this->clearPendingFields($user);

            // Nur der Hash: `pending_email` würde sonst eine ggf. fremde
            // Adresse (siehe `requestChange()`-Kommentar) 365 Tage halten.
            Activity::useLog(ActivityChannel::AUTH->value)
                ->event(ActivityEvent::EMAIL_CHANGE_CANCELLED->value)
                ->when($anonymousCauser, static fn (ActivityLogger $logger) => $logger->causedByAnonymous())
                ->performedOn($user)
                ->withProperties([
                    'pending_email_hash' => AuditEmailHasher::hash($pendingEmail),
                    'cancelled_via' => $cancelledVia->value,
                ])
                ->log('');
        });
    }

    /**
     * Trifft ein am Confirm-Endpoint eingereichter Token die CANCEL-Spalte,
     * versucht jemand mit Einsicht in die Hinweis-Mail der alten Adresse zu
     * bestätigen statt abzubrechen — exakt das Angriffsmuster, gegen das die
     * Token-Trennung schützt, und damit ein starkes Forensik-Signal. Keine
     * State-Mutation; der Aufrufer antwortet weiterhin mit dem
     * undifferenzierten Invalid-View, damit der Audit-Eintrag kein
     * Token-Oracle über die Response erzeugt.
     *
     * Komplett unbekannte Tokens (auch kein Treffer in der Cancel-Spalte)
     * bleiben bewusst ohne Audit-Eintrag: Ohne Causer, performedOn oder
     * korrelierbare Property (anders als `login_failed` mit E-Mail-Hash)
     * wäre der Eintrag forensisch wertlos und würde durch Bot-Scans nur
     * Rauschen erzeugen. Brute-Force-Schutz gehört auf Rate-Limit-Ebene,
     * nicht ins Activity-Log.
     */
    private function recordCancelTokenOnConfirm(string $plainToken): void
    {
        $user = $this->resolveUserByToken($plainToken, 'pending_email_cancel_token_hash');

        if ($user === null) {
            return;
        }

        Activity::useLog(ActivityChannel::AUTH->value)
            ->event(ActivityEvent::EMAIL_CHANGE_CONFIRMATION_REJECTED->value)
            ->causedByAnonymous()
            ->performedOn($user)
            ->withProperties(['reason' => 'cancel_token_on_confirm'])
            ->log('');
    }

    private function resolveUserByToken(string $plainToken, string $tokenHashColumn): ?User
    {
        $hash = hash('sha256', $plainToken);

        return User::query()
            ->withTrashed()
            ->where($tokenHashColumn, $hash)
            ->first();
    }

    private function isExpired(User $user): bool
    {
        $sentAt = $user->pending_email_sent_at;

        if ($sentAt === null) {
            return true;
        }

        return $sentAt->lt(Carbon::now()->subMinutes(self::TOKEN_TTL_MINUTES));
    }

    private function clearPendingFields(User $user): void
    {
        $user->forceFill([
            'pending_email' => null,
            'pending_email_confirm_token_hash' => null,
            'pending_email_cancel_token_hash' => null,
            'pending_email_sent_at' => null,
        ])->saveOrFail();
    }
}
