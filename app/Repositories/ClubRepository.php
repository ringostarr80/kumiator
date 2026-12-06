<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DataTransferObjects\AddressData;
use App\DataTransferObjects\ClubData;
use App\Models\Club;
use App\Repositories\Contracts\ClubRepositoryContract;

/**
 * Liest ohne Cache, damit auch ein lange laufender Queue-Worker den Stand nach einer Änderung sieht.
 */
final class ClubRepository implements ClubRepositoryContract
{
    /**
     * Fehlt der Datensatz oder gibt es mehr als einen, scheitert der Aufruf, statt einen beliebigen
     * Namen auszugeben.
     */
    public function current(): ClubData
    {
        $club = Club::query()->sole();

        return new ClubData(name: $club->name, address: $this->address($club));
    }

    /**
     * Eine halbe Anschrift gilt als keine, damit Leser sich darauf verlassen können, dass eine
     * Anschrift vollständig ist.
     */
    private function address(Club $club): ?AddressData
    {
        if ($club->street === null || $club->postal_code === null || $club->city === null) {
            return null;
        }

        return new AddressData(street: $club->street, postalCode: $club->postal_code, city: $club->city);
    }
}
