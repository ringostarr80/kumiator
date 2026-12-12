<?php

declare(strict_types=1);

namespace App\Services\Session;

use App\Models\User;
use App\Services\Session\Contracts\UserSessionTerminatorContract;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Einziger Zugriffspunkt auf die DB-Session-Zeilen eines Users. Der direkte
 * Query-Builder-Zugriff ist eine bewusst hier gekapselte Ausnahme von der
 * Konvention „Tabellen nur über Eloquent-Models“: Sessions sind keine
 * Domain-Entität, sondern Infrastruktur des Session-Treibers — Framework und
 * Jetstream sprechen dieselbe Tabelle ebenfalls über den Query-Builder an.
 * Ein Model brächte hier nichts, weil die Mass-Delete- und Count-Queries
 * ohnehin an allen Model-Events vorbeilaufen.
 *
 * Tabellenname und Connection sind konfigurierbar (`session.table` bzw.
 * `session.connection`) und werden beide berücksichtigt.
 */
final class UserSessionTerminator implements UserSessionTerminatorContract
{
    public function deleteForUser(User $user): void
    {
        if (!$this->usesDatabaseDriver()) {
            return;
        }

        $this->sessions()
            ->where('user_id', $user->getKey())
            ->delete();
    }

    public function deleteOtherSessionsForUser(User $user, string $currentSessionId): int
    {
        if (!$this->usesDatabaseDriver()) {
            return 0;
        }

        return $this->sessions()
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    public function moveSession(string $fromId, string $toId): void
    {
        $this->sessions()
            ->where('id', $fromId)
            ->update(['id' => $toId]);
    }

    /**
     * @return list<object{ip_address: ?string, user_agent: ?string, last_activity: int}>
     */
    public function sessionsForUser(User $user): array
    {
        // Die Typen sind die der Spalten laut Migration.
        /** @var list<object{ip_address: ?string, user_agent: ?string, last_activity: int}> $sessions */
        $sessions = $this->sessions()
            ->where('user_id', $user->getKey())
            ->orderByDesc('last_activity')
            ->get(['ip_address', 'user_agent', 'last_activity'])
            ->all();

        return $sessions;
    }

    public function usesDatabaseDriver(): bool
    {
        return Config::string('session.driver') === 'database';
    }

    private function sessions(): Builder
    {
        $connection = Config::get('session.connection');
        $connection = is_string($connection)
            ? $connection
            : null;

        return DB::connection($connection)->table(Config::string('session.table', 'sessions'));
    }
}
