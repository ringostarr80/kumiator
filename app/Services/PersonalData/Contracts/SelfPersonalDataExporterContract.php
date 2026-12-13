<?php

declare(strict_types=1);

namespace App\Services\PersonalData\Contracts;

use App\Models\User;

interface SelfPersonalDataExporterContract
{
    /**
     * Liefert das ZIP als Inhalt statt als Datei, damit auf dem Server nichts liegen bleibt, auch wenn die
     * Verbindung abreißt, bevor der Download fertig ist.
     */
    public function export(User $user): string;
}
