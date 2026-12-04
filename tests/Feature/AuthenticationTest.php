<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const string LOGIN_URL_PATH = '/login';
    private const string DEFAULT_IP = '127.0.0.1';
    private const int LOGIN_DECAY_SECONDS = 60;
    private const string TWO_FACTOR_CHALLENGE_URL_PATH = '/two-factor-challenge';

    #[Test]
    public function loginScreenCanBeRendered(): void
    {
        $response = $this->get(self::LOGIN_URL_PATH);

        $response->assertStatus(200);
    }

    #[Test]
    public function usersCanAuthenticateUsingTheLoginScreen(): void
    {
        $user = User::factory()->create();

        $response = $this->post(self::LOGIN_URL_PATH, [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    #[Test]
    public function usersCanNotAuthenticateWithInvalidPassword(): void
    {
        $user = User::factory()->create();

        $this->post(self::LOGIN_URL_PATH, [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    #[Test]
    public function unknownEmailLoginRunsDummyHashAgainstTimingEnumeration(): void
    {
        // Die Antwortzeit selbst ist hier nicht messbar (BCRYPT_ROUNDS=4 in
        // der Test-Umgebung, ~1 ms gegen Request-Rauschen) — der Spy pinnt
        // stattdessen die Invariante, dass auch der Unbekannt-Pfad genau
        // einen KDF-Lauf ausführt. Bewusste Ausnahme von der
        // Mocks-vermeiden-Regel.
        $hash = Hash::spy();

        $this->post(self::LOGIN_URL_PATH, [
            'email' => 'unbekannt@example.com',
            'password' => 'irrelevant-password',
        ]);

        $this->assertGuest();
        $hash->shouldHaveReceived('make')->once();
    }

    #[Test]
    public function unapprovedUsersCanNotAuthenticate(): void
    {
        $user = User::factory()->unapproved()->create();

        $this->post(self::LOGIN_URL_PATH, [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => __('app.login_pending_approval_message')]);

        $this->assertGuest();
    }

    #[Test]
    public function loginIsThrottledAfterFiveAttempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin('owner@example.com')->assertSessionHasErrors('email');
        }

        $this->failLogin('owner@example.com')->assertTooManyRequests();
    }

    /**
     * Mehrere Mitglieder hinter einer IP, etwa im WLAN des Vereinsheims, teilten
     * sich sonst die fünf Versuche.
     */
    #[Test]
    public function exhaustedAttemptsDoNotThrottleAnotherAccountOnTheSameIp(): void
    {
        $this->exhaustLoginAttempts('owner@example.com');

        $this->failLogin('member@example.com')->assertSessionHasErrors('email');
    }

    /**
     * Wer ein Konto von seinem Anschluss aus durchprobiert, sperrte sonst den
     * Inhaber an dessen Anschluss mit aus.
     */
    #[Test]
    public function exhaustedAttemptsDoNotThrottleTheSameAccountFromAnotherIp(): void
    {
        $this->exhaustLoginAttempts('owner@example.com', '203.0.113.7');

        $this->failLogin('owner@example.com', '198.51.100.1')->assertSessionHasErrors('email');
    }

    /**
     * Ohne Trenner ergäben beide Paare denselben Schlüssel
     * `owner@example.com192.0.2.15`: Ein frei gewählter Name sperrte dann ein
     * Konto an einem fremden Anschluss.
     */
    #[Test]
    public function aNameThatAbsorbsPartOfTheIpDoesNotShareTheLimit(): void
    {
        $this->exhaustLoginAttempts('owner@example.com1', '92.0.2.15');

        $this->failLogin('owner@example.com', '192.0.2.15')->assertSessionHasErrors('email');
    }

    /**
     * Schon ein einzelner IPv6-Anschluss verfügt in der Regel über ein ganzes
     * /64-Netz. Zählte jede Adresse darin neu, riete er unbegrenzt weiter.
     */
    #[Test]
    public function exhaustedAttemptsThrottleTheWholeIpv6Network(): void
    {
        $this->exhaustLoginAttempts('owner@example.com', '2001:db8:1:2::1');

        $this->failLogin('owner@example.com', '2001:db8:1:2:ff00::2')->assertTooManyRequests();
    }

    /**
     * Ein gröberes Netz sperrte den Inhaber mit aus, sobald er darin sitzt.
     */
    #[Test]
    public function exhaustedAttemptsDoNotThrottleTheNeighbouringIpv6Network(): void
    {
        $this->exhaustLoginAttempts('owner@example.com', '2001:db8:1:2::1');

        $this->failLogin('owner@example.com', '2001:db8:1:3::1')->assertSessionHasErrors('email');
    }

    /**
     * Bei IPv4 ist die Adresse der Anschluss, die Nachbarn im selben Netz
     * gehören anderen.
     */
    #[Test]
    public function exhaustedAttemptsDoNotThrottleTheNeighbouringIpv4Address(): void
    {
        $this->exhaustLoginAttempts('owner@example.com', '203.0.113.7');

        $this->failLogin('owner@example.com', '203.0.113.8')->assertSessionHasErrors('email');
    }

    /**
     * Hinter einem Proxy, der per Unix-Socket weiterreicht, ist die Client-IP
     * keine IP.
     */
    #[Test]
    public function aLoginWithoutAValidClientIpIsStillChecked(): void
    {
        $this->failLogin('owner@example.com', 'unix:')->assertSessionHasErrors('email');
    }

    /**
     * Ein gedrosselter Versuch kostet keinen Hash-Vergleich. Schriebe jeder einen
     * Eintrag, füllte ein Angreifer die Forensik-Tabelle im Takt seiner Requests.
     */
    #[Test]
    public function aThrottledLoginIsRecordedOncePerWindow(): void
    {
        $this->exhaustLoginAttempts('owner@example.com');
        $this->assertSame(1, $this->recordedLockouts());

        $this->failLogin('owner@example.com')->assertTooManyRequests();
        $this->assertSame(1, $this->recordedLockouts());
    }

    #[Test]
    public function theNextWindowIsRecordedAgain(): void
    {
        $this->exhaustLoginAttempts('owner@example.com');
        $this->travel(self::LOGIN_DECAY_SECONDS)->seconds();

        $this->exhaustLoginAttempts('owner@example.com');

        $this->assertSame(2, $this->recordedLockouts());
    }

    /**
     * Die erste Sperre fällt in die letzte Sekunde des Fensters. Ohne
     * eingefrorene Zeit verstriche das Fenster schon vor ihr.
     */
    #[Test]
    public function aLateLockoutDoesNotSwallowTheNextWindow(): void
    {
        $this->freezeTime();

        for ($i = 0; $i < 5; $i++) {
            $this->failLogin('owner@example.com');
        }

        $this->travel(self::LOGIN_DECAY_SECONDS - 1)->seconds();
        $this->failLogin('owner@example.com')->assertTooManyRequests();
        $this->travel(1)->seconds();

        $this->exhaustLoginAttempts('owner@example.com');

        $this->assertSame(2, $this->recordedLockouts());
    }

    /**
     * Sonst verschluckte die Sperre an einem Konto die an jedem anderen.
     */
    #[Test]
    public function everyThrottledAccountIsRecorded(): void
    {
        $this->exhaustLoginAttempts('owner@example.com');
        $this->exhaustLoginAttempts('member@example.com');

        $this->assertSame(2, $this->recordedLockouts());
    }

    /**
     * Ein sechsstelliger Code wäre ohne Drossel in Reichweite eines
     * Rateangriffs.
     */
    #[Test]
    public function twoFactorChallengeIsThrottledAfterFiveAttempts(): void
    {
        $user = User::factory()->create();
        $user->forceFill([
            'two_factor_secret' => encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey()),
            'two_factor_confirmed_at' => now(),
        ])->saveOrFail();

        $this->withSession(['login.id' => $user->getKey()]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(self::TWO_FACTOR_CHALLENGE_URL_PATH, ['code' => 'invalid'])->assertSessionHasErrors('code');
        }

        $this->post(self::TWO_FACTOR_CHALLENGE_URL_PATH, ['code' => 'invalid'])->assertTooManyRequests();
    }

    /**
     * Prüft die Sperre mit, sonst bewiese das Durchkommen danach nichts.
     */
    private function exhaustLoginAttempts(string $email, string $ip = self::DEFAULT_IP): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->failLogin($email, $ip);
        }

        $this->failLogin($email, $ip)->assertTooManyRequests();
    }

    /**
     * @phpstan-impure
     */
    private function recordedLockouts(): int
    {
        return Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'login_locked_out')
            ->count();
    }

    /**
     * @return TestResponse<\Illuminate\Http\Response>
     */
    private function failLogin(string $email, string $ip = self::DEFAULT_IP): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post(self::LOGIN_URL_PATH, [
            'email' => $email,
            'password' => 'wrong-password',
        ]);
    }
}
