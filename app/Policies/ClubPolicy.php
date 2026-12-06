<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\User;

/**
 * Prüft ohne Datensatz, weil es nur einen gibt (ADR-0008) und die Entscheidung nicht von ihm abhängt.
 *
 * `checkPermissionTo()` statt `hasPermissionTo()`: Solange der Seeder nach einem Update nicht gelaufen ist,
 * fehlt `club.update` in der Datenbank. `hasPermissionTo()` würfe dann, statt das Recht zu verweigern.
 */
final class ClubPolicy
{
    public function update(User $user): bool
    {
        return $user->checkPermissionTo(PermissionName::CLUB_UPDATE);
    }
}
