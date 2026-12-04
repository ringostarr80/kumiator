<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\Role;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class AssignCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';

    #[Test]
    public function roleCanBeAssignedToUser(): void
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        Role::findOrCreate(RoleName::ADMIN->value);
        Role::findOrCreate(RoleName::MEMBER->value);

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.assign_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain($user->name)
            ->assertSuccessful()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertTrue($freshUser->hasRole(RoleName::ADMIN->value));
    }

    #[Test]
    public function assignRoleFailsForNonExistentUser(): void
    {
        Role::findOrCreate(RoleName::ADMIN->value);

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function assignRoleFailsWhenNoRolesExist(): void
    {
        User::factory()->create(['email' => self::TEST_EMAIL]);

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.assign_role.no_roles'))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function assignRoleKeepsExistingRoles(): void
    {
        Role::findOrCreate(RoleName::ADMIN->value);
        Role::findOrCreate(RoleName::MEMBER->value);

        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        $user->assignRole(RoleName::MEMBER->value);
        Activity::query()->delete();

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.assign_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->assertSuccessful()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertTrue($freshUser->hasAllRoles([RoleName::ADMIN->value, RoleName::MEMBER->value]));

        // Das Audit hält nur die neue Rolle fest, die vorhandene bleibt unberührt.
        $attached = $this->roleActivities($user, ActivityEvent::ROLE_ATTACHED);
        $this->assertCount(1, $attached);
        $this->assertSame([RoleName::ADMIN->value], $attached->first()?->properties?->toArray()['roles'] ?? null);
        $this->assertCount(0, $this->roleActivities($user, ActivityEvent::ROLE_DETACHED));
    }

    #[Test]
    public function assigningRoleTheUserAlreadyHasChangesNothing(): void
    {
        Role::findOrCreate(RoleName::ADMIN->value);
        Role::findOrCreate(RoleName::MEMBER->value);

        $user = User::factory()->create(['email' => self::TEST_EMAIL]);
        $user->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.assign_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain(__('commands.assign_role.already_assigned', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::ADMIN->value,
            ]))
            ->assertSuccessful()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame([RoleName::ADMIN->value], $freshUser->getRoleNames()->all());

        // Spatie meldet die Zuweisung auch ohne Änderung, das Audit erhielte einen Scheineintrag.
        $this->assertCount(0, $this->roleActivities($user, ActivityEvent::ROLE_ATTACHED));
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.assign_role.title');

        $command = $this->artisan('role:assign');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }

    /**
     * @return Collection<int, Activity>
     */
    private function roleActivities(User $user, ActivityEvent $event): Collection
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::ROLE->value)
            ->where('event', $event->value)
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->get();
    }
}
