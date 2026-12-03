<?php

declare(strict_types=1);

namespace App\Services\User\Contracts;

use App\Models\User;

/**
 * Sagt allen, die Konten freischalten dürfen, dass eine Registrierung wartet. Gedacht für den Moment, in dem
 * die Adresse bestätigt ist: Erst dann ist das Konto echt, und Fremde können die Admins nicht mit erfundenen
 * Registrierungen zuschütten.
 */
interface PendingRegistrationNotifierContract
{
    /**
     * Ein schon freigeschaltetes Konto wartet auf niemanden, dann geht keine Mail raus.
     */
    public function notify(User $user): void;
}
