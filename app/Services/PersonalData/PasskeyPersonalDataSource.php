<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\PersonalDataSection;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;

/**
 * Ein Passkey enthält kein Geheimnis: Der private Schlüssel bleibt auf dem Gerät, gespeichert ist nur der
 * öffentliche. Die Zeile nennt deshalb jede Spalte bis auf den Verweis auf das Konto.
 */
final readonly class PasskeyPersonalDataSource implements PersonalDataSourceContract
{
    public function section(): PersonalDataSection
    {
        return PersonalDataSection::PASSKEYS;
    }

    /**
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array
    {
        return [PasskeyCredential::class];
    }

    public function collect(User $user): PersonalDataSectionData
    {
        $rows = [];

        foreach ($user->passkeyCredentials()->orderBy('id')->get() as $passkey) {
            $rows[] = [
                'id' => $passkey->id,
                'uuid' => $passkey->uuid,
                'name' => $passkey->name,
                'credential_id' => $passkey->credential_id,
                'credential_public_key' => $passkey->credential_public_key,
                'counter' => $passkey->counter,
                'transports' => $passkey->transports === null
                    ? null
                    : implode(', ', $passkey->transports),
                'backup_eligible' => $passkey->backup_eligible,
                'backup_state' => $passkey->backup_state,
                'aaguid' => $passkey->aaguid,
                'last_used_at' => $passkey->last_used_at?->toIso8601String(),
                'created_at' => $passkey->created_at->toIso8601String(),
                'updated_at' => $passkey->updated_at->toIso8601String(),
            ];
        }

        return new PersonalDataSectionData($rows);
    }
}
