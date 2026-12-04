<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class ListingCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTIVE_USER_NAME = 'Active User';
    private const string DATETIME_FORMAT = 'd.m.Y H:i';
    private const string DELETED_USER_NAME = 'Deleted User';

    #[Test]
    public function usersAreListed(): void
    {
        $role = Role::findOrCreate(RoleName::ADMIN->value);
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);
        $user->assignRole($role);

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                ],
                [
                    [
                        'John Doe',
                        'john@example.com',
                        RoleName::ADMIN->value,
                        '✓',
                        '✓',
                        $user->created_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->expectsOutputToContain(__('commands.list_users.total', ['count' => 1]))
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function userWithoutRoleShowsDash(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe']);

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                ],
                [
                    [
                        'Jane Doe',
                        $user->email,
                        '—',
                        '✓',
                        '✓',
                        $user->created_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function userWithSeveralRolesShowsAllSortedByName(): void
    {
        // `member` zuerst angelegt und zugewiesen, damit die Reihenfolge aus der
        // Datenbank nicht zufällig schon die sortierte ist.
        $member = Role::findOrCreate(RoleName::MEMBER->value);
        $admin = Role::findOrCreate(RoleName::ADMIN->value);
        $user = User::factory()->create(['name' => 'Jane Doe']);
        $user->assignRole($member, $admin);

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                ],
                [
                    [
                        'Jane Doe',
                        $user->email,
                        RoleName::ADMIN->value . ', ' . RoleName::MEMBER->value,
                        '✓',
                        '✓',
                        $user->created_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function unverifiedUserShowsCross(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Unverified User']);

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                ],
                [
                    [
                        'Unverified User',
                        $user->email,
                        '—',
                        '✗',
                        '✓',
                        $user->created_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function unapprovedUserShowsCross(): void
    {
        $user = User::factory()->unapproved()->create(['name' => 'Unapproved User']);

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                ],
                [
                    [
                        'Unapproved User',
                        $user->email,
                        '—',
                        '✓',
                        '✗',
                        $user->created_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function noUsersShowsInfoMessage(): void
    {
        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutputToContain(__('commands.list_users.no_users'))
            ->doesntExpectOutputToContain(__('commands.list_users.total', ['count' => 0]))
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function softDeletedUsersAreHiddenByDefault(): void
    {
        User::factory()->create(['name' => self::ACTIVE_USER_NAME]);
        $deleted = User::factory()->create(['name' => self::DELETED_USER_NAME]);
        $deleted->deleteOrFail();

        $command = $this->artisan('user:list');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutputToContain(__('commands.list_users.total', ['count' => 1]))
            ->doesntExpectOutputToContain(self::DELETED_USER_NAME)
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function withTrashedFlagShowsActiveAndDeletedUsers(): void
    {
        $active = User::factory()->create(['name' => self::ACTIVE_USER_NAME]);
        $deleted = User::factory()->create(['name' => self::DELETED_USER_NAME]);
        $deleted->deleteOrFail();
        $deleted->refresh();

        $command = $this->artisan('user:list', ['--with-trashed' => true]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                    __('commands.list_users.header_deleted_at'),
                ],
                [
                    [
                        self::ACTIVE_USER_NAME,
                        $active->email,
                        '—',
                        '✓',
                        '✓',
                        $active->created_at?->format(self::DATETIME_FORMAT),
                        '—',
                    ],
                    [
                        '🗑 Deleted User',
                        $deleted->email,
                        '—',
                        '✓',
                        '✓',
                        $deleted->created_at?->format(self::DATETIME_FORMAT),
                        $deleted->deleted_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->expectsOutputToContain(__('commands.list_users.total', ['count' => 2]))
            ->assertSuccessful()
            ->run();
    }

    #[Test]
    public function onlyTrashedFlagShowsOnlyDeletedUsers(): void
    {
        User::factory()->create(['name' => self::ACTIVE_USER_NAME]);
        $deleted = User::factory()->create(['name' => self::DELETED_USER_NAME]);
        $deleted->deleteOrFail();
        $deleted->refresh();

        $command = $this->artisan('user:list', ['--only-trashed' => true]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsTable(
                [
                    __('commands.list_users.header_name'),
                    __('commands.list_users.header_email'),
                    __('commands.list_users.header_role'),
                    __('commands.list_users.header_verified'),
                    __('commands.list_users.header_approved'),
                    __('commands.list_users.header_created_at'),
                    __('commands.list_users.header_deleted_at'),
                ],
                [
                    [
                        '🗑 Deleted User',
                        $deleted->email,
                        '—',
                        '✓',
                        '✓',
                        $deleted->created_at?->format(self::DATETIME_FORMAT),
                        $deleted->deleted_at?->format(self::DATETIME_FORMAT),
                    ],
                ],
            )
            ->expectsOutputToContain(__('commands.list_users.total', ['count' => 1]))
            ->doesntExpectOutputToContain(self::ACTIVE_USER_NAME)
            ->assertSuccessful()
            ->run();
    }

    /**
     * Name und Adresse stammen aus der Selbstregistrierung. Steuersequenzen
     * oder Formatter-Tags darin verfälschten die Liste, nach der der Admin
     * Konten freigibt.
     */
    #[Test]
    public function userDataCannotControlTheTerminal(): void
    {
        User::factory()->create([
            'name' => "\u{2066}<href=https://evil.test>Opfer</>\e[2K\u{202E}",
            'email' => '"<fg=red>x</>"@example.com',
        ]);

        Artisan::call('user:list');
        $output = Artisan::output();

        $this->assertStringContainsString('<href=https://evil.test>Opfer</>[2K', $output);
        $this->assertStringContainsString('"<fg=red>x</>"@example.com', $output);
        $this->assertStringNotContainsString("\e", $output);
        $this->assertStringNotContainsString("\u{202E}", $output);
        $this->assertStringNotContainsString("\u{2066}", $output);
    }
}
