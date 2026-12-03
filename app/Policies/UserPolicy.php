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
 * niemand gibt sich im Web selbst eine Rolle. Dafür bleibt die Konsole.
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

    /**
     * Ohne Konto fragt die Liste, ob sie den Dialog anbietet. Eine Änderung prüft immer mit dem Konto, sonst
     * griffe die Sperre am eigenen Konto nicht.
     */
    public function assignRoles(User $user, ?User $model = null): bool
    {
        return $user->id !== $model?->id && $user->checkPermissionTo(PermissionName::USERS_ASSIGN_ROLES);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $user->checkPermissionTo(PermissionName::USERS_DELETE);
    }
}
