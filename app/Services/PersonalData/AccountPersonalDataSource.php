<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\PersonalDataSection;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use Illuminate\Support\Carbon;

/**
 * Das Konto mit seinen Rollen, einzeln vergebenen Rechten und einem offenen Link zum Zurücksetzen. Die
 * Zuordnung von Rollen und Rechten hat kein eigenes Model, der Guard-Test sieht sie nicht. Diese Quelle deckt
 * sie deshalb ausdrücklich ab.
 *
 * Die Zeile entsteht Feld für Feld statt über `toArray()`, damit jede neue Spalte bewusst als Datum oder als
 * Geheimnis eingeordnet wird. Geheimnisse erscheinen nur als gespeichert oder nicht: Der Person sagen die Werte
 * nichts, eine verlorene Datei wäre aber ein Schlüssel zum Konto. Wo zu einem Geheimnis ein Zeitpunkt
 * gespeichert ist, steht er als eigenes Feld daneben.
 */
final readonly class AccountPersonalDataSource implements PersonalDataSourceContract
{
    public function section(): PersonalDataSection
    {
        return PersonalDataSection::ACCOUNT;
    }

    /**
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array
    {
        return [User::class, PasswordResetToken::class];
    }

    public function collect(User $user): PersonalDataSectionData
    {
        $resetToken = PasswordResetToken::query()->find($user->email);

        return new PersonalDataSectionData([[
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => self::timestamp($user->email_verified_at),
            'pending_email' => $user->pending_email,
            'pending_email_confirm_token_hash' => $user->pending_email_confirm_token_hash !== null,
            'pending_email_cancel_token_hash' => $user->pending_email_cancel_token_hash !== null,
            'pending_email_sent_at' => self::timestamp($user->pending_email_sent_at),
            'approved_at' => self::timestamp($user->approved_at),
            'password' => $user->getAuthPassword() !== '',
            'password_changed_at' => self::timestamp($user->password_changed_at),
            'password_login_disabled_at' => self::timestamp($user->password_login_disabled_at),
            'remember_token' => $user->getRememberToken() !== '',
            'two_factor_secret' => $user->two_factor_secret !== null,
            'two_factor_recovery_codes' => $user->two_factor_recovery_codes !== null,
            'two_factor_confirmed_at' => self::timestamp($user->two_factor_confirmed_at),
            'webauthn_user_handle' => $user->webauthn_user_handle,
            'profile_photo_path' => $user->profile_photo_path,
            'roles' => $user->getRoleNames()->sort()->implode(', '),
            'permissions' => $user->getDirectPermissions()->pluck('name')->sort()->implode(', '),
            'password_reset_token' => $resetToken !== null,
            'password_reset_requested_at' => self::timestamp($resetToken?->created_at),
            'created_at' => self::timestamp($user->created_at),
            'updated_at' => self::timestamp($user->updated_at),
            'deleted_at' => self::timestamp($user->deleted_at),
        ]]);
    }

    /**
     * `two_factor_confirmed_at` und der Zeitpunkt des Reset-Links haben keinen Cast. Sie kommen je nach Weg als
     * Zeichenkette oder als Datum.
     */
    private static function timestamp(mixed $value): ?string
    {
        return Carbon::make($value)?->toIso8601String();
    }
}
