<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\Role;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class RevokeCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'john@example.com';

    #[Test]
    public function roleCanBeRevokedFromUser(): void
    {
        // Eine Rolle, die das Konto nicht hat, darf nicht zur Auswahl stehen.
        Role::findOrCreate('editor');
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.revoke_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain(__('commands.revoke_role.success', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::ADMIN->value,
            ]))
            ->assertSuccessful()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame([RoleName::MEMBER->value], $freshUser->getRoleNames()->all());

        $detached = $this->roleActivities($user, ActivityEvent::ROLE_DETACHED);
        $this->assertCount(1, $detached);
        $this->assertSame([RoleName::ADMIN->value], $detached->first()?->properties?->toArray()['roles'] ?? null);
        $this->assertCount(0, $this->roleActivities($user, ActivityEvent::ROLE_ATTACHED));
    }

    #[Test]
    public function revokeRoleFailsForNonExistentUser(): void
    {
        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.com']))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function revokeRoleFailsForUserWithoutRoles(): void
    {
        $user = $this->userWithRoles();

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.revoke_role.no_roles', [
                'name' => $user->name,
                'email' => $user->email,
            ]))
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function lastRoleCannotBeRevoked(): void
    {
        $user = $this->userWithRoles(RoleName::MEMBER);

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.revoke_role.last_role', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::MEMBER->value,
            ]))
            ->assertFailed()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame([RoleName::MEMBER->value], $freshUser->getRoleNames()->all());
        $this->assertCount(0, $this->roleActivities($user, ActivityEvent::ROLE_DETACHED));
    }

    #[Test]
    public function roleRevokedMeanwhileCountsTowardsLastRole(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);
        $this->revokeAfterFirstRoleRead($user, RoleName::MEMBER);

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.revoke_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain(__('commands.revoke_role.last_role', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::ADMIN->value,
            ]))
            ->assertFailed()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame([RoleName::ADMIN->value], $freshUser->getRoleNames()->all());
        $this->assertCount(1, $this->roleActivities($user, ActivityEvent::ROLE_DETACHED));
    }

    #[Test]
    public function roleRevokedMeanwhileIsNotRevokedTwice(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);
        $this->revokeAfterFirstRoleRead($user, RoleName::ADMIN);

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsChoice(
                __('commands.revoke_role.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain(__('commands.revoke_role.not_assigned', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::ADMIN->value,
            ]))
            ->doesntExpectOutputToContain(__('commands.revoke_role.success', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => RoleName::ADMIN->value,
            ]))
            ->assertSuccessful()
            ->run();

        $freshUser = $user->fresh();
        $this->assertNotNull($freshUser);
        $this->assertSame([RoleName::MEMBER->value], $freshUser->getRoleNames()->all());
        // Nur der Eintrag des zweiten Laufs, Spatie hätte den Entzug sonst ein zweites Mal gemeldet.
        $this->assertCount(1, $this->roleActivities($user, ActivityEvent::ROLE_DETACHED));
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.revoke_role.title');

        $command = $this->artisan('role:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }

    private function userWithRoles(RoleName ...$roles): User
    {
        $user = User::factory()->create(['email' => self::TEST_EMAIL]);

        foreach ($roles as $role) {
            $user->assignRole(Role::findOrCreate($role->value));
        }

        Activity::query()->delete();

        return $user;
    }

    /**
     * Stellt einen zweiten Lauf nach, der fertig wird, während das Kommando auf
     * die Auswahl wartet: Die erste Rollenabfrage ist das Lesen vor der Auswahl.
     */
    private function revokeAfterFirstRoleRead(User $user, RoleName $role): void
    {
        $injected = false;

        DB::listen(static function (QueryExecuted $query) use (&$injected, $user, $role): void {
            if ($injected || !str_contains($query->sql, 'model_has_roles')) {
                return;
            }

            $injected = true;
            User::findOrFail($user->id)->removeRole($role->value);
        });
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
