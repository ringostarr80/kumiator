<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Array-Input auf den Skalar-Feldern (email/password/token/current_password) erreicht
 * Fortifys Controller bzw. die `current_password:web`-Regel, bevor eine
 * String-Grenze greift, und schlägt dort mit einem TypeError zu HTTP 500 fehl.
 * Der vorgeschaltete Guard bzw. `bail` muss stattdessen 422 liefern — auch auf
 * dem öffentlich erreichbaren Registrierungsweg.
 */
final class FortifyScalarInputGuardTest extends TestCase
{
    use RefreshDatabase;

    private const string REGISTER_URL_PATH = '/register';
    private const string LOGIN_URL_PATH = '/login';
    private const string RESET_PASSWORD_URL_PATH = '/reset-password';
    private const string CONFIRM_PASSWORD_URL_PATH = '/user/confirm-password';
    private const string PROFILE_INFORMATION_URL_PATH = '/user/profile-information';
    private const string PASSWORD_URL_PATH = '/user/password';

    #[Test]
    public function registerRejectsArrayEmailInsteadOfCrashing(): void
    {
        $response = $this->postJson(self::REGISTER_URL_PATH, ['email' => ['case@example.com']]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email' => __('validation.string', ['attribute' => 'email'])]);
    }

    /** Die Drossel des Logins liest die Adresse noch vor dem Guard. */
    #[Test]
    public function loginRejectsArrayEmailInsteadOfCrashing(): void
    {
        $response = $this->postJson(self::LOGIN_URL_PATH, ['email' => ['case@example.com'], 'password' => 'password']);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email' => __('validation.string', ['attribute' => 'email'])]);
    }

    #[Test]
    public function resetPasswordRejectsArrayEmailInsteadOfCrashing(): void
    {
        $response = $this->postJson(self::RESET_PASSWORD_URL_PATH, [
            'token' => 'invented-token',
            'email' => ['case@example.com'],
            'password' => 'password',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function resetPasswordRejectsArrayTokenInsteadOfCrashing(): void
    {
        $user = User::factory()->create();
        // Nur mit gültiger Token-Zeile erreicht der Token den Hash-Vergleich;
        // ohne sie scheitert der Reset vorher, der 500 bliebe unentdeckt.
        Password::createToken($user);

        $response = $this->postJson(self::RESET_PASSWORD_URL_PATH, [
            'token' => ['invented-token'],
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function confirmPasswordRejectsArrayPasswordInsteadOfCrashing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(self::CONFIRM_PASSWORD_URL_PATH, ['password' => ['password']]);

        $response->assertStatus(422);
    }

    #[Test]
    public function profileInformationRejectsArrayEmailInsteadOfCrashing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->putJson(self::PROFILE_INFORMATION_URL_PATH, ['email' => ['case@example.com']]);

        $response->assertStatus(422);
    }

    #[Test]
    public function passwordUpdateRejectsArrayCurrentPasswordInsteadOfCrashing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson(self::PASSWORD_URL_PATH, [
            'current_password' => ['password'],
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertStatus(422);
    }

    /**
     * Ohne Passwort-Login prüft eine eigene Regelkette das Feld. Auch dort muss
     * `bail` das Array vor dem Hash-Vergleich abfangen.
     */
    #[Test]
    public function passwordUpdateRejectsArrayCurrentPasswordWithoutPasswordLogin(): void
    {
        $user = User::factory()->create(['password_login_disabled_at' => now()]);

        $response = $this->actingAs($user)->putJson(self::PASSWORD_URL_PATH, [
            'current_password' => ['password'],
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function profileInformationRejectsArrayCurrentPasswordInsteadOfCrashing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->putJson(self::PROFILE_INFORMATION_URL_PATH, [
            'name' => $user->name,
            'email' => 'changed@example.com',
            'current_password' => ['password'],
        ]);

        $response->assertStatus(422);
    }
}
