<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData\Concerns;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Password;

/**
 * Nur bei einem Konto, in dem jedes Feld befüllt ist, zeigt sich, ob ein Feld ohne Übersetzung oder ein
 * Geheimnis mit seinem Wert in der Auskunft landet.
 */
trait CreatesFullyPopulatedAccount
{
    private const string PASSWORD = 'correct-horse-battery-staple';

    private const string TWO_FACTOR_SECRET = 'JBSWY3DPEHPK3PXP';

    private const string RECOVERY_CODE = 'recovery-code-one';

    private const string REMEMBER_TOKEN = 'remember-token-value';

    private string $resetToken = '';

    private function fullyPopulatedAccount(): User
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create([
            'password' => self::PASSWORD,
            'profile_photo_path' => 'profile-photos/portrait.jpg',
        ]);
        $user->forceFill([
            'pending_email' => 'neue-adresse@example.org',
            'pending_email_confirm_token_hash' => hash('sha256', 'confirm-token'),
            'pending_email_cancel_token_hash' => hash('sha256', 'cancel-token'),
            'pending_email_sent_at' => now(),
            'password_login_disabled_at' => now(),
            'remember_token' => self::REMEMBER_TOKEN,
            'two_factor_secret' => encrypt(self::TWO_FACTOR_SECRET),
            'two_factor_recovery_codes' => encrypt(json_encode([self::RECOVERY_CODE])),
            'two_factor_confirmed_at' => now(),
        ])->saveOrFail();
        $user->assignRole(RoleName::MEMBER->value, RoleName::ADMIN->value);
        $user->givePermissionTo(PermissionName::USERS_VIEW->value, PermissionName::USERS_APPROVE->value);

        $this->resetToken = Password::broker()->createToken($user);

        return $user;
    }
}
