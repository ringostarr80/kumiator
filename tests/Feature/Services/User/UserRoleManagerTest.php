<?php

declare(strict_types=1);

namespace Tests\Feature\Services\User;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\RoleChangeResult;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use App\Services\User\Contracts\UserRoleManagerContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Die Tests vergleichen das ganze Rollen-Log, weil Spatie die Events auch ohne Änderung feuert: Ein
 * Scheineintrag fiele bei einer Prüfung auf einzelne Einträge nicht auf.
 *
 * Die Tests mit veraltetem Stand geben dem Service ein Konto, dessen Rollen vor einer fremden Änderung
 * geladen wurden. So sieht es aus, wenn ein zweiter Vorgang fertig wird, während der Aufrufer noch auf
 * eine Auswahl wartet.
 */
final class UserRoleManagerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function assignAttachesRole(): void
    {
        $user = $this->userWithRoles(RoleName::MEMBER);

        $result = $this->manager()->assign($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::CHANGED, $result);
        $this->assertSame([RoleName::ADMIN->value, RoleName::MEMBER->value], $this->roleNamesOf($user));
        $this->assertSame(
            [[ActivityEvent::ROLE_ATTACHED->value, [RoleName::ADMIN->value]]],
            $this->loggedRoleChanges($user),
        );
    }

    #[Test]
    public function assignOfHeldRoleChangesNothing(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN);

        $result = $this->manager()->assign($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::ALREADY_ASSIGNED, $result);
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    #[Test]
    public function assignOnStaleStateChangesNothing(): void
    {
        $user = $this->userWithRoles(RoleName::MEMBER);
        $user->load('roles');
        User::findOrFail($user->id)->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        $result = $this->manager()->assign($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::ALREADY_ASSIGNED, $result);
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    #[Test]
    public function revokeDetachesRole(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);

        $result = $this->manager()->revoke($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::CHANGED, $result);
        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($user));
        $this->assertSame(
            [[ActivityEvent::ROLE_DETACHED->value, [RoleName::ADMIN->value]]],
            $this->loggedRoleChanges($user),
        );
    }

    /**
     * Das Konto hat nur eine Rolle, aber nicht die angefragte: Gemeldet wird, dass sie fehlt, nicht dass
     * sie die letzte ist.
     */
    #[Test]
    public function revokeOfMissingRoleChangesNothing(): void
    {
        $user = $this->userWithRoles(RoleName::MEMBER);

        $result = $this->manager()->revoke($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::NOT_ASSIGNED, $result);
        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($user));
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    #[Test]
    public function revokeOfLastRoleIsRefused(): void
    {
        $user = $this->userWithRoles(RoleName::MEMBER);

        $result = $this->manager()->revoke($user, RoleName::MEMBER->value);

        $this->assertSame(RoleChangeResult::LAST_ROLE, $result);
        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($user));
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    #[Test]
    public function revokeOnStaleStateRefusesLastRole(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);
        $user->load('roles');
        User::findOrFail($user->id)->removeRole(RoleName::MEMBER->value);
        Activity::query()->delete();

        $result = $this->manager()->revoke($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::LAST_ROLE, $result);
        $this->assertSame([RoleName::ADMIN->value], $this->roleNamesOf($user));
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    #[Test]
    public function revokeOnStaleStateDoesNotRevokeTwice(): void
    {
        $user = $this->userWithRoles(RoleName::ADMIN, RoleName::MEMBER);
        $user->load('roles');
        User::findOrFail($user->id)->removeRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        $result = $this->manager()->revoke($user, RoleName::ADMIN->value);

        $this->assertSame(RoleChangeResult::NOT_ASSIGNED, $result);
        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($user));
        $this->assertSame([], $this->loggedRoleChanges($user));
    }

    private function manager(): UserRoleManagerContract
    {
        return app(UserRoleManagerContract::class);
    }

    private function userWithRoles(RoleName ...$roles): User
    {
        foreach (RoleName::cases() as $role) {
            Role::findOrCreate($role->value);
        }

        $user = User::factory()->create();

        foreach ($roles as $role) {
            $user->assignRole($role->value);
        }

        Activity::query()->delete();

        return $user;
    }

    /**
     * @return list<string>
     */
    private function roleNamesOf(User $user): array
    {
        /** @var list<string> $names */
        $names = User::findOrFail($user->id)->roles()->orderBy('name')->pluck('name')->all();

        return $names;
    }

    /**
     * @return array<int, array{?string, mixed}>
     */
    private function loggedRoleChanges(User $user): array
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::ROLE->value)
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->orderBy('id')
            ->get()
            ->map(static fn (Activity $activity): array => [
                $activity->event,
                $activity->properties?->get('roles'),
            ])
            ->all();
    }
}
