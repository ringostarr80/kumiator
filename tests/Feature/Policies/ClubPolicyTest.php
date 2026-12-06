<?php

declare(strict_types=1);

namespace Tests\Feature\Policies;

use App\Enums\RoleName;
use App\Models\Club;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubPolicyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function updateRequiresPermission(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertTrue(Gate::forUser($this->userWithRole(RoleName::ADMIN))->allows('update', Club::class));
        $this->assertTrue(Gate::forUser($this->userWithRole(RoleName::MEMBER))->denies('update', Club::class));
    }

    #[Test]
    public function missingPermissionDeniesInsteadOfThrowing(): void
    {
        $this->assertTrue(Gate::forUser(User::factory()->create())->denies('update', Club::class));
    }

    private function userWithRole(RoleName $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }
}
