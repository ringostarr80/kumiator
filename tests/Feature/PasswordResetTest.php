<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const string FORGOT_PASSWORD_URL_PATH = '/forgot-password';
    private const string RESET_PASSWORD_URL_PATH = '/reset-password';
    private const string UNKNOWN_EMAIL = 'unknown@example.com';

    /**
     * Der Token-Lookup läuft über die Adresse. Faltete die Spalte Akzente, öffnete das Token für `muller@`
     * auch das Konto von `müller@`: Beide sind verschiedene Konten, die Hash-Prüfung bestünde trotzdem.
     */
    #[Test]
    public function aTokenDoesNotOpenTheAccountOfALookalikeAddress(): void
    {
        $holder = User::factory()->create(['email' => 'muller@example.com']);
        $target = User::factory()->create(['email' => 'müller@example.com']);

        $this->post(self::RESET_PASSWORD_URL_PATH, [
            'token' => Password::broker()->createToken($holder),
            'email' => $target->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertSessionHasErrors('email');

        $target->refresh();

        $this->assertFalse(Hash::check('brand-new-password', $target->password));
    }

    #[Test]
    public function resetPasswordLinkScreenCanBeRendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        $response = $this->get(self::FORGOT_PASSWORD_URL_PATH);

        $response->assertStatus(200);
    }

    #[Test]
    public function resetPasswordLinkCanBeRequested(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post(self::FORGOT_PASSWORD_URL_PATH, [
            'email' => $user->email,
        ]);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    #[Test]
    public function resetPasswordScreenCanBeRendered(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post(self::FORGOT_PASSWORD_URL_PATH, [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) {
                $response = $this->get('/reset-password/' . $notification->token);

                $response->assertStatus(200);

                return true;
            },
        );
    }

    #[Test]
    public function passwordCanBeResetWithValidToken(): void
    {
        if (! Features::enabled(Features::resetPasswords())) {
            $this->markTestSkipped('Password updates are not enabled.');
        }

        Notification::fake();

        $user = User::factory()->create();

        $this->post(self::FORGOT_PASSWORD_URL_PATH, [
            'email' => $user->email,
        ]);

        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use ($user) {
                $response = $this->post('/reset-password', [
                    'token' => $notification->token,
                    'email' => $user->email,
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ]);

                $response->assertSessionHasNoErrors();

                return true;
            },
        );
    }

    /**
     * Wiche die Antwort ab, verriete sie einem Unbeteiligten, ob zur Adresse ein
     * Konto besteht.
     */
    #[Test]
    public function unknownAddressAnswersLikeAKnownOne(): void
    {
        Notification::fake();

        $response = $this->post(self::FORGOT_PASSWORD_URL_PATH, ['email' => self::UNKNOWN_EMAIL]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status', __('passwords.sent'));
        Notification::assertNothingSent();
    }

    /**
     * Die Sperrfrist des Brokers gilt nur für bekannte Adressen; eine eigene
     * Meldung für sie verriete dasselbe.
     */
    #[Test]
    public function repeatedRequestAnswersLikeTheFirst(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(self::FORGOT_PASSWORD_URL_PATH, ['email' => $user->email]);
        $response = $this->post(self::FORGOT_PASSWORD_URL_PATH, ['email' => $user->email]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status', __('passwords.sent'));
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    #[Test]
    public function resetWithUnknownAddressAnswersLikeAnInvalidToken(): void
    {
        $user = User::factory()->create();

        $unknownResponse = $this->post(self::RESET_PASSWORD_URL_PATH, $this->resetInput(self::UNKNOWN_EMAIL));
        $knownResponse = $this->post(self::RESET_PASSWORD_URL_PATH, $this->resetInput($user->email));

        $unknownResponse->assertSessionHasErrors(['email' => __('passwords.token')]);
        $knownResponse->assertSessionHasErrors(['email' => __('passwords.token')]);
    }

    /**
     * Für eine Registrierung, die jemand anderes angelegt haben kann, ist der
     * Reset der Weg, auf dem der Inhaber des Postfachs die Adresse mit dem
     * eigenen Passwort bestätigt.
     */
    #[Test]
    public function resetConfirmsAnUnverifiedAddress(): void
    {
        $user = User::factory()->unverified()->create();

        $this->post(self::RESET_PASSWORD_URL_PATH, [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($user->refresh()->hasVerifiedEmail());
        $this->assertSame(
            1,
            Activity::query()
                ->where('event', 'email_verified')
                ->where('causer_id', $user->getKey())
                ->where('subject_id', $user->getKey())
                ->count(),
        );
    }

    #[Test]
    #[DataProvider('approvalStateProvider')]
    public function resetTellsWhetherTheAccountAwaitsApproval(bool $approved, string $status): void
    {
        $user = User::factory()->create(['approved_at' => $approved ? now() : null]);

        $this->post(self::RESET_PASSWORD_URL_PATH, [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('status', __($status));
    }

    /**
     * Fortify verlangt beim Einlösen nur, dass überhaupt ein Passwort kommt.
     * Länge und Bestätigung prüft allein die Action.
     */
    #[Test]
    public function resetRejectsAPasswordThatBreaksThePasswordRules(): void
    {
        $user = User::factory()->create();

        $this->post(self::RESET_PASSWORD_URL_PATH, [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    #[Test]
    public function resetLinkRequestIsRateLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::FORGOT_PASSWORD_URL_PATH, ['email' => self::UNKNOWN_EMAIL])
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', __('passwords.sent'));
        }

        $this->post(self::FORGOT_PASSWORD_URL_PATH, ['email' => self::UNKNOWN_EMAIL])->assertTooManyRequests();
    }

    #[Test]
    public function resetIsRateLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(self::RESET_PASSWORD_URL_PATH, $this->resetInput(self::UNKNOWN_EMAIL))
                ->assertSessionHasErrors(['email' => __('passwords.token')]);
        }

        $this->post(self::RESET_PASSWORD_URL_PATH, $this->resetInput(self::UNKNOWN_EMAIL))->assertTooManyRequests();
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function approvalStateProvider(): iterable
    {
        yield 'freigeschaltet' => [true, 'passwords.reset'];
        yield 'nicht freigeschaltet' => [false, 'app.password_set_pending_approval_message'];
    }

    /**
     * @return array<string, string>
     */
    private function resetInput(string $email): array
    {
        return [
            'token' => 'invented-token',
            'email' => $email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
    }
}
