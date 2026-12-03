<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\User;

/**
 * `checkPermissionTo()` statt `hasPermissionTo()`: Solange der Seeder nach einem Update nicht gelaufen
 * ist, fehlen neue Rechte in der Datenbank. `hasPermissionTo()` würfe dann, und die Seite fiele aus, statt
 * das Recht zu verweigern.
 *
 * Am eigenen Konto sind Rollen und Löschen gesperrt. So kann sich der letzte Admin nicht aussperren, und
 * niemand gibt sich im Web selbst eine Rolle. Dafür bleibt die Konsole. Ohne Konto sagt die Policy nur, ob
 * das Recht da ist. Jede Änderung muss das Konto mitgeben, sonst griffe diese Sperre nicht.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo(PermissionName::USERS_VIEW);
    }

    public function approve(User $user): bool
    {
        return $user->checkPermissionTo(PermissionName::USERS_APPROVE);
    }

    public function assignRoles(User $user, ?User $model = null): bool
    {
        return $user->id !== $model?->id && $user->checkPermissionTo(PermissionName::USERS_ASSIGN_ROLES);
    }

    public function delete(User $user, ?User $model = null): bool
    {
        return $user->id !== $model?->id && $user->checkPermissionTo(PermissionName::USERS_DELETE);
    }
}
