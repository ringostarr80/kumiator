<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\RoleName;
use App\Models\Activity;
use App\Models\User;
use App\Services\Audit\AuditIdHasher;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function viewAnyRequiresPermission(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertTrue(Gate::forUser($this->admin())->allows('viewAny', User::class));
        $this->assertTrue(Gate::forUser($this->member())->denies('viewAny', User::class));
    }

    #[Test]
    public function approveRequiresPermission(): void
    {
        $this->seed(RoleSeeder::class);
        $other = User::factory()->unapproved()->create();

        $this->assertTrue(Gate::forUser($this->admin())->allows('approve', $other));
        $this->assertTrue(Gate::forUser($this->member())->denies('approve', $other));
    }

    #[Test]
    #[DataProvider('ownAccountProtectedAbilities')]
    public function abilityOnOtherAccountRequiresPermission(string $ability): void
    {
        $this->seed(RoleSeeder::class);
        $other = User::factory()->create();

        $this->assertTrue(Gate::forUser($this->admin())->allows($ability, $other));
        $this->assertTrue(Gate::forUser($this->member())->denies($ability, $other));
    }

    #[Test]
    #[DataProvider('ownAccountProtectedAbilities')]
    public function abilityOnOwnAccountIsDeniedDespitePermission(string $ability): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->admin();

        $this->assertTrue(Gate::forUser($admin)->denies($ability, $admin));
    }

    /**
     * Die Liste fragt ohne Konto, ob sie den Rollendialog anbietet. Mit dem Konto schriebe ihre eigene Zeile
     * bei jeder Darstellung eine Ablehnung ins Audit-Log.
     */
    #[Test]
    public function assignRolesWithoutAccountRequiresOnlyPermissionAndIsNotLogged(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertTrue(Gate::forUser($this->admin())->allows('assignRoles', User::class));
        $this->assertTrue(Gate::forUser($this->member())->denies('assignRoles', User::class));
        $this->assertSame([], $this->authorizationDenials());
    }

    #[Test]
    public function deleteWithoutAccountRequiresOnlyPermissionAndIsNotLogged(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertTrue(Gate::forUser($this->admin())->allows('delete', User::class));
        $this->assertTrue(Gate::forUser($this->member())->denies('delete', User::class));
        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * Ohne gelaufenen Seeder fehlen die Rechte in der Datenbank. Die Navigation fragt `viewAny` auf
     * jeder Seite ab, eine Exception legte also die ganze Oberfläche lahm.
     */
    #[Test]
    public function missingPermissionDeniesInsteadOfThrowing(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->create())->denies('viewAny', User::class));
    }

    #[Test]
    public function denialOnAccountIsLogged(): void
    {
        $this->seed(RoleSeeder::class);
        $member = $this->member();
        $other = User::factory()->create();

        Gate::forUser($member)->denies('delete', $other);

        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($member->getKey(), $denials[0]->causer_id);
        $this->assertSame('delete', $denials[0]->properties?->get('ability'));
        $this->assertSame($other->getMorphClass(), $denials[0]->properties->get('target_type'));
        $this->assertSame(AuditIdHasher::hash($other->id), $denials[0]->properties->get('target_id_hash'));
    }

    /**
     * Die Navigation blendet den Eintrag per `@can('viewAny', User::class)` aus. Das ist kein
     * Zugriffsversuch und darf das Log nicht bei jedem Seitenaufruf füllen.
     */
    #[Test]
    public function deniedViewAnyIsNotLogged(): void
    {
        $this->seed(RoleSeeder::class);

        Gate::forUser($this->member())->denies('viewAny', User::class);

        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function ownAccountProtectedAbilities(): array
    {
        return [
            'assignRoles' => ['assignRoles'],
            'delete' => ['delete'],
        ];
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN->value);

        return $admin;
    }

    private function member(): User
    {
        $member = User::factory()->create();
        $member->assignRole(RoleName::MEMBER->value);

        return $member;
    }

    /**
     * @return array<int, Activity>
     */
    private function authorizationDenials(): array
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::SECURITY->value)
            ->where('event', ActivityEvent::AUTHORIZATION_DENIED->value)
            ->orderBy('id')
            ->get()
            ->all();
    }
}
