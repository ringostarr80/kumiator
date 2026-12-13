<?php

declare(strict_types=1);

namespace App\Services\PersonalData\Contracts;

use App\Enums\Locale;
use App\Models\User;

interface UserPersonalDataExporterContract
{
    /**
     * Überschreibt keine vorhandene Datei. Die neue Datei kann nur ihr Eigentümer lesen, weil sie alle Daten der
     * Person enthält.
     */
    public function export(User $user, string $path, Locale $locale): void;
}
