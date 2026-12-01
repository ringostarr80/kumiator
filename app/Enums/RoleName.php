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
}
