<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Enums\RoleChangeResult;
use App\Models\User;
use App\Services\User\Contracts\UserRoleManagerContract;
use Illuminate\Support\Facades\DB;

final class UserRoleManager implements UserRoleManagerContract
{
    public function assign(User $user, string $role): RoleChangeResult
    {
        return DB::transaction(static function () use ($user, $role): RoleChangeResult {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($account->hasRole($role)) {
                return RoleChangeResult::ALREADY_ASSIGNED;
            }

            $account->assignRole($role);

            return RoleChangeResult::CHANGED;
        });
    }

    public function revoke(User $user, string $role): RoleChangeResult
    {
        return DB::transaction(static function () use ($user, $role): RoleChangeResult {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            /** @var list<string> $current */
            $current = $account->getRoleNames()->all();

            if (!in_array($role, $current, true)) {
                return RoleChangeResult::NOT_ASSIGNED;
            }

            if (count($current) === 1) {
                return RoleChangeResult::LAST_ROLE;
            }

            $account->removeRole($role);

            return RoleChangeResult::CHANGED;
        });
    }
}
