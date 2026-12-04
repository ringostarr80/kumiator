<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class DisableTwoFactorCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';
    private const string TEST_NAME = 'John Doe';

    #[Test]
    public function twoFactorCanBeDisabled(): void
    {
        $user = $this->createUserWithTwoFactor();

        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.disable_two_factor.confirm_disable'), 'yes')
            ->expectsOutputToContain(
                __('commands.disable_two_factor.success', [
                    'name' => self::TEST_NAME,
                    'email' => self::TEST_EMAIL,
                ]),
            )
            ->assertSuccessful()
            ->run();

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    /**
     * Am Namen merkt der Admin vor der Rückfrage, ob die getippte Adresse zum gemeinten Konto
     * gehört.
     */
    #[Test]
    public function userIsNamedBeforeTheConfirmation(): void
    {
        $this->createUserWithTwoFactor();

        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutput(__('commands.common.user_found', [
                'name' => self::TEST_NAME,
                'email' => self::TEST_EMAIL,
            ]))
            ->expectsConfirmation(__('commands.disable_two_factor.confirm_disable'), 'no')
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function disableCanBeCancelled(): void
    {
        $user = $this->createUserWithTwoFactor();

        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.disable_two_factor.confirm_disable'), 'no')
            ->expectsOutputToContain(__('commands.common.aborted'))
            ->assertSuccessful()
            ->run();

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNotNull($user->two_factor_confirmed_at);
    }

    #[Test]
    public function disableWithoutEnabledTwoFactorShowsWarning(): void
    {
        User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(
                __('commands.disable_two_factor.not_enabled', [
                    'name' => self::TEST_NAME,
                    'email' => self::TEST_EMAIL,
                ]),
            )
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function disableTwoFactorForNonExistentUserFails(): void
    {
        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(
                __('commands.common.not_found', ['email' => 'unknown@example.com']),
            )
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.disable_two_factor.title');

        $command = $this->artisan('user:disable-2fa');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }

    private function createUserWithTwoFactor(): User
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        $enableAction = app(EnableTwoFactorAuthentication::class);
        $enableAction($user, force: true);
        $user->forceFill(['two_factor_confirmed_at' => now()])->saveOrFail();

        return $user;
    }
}
