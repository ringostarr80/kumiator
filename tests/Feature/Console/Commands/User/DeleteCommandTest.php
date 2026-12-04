<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Models\User;
use App\Services\User\Contracts\UserSoftDeleterContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class DeleteCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';

    #[Test]
    public function userCanBeDeleted(): void
    {
        User::factory()->create(['name' => 'John Doe', 'email' => self::TEST_EMAIL]);

        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.common.user_found', [
                'name' => 'John Doe',
                'email' => self::TEST_EMAIL,
            ]))
            ->expectsConfirmation(__('commands.delete_user.confirm_delete'), 'yes')
            ->expectsOutputToContain(__('commands.delete_user.success', [
                'name' => 'John Doe',
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertNull(User::where('email', self::TEST_EMAIL)->first());
    }

    #[Test]
    public function userDeletionCanBeCancelled(): void
    {
        User::factory()->create(['email' => self::TEST_EMAIL]);

        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.delete_user.confirm_delete'), 'no')
            ->expectsOutputToContain(__('commands.common.aborted'))
            ->assertSuccessful()
            ->run();

        $this->assertNotNull(User::where('email', self::TEST_EMAIL)->first());
    }

    #[Test]
    public function deleteUserFailsForNonExistentUser(): void
    {
        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    /**
     * Zwischen Suche und Bestätigung kann ein anderer Admin das Konto schon
     * gelöscht haben. Der Admin soll dann erfahren, warum nichts geschah,
     * statt eine Exception zu sehen.
     */
    #[Test]
    public function deleteFailsWhenAnotherDeleteWonDuringTheConfirmation(): void
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);

        // Der andere Admin ist fertig, sobald der Befehl das Konto gefunden hat —
        // jedes Löschen lädt die Zeile selbst noch einmal, daher nur beim ersten Mal.
        $deleted = false;
        User::retrieved(function () use (&$deleted, $user): void {
            if ($deleted) {
                return;
            }

            $deleted = true;
            app(UserSoftDeleterContract::class)->softDelete($user);
        });

        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.delete_user.confirm_delete'), 'yes')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => self::TEST_EMAIL]))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.delete_user.title');

        $command = $this->artisan('user:delete');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }
}
