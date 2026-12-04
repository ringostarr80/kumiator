<?php

declare(strict_types=1);

namespace App\Services\User\Contracts;

use App\Enums\RoleChangeResult;
use App\Models\User;

/**
 * Spatie meldet Zuweisen und Entziehen auch ohne Änderung, das Audit erhielte einen Scheineintrag. Der
 * Service prüft deshalb vorher und schreibt nur, wenn sich etwas ändert. Er prüft unter einer Sperre des
 * Kontos, weil der Stand des Aufrufers veraltet sein kann: Während jemand eine Rolle auswählt, kann ein
 * zweiter Vorgang dieselbe Änderung schon gemacht haben. Ohne die Sperre bliebe ein Konto ohne Rolle,
 * oder eine Änderung stünde zweimal im Audit. Die Sperre gilt erst hier, damit sie das Konto nicht
 * blockiert, solange jemand auswählt.
 *
 * Rollennamen kommen als String, weil eine Rolle laut ADR-0007 auch nur in der Datenbank stehen kann.
 */
interface UserRoleManagerContract
{
    public function assign(User $user, string $role): RoleChangeResult;

    /**
     * Die letzte Rolle bleibt, weil laut ADR-0007 jedes Konto mindestens eine Rolle hat.
     */
    public function revoke(User $user, string $role): RoleChangeResult;
}
