<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\PersonalDataSection;
use App\Models\User;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use App\Services\Session\Contracts\UserSessionTerminatorContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;

/**
 * Die Sitzungen stehen ohne Model in der Datenbank, der Guard-Test sieht sie nicht. Diese Quelle deckt sie
 * ausdrücklich ab. Liegen sie nicht in der Datenbank, kann die Anwendung die Sitzungen einer Person nicht
 * auflisten (ADR-0010).
 */
final readonly class SessionPersonalDataSource implements PersonalDataSourceContract
{
    public function __construct(private UserSessionTerminatorContract $sessions)
    {
    }

    public function section(): PersonalDataSection
    {
        return PersonalDataSection::SESSIONS;
    }

    /**
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array
    {
        return [];
    }

    public function collect(User $user): PersonalDataSectionData
    {
        $retentionParameters = ['minutes' => Config::integer('session.lifetime')];

        if (!$this->sessions->usesDatabaseDriver()) {
            return new PersonalDataSectionData([], $retentionParameters, listable: false);
        }

        return new PersonalDataSectionData(array_map(
            static fn (object $session): array => [
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'last_activity' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
            ],
            $this->sessions->sessionsForUser($user),
        ), $retentionParameters);
    }
}
