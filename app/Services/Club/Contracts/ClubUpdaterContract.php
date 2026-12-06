<?php

declare(strict_types=1);

namespace App\Services\Club\Contracts;

use App\DataTransferObjects\ClubData;
use App\Enums\ClubUpdateResult;

/**
 * Nimmt die neuen Werte als `ClubData` entgegen, damit der Aufrufer das Model nicht braucht (ADR-0008).
 *
 * Den Eintrag im Aktivitätslog schreibt das Model beim Speichern, mit den geänderten Feldern. Ändert sich
 * nichts, entsteht keiner.
 */
interface ClubUpdaterContract
{
    /**
     * Schreibt nur, solange die Stammdaten noch `$expected` entsprechen, dem Stand, auf dem die Änderung
     * beruht. Sonst setzte eine länger offene Seite fremde Änderungen ohne Hinweis zurück.
     */
    public function update(ClubData $expected, ClubData $data): ClubUpdateResult;
}
