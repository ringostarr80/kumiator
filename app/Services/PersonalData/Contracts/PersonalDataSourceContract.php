<?php

declare(strict_types=1);

namespace App\Services\PersonalData\Contracts;

use App\DataTransferObjects\PersonalDataSectionData;
use App\Enums\PersonalDataSection;
use App\Models\User;

/**
 * Jeder Bereich, der Daten zu einer Person speichert, liefert sie über eine eigene Quelle zur Auskunft
 * (ADR-0010). Registriert wird eine Quelle per Tag mit dem Namen dieses Interfaces.
 */
interface PersonalDataSourceContract
{
    public function section(): PersonalDataSection;

    /**
     * Ein Model, das keine Quelle nennt, fehlte still in der Auskunft. Der Guard-Test verlangt deshalb für jedes
     * Model eine Quelle oder einen Eintrag in seiner Liste „ohne Personenbezug“.
     *
     * @return list<class-string<\Illuminate\Database\Eloquent\Model>>
     */
    public function models(): array;

    /**
     * Auch für ein vorläufig gelöschtes Konto, denn seine Daten sind noch gespeichert.
     */
    public function collect(User $user): PersonalDataSectionData;
}
