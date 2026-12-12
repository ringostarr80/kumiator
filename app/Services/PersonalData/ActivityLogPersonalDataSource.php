<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\EmailChangeCancellationReason;
use App\Enums\PersonalDataActivityParty;
use App\Enums\PersonalDataSection;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\Audit\AuditEmailHasher;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Config;

/**
 * Einträge, in denen die Person handelt oder Gegenstand ist. Dazu kommen Einträge ohne beides, die den Hash ihrer
 * aktuellen Adresse oder eines ihrer heutigen Passkeys tragen, etwa fehlgeschlagene Anmeldungen. Zu einer früheren
 * Adresse oder einem entfernten Passkey lassen sie sich nicht mehr zuordnen. Andere Beteiligte erscheinen nur mit
 * ihrer Rolle
 * (ADR-0010): Wer an ihrem Konto gehandelt hat, als Admin, ein anderes Konto, an dem sie gehandelt hat, ohne ID
 * und Änderungen.
 */
final readonly class ActivityLogPersonalDataSource implements PersonalDataSourceContract
{
    /**
     * Zusatzangaben, die zu jemand anderem gehören können: IP-Adresse und Browser stammen von dem, der es versucht
     * hat, der Konsolen-Akteur nennt den Betreiber, und der Hash des Ziels einer abgewiesenen Berechtigung kann
     * ein anderes Konto bezeichnen.
     */
    private const array FOREIGN_PROPERTIES = ['ip', 'user_agent', 'cli_actor', 'target_id_hash'];

    private const int JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    public function section(): PersonalDataSection
    {
        return PersonalDataSection::ACTIVITY_LOG;
    }

    /**
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array
    {
        return [Activity::class];
    }

    public function collect(User $user): PersonalDataSectionData
    {
        $rows = [];

        foreach (self::entries($user) as $activity) {
            $subject = self::subject($activity, $user);
            $isOtherAccount = $subject === PersonalDataActivityParty::OTHER_ACCOUNT->value;

            $rows[] = [
                'created_at' => $activity->created_at?->toIso8601String(),
                'channel' => $activity->log_name,
                'event' => $activity->event,
                'description' => $activity->description,
                'causer' => self::causer($activity, $user)?->value,
                'subject' => $subject,
                'subject_id' => $isOtherAccount ? null : $activity->subject_id,
                'attribute_changes' => $isOtherAccount ? null : self::json($activity->attribute_changes),
                'properties' => self::json($activity->properties?->except(self::FOREIGN_PROPERTIES)),
            ];
        }

        return new PersonalDataSectionData($rows, [
            'days' => Config::integer('activitylog.clean_after_days'),
            'forensic_days' => Config::integer('activitylog.clean_after_days_forensic'),
        ]);
    }

    /**
     * @return Collection<int, Activity>
     */
    private static function entries(User $user): Collection
    {
        $emailHash = AuditEmailHasher::hash($user->email);
        $credentialIdHashes = [];

        foreach ($user->passkeyCredentials()->get() as $passkey) {
            $credentialIdHashes[] = PasskeyCredential::credentialIdHash($passkey->credential_id);
        }

        return Activity::query()
            ->where(static function (Builder $query) use ($user, $emailHash, $credentialIdHashes): void {
                $query->whereMorphedTo('causer', $user)
                    ->orWhereMorphedTo('subject', $user)
                    ->orWhereIn('properties->credential_id_hash', $credentialIdHashes);

                // Ohne Hash fiele die Bedingung zu `IS NULL` zusammen und träfe jeden Eintrag ohne Hash.
                if ($emailHash !== null) {
                    $query->orWhere('properties->email_hash', $emailHash);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Auf der Konsole nimmt der Marker den Verursacher heraus, dort handelt der Betreiber. Abgelaufene
     * E-Mail-Änderungen bricht dagegen ein geplanter Befehl ab, dabei handelt niemand.
     */
    private static function causer(Activity $activity, User $user): ?PersonalDataActivityParty
    {
        if ($activity->causer_type === null) {
            $properties = $activity->properties;

            return $properties !== null
                && $properties->has('cli_actor')
                && $properties->get('cancelled_via') !== EmailChangeCancellationReason::TTL_EXPIRED->value
                ? PersonalDataActivityParty::ADMIN
                : null;
        }

        return self::is($user, $activity->causer_type, $activity->causer_id)
            ? PersonalDataActivityParty::SELF
            : PersonalDataActivityParty::ADMIN;
    }

    /**
     * Gegenstände, die kein Konto sind, erscheinen mit ihrem Alias aus der Morph-Map. Ohne Gegenstand ist der
     * Alias leer.
     */
    private static function subject(Activity $activity, User $user): ?string
    {
        if ($activity->subject_type !== $user->getMorphClass()) {
            return $activity->subject_type;
        }

        return self::is($user, $activity->subject_type, $activity->subject_id)
            ? PersonalDataActivityParty::SELF->value
            : PersonalDataActivityParty::OTHER_ACCOUNT->value;
    }

    private static function is(User $user, string $type, ?int $id): bool
    {
        return $type === $user->getMorphClass() && $id === $user->id;
    }

    /**
     * @param BaseCollection<array-key, mixed>|null $values
     */
    private static function json(?BaseCollection $values): ?string
    {
        return $values === null || $values->isEmpty()
            ? null
            : $values->toJson(self::JSON_FLAGS);
    }
}
