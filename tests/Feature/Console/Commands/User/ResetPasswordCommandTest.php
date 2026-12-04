<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Enums\ActivityEvent;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\Auth\Contracts\LoginMethodChangerContract;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

final class ResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';
    private const string TEST_NAME = 'John Doe';

    #[Test]
    public function passwordCanBeReset(): void
    {
        User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
            'password' => Hash::make('old-password'),
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'new-password123')
            ->expectsOutputToContain(__('commands.reset_password.success', [
                'name' => self::TEST_NAME,
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $user = User::where('email', self::TEST_EMAIL)->firstOrFail();
        $this->assertTrue(Hash::check('new-password123', $user->password));
    }

    #[Test]
    public function resetPasswordFailsForNonExistentUser(): void
    {
        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function resetPasswordFailsWhenPasswordsDoNotMatch(): void
    {
        User::factory()->create([
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'different-password')
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function resetPasswordFailsWhenPasswordIsTooShort(): void
    {
        User::factory()->create([
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'short')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'short')
            ->assertFailed()
            ->run();
    }

    /**
     * Die Konsole vergibt Passwörter für andere und darf nicht schwächer prüfen
     * als der Reset im Web. Elf Zeichen genügen Laravels Vorgabe, nicht aber
     * der hier gesetzten.
     */
    #[Test]
    public function resetPasswordFollowsTheDefaultPasswordRule(): void
    {
        Password::defaults(static fn (): Password => Password::min(12));
        User::factory()->create([
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'password123')
            ->expectsOutput(__('validation.min.string', ['attribute' => 'password', 'min' => 12]))
            ->assertFailed()
            ->run();
    }

    /**
     * Ein versehentliches Enter soll als fehlendes Passwort gemeldet werden,
     * nicht als falscher Typ oder zu kurz.
     */
    #[Test]
    public function resetPasswordReportsAnEmptyPasswordAsMissing(): void
    {
        User::factory()->create([
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        // Die Konsole liefert die leere Eingabe als `null`, `expectsQuestion()`
        // nimmt nur Strings. Für die Validierung sind beide leer.
        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), '')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), '')
            ->expectsOutput(__('validation.required', ['attribute' => 'password']))
            ->assertFailed()
            ->run();
    }

    /**
     * Der einzige Weg zurück, wenn jemand sein Passwort vergisst, nachdem er die
     * Passwort-Anmeldung abgeschaltet hat: Der Reset-Link erreicht solche Konten
     * nicht mehr.
     */
    #[Test]
    public function resetPasswordTurnsPasswordLoginBackOn(): void
    {
        User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
            'password_login_disabled_at' => now(),
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'new-password123')
            ->expectsConfirmation(__('commands.reset_password.confirm_reenable_password_login'), 'yes')
            ->expectsOutputToContain(__('commands.reset_password.password_login_reenabled'))
            ->assertSuccessful()
            ->run();

        $user = User::where('email', self::TEST_EMAIL)->firstOrFail();
        $this->assertNull($user->password_login_disabled_at);
    }

    /**
     * Ein Konto, das bewusst nur noch per Passkey hineinlässt, soll ein neues
     * Passwort bekommen können, ohne dass dabei still eine Sicherheitseinstellung
     * fällt.
     */
    #[Test]
    public function resetPasswordCanLeavePasswordLoginTurnedOff(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
            'password_login_disabled_at' => now(),
        ]);
        Activity::query()->delete();

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'new-password123')
            ->expectsConfirmation(__('commands.reset_password.confirm_reenable_password_login'), 'no')
            ->expectsOutputToContain(__('commands.reset_password.password_login_kept_disabled'))
            ->assertSuccessful()
            ->run();

        $user->refresh();

        $this->assertTrue(Hash::check('new-password123', $user->password));
        $this->assertNotNull($user->password_login_disabled_at);
        $this->assertSame(
            0,
            Activity::query()->where('event', ActivityEvent::PASSWORD_LOGIN_ENABLED->value)->count(),
        );
    }

    /**
     * Was ein blindes Enter auslöst, entscheidet allein der Default der Frage.
     * `expectsConfirmation` setzt die Antwort und käme daran vorbei, deshalb
     * läuft dieser Fall über einen echten Eingabestrom.
     */
    #[Test]
    public function pressingEnterLeavesPasswordLoginTurnedOff(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
            'password_login_disabled_at' => now(),
        ]);

        /** @var Command $command */
        $command = $this->app->make(Kernel::class)->all()['user:reset-password'];

        $tester = new CommandTester($command);
        $tester->setInputs([self::TEST_EMAIL, 'new-password123', 'new-password123', '']);
        $this->assertSame(Command::SUCCESS, $tester->execute([]));

        $user->refresh();

        $this->assertTrue(Hash::check('new-password123', $user->password));
        $this->assertNotNull($user->password_login_disabled_at);
    }

    #[Test]
    public function resetPasswordStaysQuietWhenPasswordLoginWasNeverOff(): void
    {
        User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'new-password123')
            ->doesntExpectOutputToContain(__('commands.reset_password.password_login_reenabled'))
            ->assertSuccessful()
            ->run();
    }

    /**
     * Abgeschaltet wird der Passwort-Login bei Verdacht. Wer ihn schließt, während
     * der Admin gerade die Passwörter tippt, darf nicht ungefragt wieder mit dem
     * Passwort hineingelassen werden, das der Admin danach durchgibt — die Frage
     * muss den Stand von jetzt sehen, nicht den vom Beginn des Dialogs.
     */
    #[Test]
    public function theQuestionFollowsTheCurrentSwitchNotTheLoadedInstance(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);
        PasskeyCredential::factory()->for($user)->create();

        // Schließt den Schalter, sobald das Kommando seine Instanz geladen hat —
        // der Umschalter lädt die Zeile selbst noch einmal, daher nur beim ersten Mal.
        $closed = false;
        User::retrieved(function () use (&$closed, $user): void {
            if ($closed) {
                return;
            }

            $closed = true;
            app(LoginMethodChangerContract::class)->disablePasswordLogin($user);
        });

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsQuestion(__('commands.reset_password.ask_password'), 'new-password123')
            ->expectsQuestion(__('commands.reset_password.ask_password_confirm'), 'new-password123')
            ->expectsConfirmation(__('commands.reset_password.confirm_reenable_password_login'), 'no')
            ->expectsOutputToContain(__('commands.reset_password.password_login_kept_disabled'))
            ->assertSuccessful()
            ->run();

        $this->assertTrue($user->fresh()?->isPasswordLoginDisabled());
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.reset_password.title');

        $command = $this->artisan('user:reset-password');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }

    protected function tearDown(): void
    {
        // Laravel setzt die Vorgabe zwischen den Tests nicht zurück.
        Password::$defaultCallback = null;

        parent::tearDown();
    }
}
