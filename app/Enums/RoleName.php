<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Rollen stehen im Code, nicht in der Datenbank (ADR-0007): Der `RoleSeeder` legt jeden Fall bei
 * jedem Deploy an. Ein Vereinsamt kommt mit dem Modul dazu, das es als Erstes braucht.
 */
enum RoleName: string
{
    case MEMBER = 'member';
    case ADMIN = 'admin';

    /**
     * Die Bindung steht im Code, damit sie testbar ist und jeder Deploy einen abweichenden Stand
     * wiederherstellt (ADR-0007). Rechte, die nur einzelne Personen brauchen, gehören nicht hierher.
     *
     * @return list<PermissionName>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::MEMBER => [],
            self::ADMIN => [
                PermissionName::USERS_VIEW,
                PermissionName::USERS_APPROVE,
                PermissionName::USERS_ASSIGN_ROLES,
                PermissionName::USERS_DELETE,
                PermissionName::CLUB_UPDATE,
            ],
        };
    }
}
