<?php

declare(strict_types=1);

namespace App\Enums;

enum RoleChangeResult: string
{
    case CHANGED = 'changed';
    case ALREADY_ASSIGNED = 'already_assigned';
    case NOT_ASSIGNED = 'not_assigned';
    case LAST_ROLE = 'last_role';
}
