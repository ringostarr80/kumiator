<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Gibt es nur vollständig, damit kein Leser eine halbe Anschrift ausgibt.
 */
final readonly class AddressData
{
    /**
     * @param string $street Straße mit Hausnummer.
     */
    public function __construct(public string $street, public string $postalCode, public string $city)
    {
    }
}
