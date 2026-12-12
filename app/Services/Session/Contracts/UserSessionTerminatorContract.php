<?php

declare(strict_types=1);

namespace App\Services\Session\Contracts;

use App\Models\User;

interface UserSessionTerminatorContract
{
    /**
     * Entfernt alle DB-Session-Zeilen des Users. No-Op, solange der
     * Session-Treiber nicht `database` ist (dann existieren keine Zeilen).
     */
    public function deleteForUser(User $user): void;

    /**
     * Entfernt die DB-Session-Zeilen des Users bis auf die übergebene aktuelle
     * und meldet, wie viele es waren. 0, solange der Session-Treiber nicht
     * `database` ist — dann liegen die Sitzungen ausserhalb der Datenbank und
     * bleiben unberührt.
     */
    public function deleteOtherSessionsForUser(User $user, string $currentSessionId): int;

    /**
     * Hängt die DB-Session-Zeile an eine neue ID; unter der alten gibt es danach
     * keine Sitzung mehr. Nur für den Treiber `database`.
     */
    public function moveSession(string $fromId, string $toId): void;

    /**
     * Für die Auskunft, zuletzt aktive zuerst. Kennung und Nutzdaten verlassen diese Klasse nicht: Die Kennung
     * steckt im Cookie der Sitzung, die Nutzdaten enthalten unter anderem das CSRF-Token. Nur für den Treiber
     * `database`.
     *
     * @return list<object{ip_address: ?string, user_agent: ?string, last_activity: int}>
     */
    public function sessionsForUser(User $user): array;

    /**
     * Ob die Session-Persistenz über die Datenbank läuft. Aufrufer, die selbst
     * an den Session-Zeilen hängen (z. B. ein eigener Activity-Log-Eintrag),
     * fragen hier, statt den `session.driver`-Vergleich zu duplizieren.
     */
    public function usesDatabaseDriver(): bool;
}
