<?php

declare(strict_types=1);

namespace App\Services\Club\Contracts;

use App\DataTransferObjects\ClubData;

/**
 * Nimmt die neuen Werte als `ClubData` entgegen, damit der Aufrufer das Model nicht braucht (ADR-0008).
 *
 * Den Eintrag im Aktivitätslog schreibt das Model beim Speichern, mit den geänderten Feldern. Ändert sich
 * nichts, entsteht keiner.
 */
interface ClubUpdaterContract
{
    public function update(ClubData $data): void;
}
