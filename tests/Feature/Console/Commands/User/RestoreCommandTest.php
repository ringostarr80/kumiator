<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Models\User;
use App\Services\User\Contracts\UserSoftDeleterContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

final class RestoreCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';

    #[Test]
    public function softDeletedUserCanBeRestored(): void
    {
        $user = User::factory()->create(['name' => 'John Doe', 'email' => self::TEST_EMAIL]);
        $user->deleteOrFail();

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.common.trashed_user_found', [
                'name' => 'John Doe',
                'email' => self::TEST_EMAIL,
                'deleted_at' => $user->deleted_at?->format('d.m.Y H:i') ?? '',
            ]))
            ->expectsOutputToContain(__('commands.restore_user.hint'))
            ->expectsConfirmation(__('commands.restore_user.confirm_restore'), 'yes')
            ->expectsOutputToContain(__('commands.restore_user.success', [
                'name' => 'John Doe',
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $restored = User::where('email', self::TEST_EMAIL)->first();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
    }

    /**
     * Soft-Delete entfernt Rollen-/Permission-Pivots bewusst nicht — eine
     * sensible Direkt-Permission wie `activity-log.view` gilt nach dem
     * Restore sofort wieder. Der Output muss das sichtbar machen, damit der
     * Admin die Wiederherstellung bewusst auch als Privilegien-Restore
     * entscheidet.
     */
    #[Test]
    public function restoreHintsThatPermissionsApplyAgain(): void
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        Permission::findOrCreate('activity-log.view');
        $user->givePermissionTo('activity-log.view');
        $user->deleteOrFail();

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.restore_user.permissions_hint'))
            ->expectsConfirmation(__('commands.restore_user.confirm_restore'), 'yes')
            ->assertSuccessful()
            ->run();

        $restored = User::where('email', self::TEST_EMAIL)->first();
        $this->assertNotNull($restored);
        $this->assertTrue($restored->hasPermissionTo('activity-log.view'));
    }

    /**
     * Die Löschung verwirft das Passwort. Wer wiederherstellt, muss wissen, dass
     * das Konto sich damit nicht mehr wie zuvor anmeldet.
     */
    #[Test]
    public function restoreHintsThatTheFormerPasswordNoLongerApplies(): void
    {
        $user = User::factory()->create([
            'email' => self::TEST_EMAIL,
            'password' => Hash::make('old-password'),
        ]);

        app(UserSoftDeleterContract::class)->softDelete($user);

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.restore_user.password_hint'))
            ->expectsConfirmation(__('commands.restore_user.confirm_restore'), 'yes')
            ->assertSuccessful()
            ->run();

        $restored = User::where('email', self::TEST_EMAIL)->first();
        $this->assertNotNull($restored);
        $this->assertFalse(Hash::check('old-password', $restored->password));
    }

    #[Test]
    public function restoreCanBeCancelled(): void
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        $user->deleteOrFail();

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.restore_user.confirm_restore'), 'no')
            ->expectsOutputToContain(__('commands.common.aborted'))
            ->assertSuccessful()
            ->run();

        $stillTrashed = User::onlyTrashed()->where('email', self::TEST_EMAIL)->first();
        $this->assertNotNull($stillTrashed);
        $this->assertNotNull($stillTrashed->deleted_at);
    }

    #[Test]
    public function restoreFailsForActiveUser(): void
    {
        User::factory()->create(['email' => self::TEST_EMAIL]);

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.restore_user.not_trashed', ['email' => self::TEST_EMAIL]))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function restoreFailsForUnknownUser(): void
    {
        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.restore_user.not_trashed', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    /**
     * Zwischen Suche und Bestätigung kann ein anderer Admin das Konto schon
     * wiederhergestellt haben. Der Admin soll dann erfahren, warum nichts
     * geschah, statt eine Exception zu sehen.
     */
    #[Test]
    public function restoreFailsWhenAnotherRestoreWonDuringTheConfirmation(): void
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        $user->deleteOrFail();

        // Der andere Admin ist fertig, sobald der Befehl das Konto gefunden hat —
        // jeder Restore lädt die Zeile selbst noch einmal, daher nur beim ersten Mal.
        $restored = false;
        User::retrieved(function () use (&$restored, $user): void {
            if ($restored) {
                return;
            }

            $restored = true;
            app(UserSoftDeleterContract::class)->restore($user);
        });

        $command = $this->artisan('user:restore');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsConfirmation(__('commands.restore_user.confirm_restore'), 'yes')
            ->expectsOutputToContain(__('commands.restore_user.not_trashed', ['email' => self::TEST_EMAIL]))
            ->assertFailed()
            ->run();
    }
}
