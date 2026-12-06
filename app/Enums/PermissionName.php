<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Anlegen, Vergabe und Prüfung eines Rechts nehmen den Namen von hier. Ein Tippfehler oder eine
 * Umbenennung kann so nicht still zwischen dem angelegten und dem geprüften Recht auseinanderlaufen.
 */
enum PermissionName: string
{
    case ACTIVITY_LOG_VIEW = 'activity-log.view';
    case CLUB_UPDATE = 'club.update';
    case USERS_VIEW = 'users.view';
    case USERS_APPROVE = 'users.approve';
    case USERS_ASSIGN_ROLES = 'users.assign-roles';
    case USERS_DELETE = 'users.delete';
}
