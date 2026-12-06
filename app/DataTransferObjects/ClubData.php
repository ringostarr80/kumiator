<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Die Stammdaten des Vereins, wie Fachmodule sie lesen. Sie bekommen dieses Objekt statt des Models,
 * damit nur das Formular im Admin-Bereich die Stammdaten ändert (ADR-0008).
 */
final readonly class ClubData
{
    public function __construct(public string $name, public ?AddressData $address)
    {
    }
}
