<?php

declare(strict_types=1);

namespace Tests\Feature\Seeders;

use App\Enums\ActivityEvent;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Schützt die im `RoleSeeder` festgehaltene Idempotenz-Garantie:
 *  - `composer setup` und `composer deploy` rufen den Seeder bei jedem Deploy
 *    auf. Mehrfaches Ausführen darf weder Duplikate noch Exceptions erzeugen.
 *  - Sobald jemand eine nicht-idempotente Methode in den Seeder einbaut
 *    (z. B. `create()` statt `findOrCreate()`), schlägt dieser Test an.
 *  - Außerdem hält er fest, dass der Seeder `activity-log.view` nur als
 *    Definition anlegt und KEINER Rolle zuweist.
 *
 * Die Tests zum Abgleich der Bindungen prüfen das Audit-Log vollständig, weil Spatie die Events
 * auch ohne Änderung feuert: Ein Scheineintrag fiele bei einer Prüfung auf einzelne Einträge nicht auf.
 */
final class RoleSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function runningSeederTwiceProducesExpectedStateWithoutDuplicates(): void
    {
        $seeder = new RoleSeeder();

        $seeder->run();

        // Spatie cached Roles & Permissions im Container — vor dem zweiten Lauf
        // verwerfen, damit der Seeder die bereits vorhandenen Datensätze
        // tatsächlich aus der DB findet (statt aus stalem Cache).
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $seeder->run();

        foreach (RoleName::cases() as $role) {
            $this->assertSame(1, Role::query()->where('name', $role->value)->count());
        }

        foreach (PermissionName::cases() as $permission) {
            $this->assertSame(1, Permission::query()->where('name', $permission->value)->count());
        }

        // `activity-log.view` wird bewusst KEINER Rolle zugewiesen: das Recht
        // wird pro Person über `activity-log:grant`/`:revoke` vergeben (Least
        // Privilege, Art. 32 DSGVO). Der Seeder hält nur die Definition vor.
        $admin = Role::findByName(RoleName::ADMIN->value);
        $this->assertCount(0, $admin->permissions()->where('name', 'activity-log.view')->get());
    }

    #[Test]
    public function seederBindsPermissionsToRolesAsDefinedInCode(): void
    {
        (new RoleSeeder())->run();

        $this->assertSame(
            [
                PermissionName::CLUB_UPDATE->value,
                PermissionName::USERS_APPROVE->value,
                PermissionName::USERS_ASSIGN_ROLES->value,
                PermissionName::USERS_DELETE->value,
                PermissionName::USERS_VIEW->value,
            ],
            $this->permissionNamesOf(RoleName::ADMIN),
        );
        $this->assertSame([], $this->permissionNamesOf(RoleName::MEMBER));
    }

    #[Test]
    public function seederBindsNewPermissionsWithoutModelEvents(): void
    {
        Model::withoutEvents(static fn () => (new RoleSeeder())->run());

        $this->assertContains(PermissionName::USERS_VIEW->value, $this->permissionNamesOf(RoleName::ADMIN));
    }

    #[Test]
    public function secondRunWritesNoActivity(): void
    {
        (new RoleSeeder())->run();
        Activity::query()->delete();

        (new RoleSeeder())->run();

        $this->assertSame([], $this->loggedChanges());
    }

    #[Test]
    public function missingBindingIsAttachedWithoutPhantomEntries(): void
    {
        (new RoleSeeder())->run();
        $admin = Role::findByName(RoleName::ADMIN->value);
        $admin->revokePermissionTo(PermissionName::USERS_DELETE->value);
        Activity::query()->delete();

        (new RoleSeeder())->run();

        $this->assertContains(PermissionName::USERS_DELETE->value, $this->permissionNamesOf(RoleName::ADMIN));
        $this->assertSame(
            [[
                'event' => ActivityEvent::PERMISSION_ATTACHED->value,
                'subject_type' => $admin->getMorphClass(),
                'subject_id' => $admin->getKey(),
                'permissions' => [PermissionName::USERS_DELETE->value],
            ]],
            $this->loggedChanges(),
        );
    }

    #[Test]
    public function surplusBindingIsDetachedWithoutPhantomEntries(): void
    {
        (new RoleSeeder())->run();
        $admin = Role::findByName(RoleName::ADMIN->value);
        $admin->givePermissionTo(PermissionName::ACTIVITY_LOG_VIEW->value);
        Activity::query()->delete();

        (new RoleSeeder())->run();

        $this->assertNotContains(PermissionName::ACTIVITY_LOG_VIEW->value, $this->permissionNamesOf(RoleName::ADMIN));
        $this->assertSame(
            [[
                'event' => ActivityEvent::PERMISSION_DETACHED->value,
                'subject_type' => $admin->getMorphClass(),
                'subject_id' => $admin->getKey(),
                'permissions' => [PermissionName::ACTIVITY_LOG_VIEW->value],
            ]],
            $this->loggedChanges(),
        );
    }

    #[Test]
    public function perPersonGrantIsKept(): void
    {
        (new RoleSeeder())->run();
        $user = User::factory()->create();
        $user->givePermissionTo(PermissionName::ACTIVITY_LOG_VIEW->value);
        Activity::query()->delete();

        (new RoleSeeder())->run();

        $this->assertTrue($user->fresh()?->hasDirectPermission(PermissionName::ACTIVITY_LOG_VIEW->value));
        $this->assertSame([], $this->loggedChanges());
    }

    /**
     * @return list<string>
     */
    private function permissionNamesOf(RoleName $role): array
    {
        /** @var list<string> $names */
        $names = Role::findByName($role->value)->permissions()->orderBy('name')->pluck('name')->all();

        return $names;
    }

    /**
     * @return array<int, array{event: ?string, subject_type: ?string, subject_id: ?int, permissions: mixed}>
     */
    private function loggedChanges(): array
    {
        return Activity::query()->orderBy('id')->get()->map(static fn (Activity $activity): array => [
            'event' => $activity->event,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'permissions' => $activity->properties?->get('permissions'),
        ])->all();
    }
}
