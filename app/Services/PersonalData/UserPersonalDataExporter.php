<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\Locale;
use App\Models\User;
use App\Services\PersonalData\Contracts\UserPersonalDataExporterContract;
use Illuminate\Support\Traits\Localizable;
use RuntimeException;
use Spatie\Activitylog\Facades\Activity;

/**
 * Für Konten, die sich nicht mehr anmelden können, erstellt der Betreiber die Auskunft (ADR-0010). Er hat die
 * Person vorher identifiziert und übergibt ihr die Datei selbst, deshalb geht keine Mail an sie.
 */
final readonly class UserPersonalDataExporter implements UserPersonalDataExporterContract
{
    use Localizable;

    public function __construct(private PersonalDataExporter $exporter)
    {
    }

    public function export(User $user, string $path, Locale $locale): void
    {
        // Die Rechte stehen, bevor Daten in die Datei kommen. ZipArchive übernimmt sie, wenn es die Datei ersetzt.
        fclose(fopen($path, 'x') ?: throw new RuntimeException('Could not create the export file.'));
        chmod($path, 0600);

        try {
            $this->withLocale($locale->value, fn () => $this->exporter->export($user, $path));
        } catch (\Throwable $e) {
            unlink($path);

            throw $e;
        }

        // Ohne Verursacher, wie jede Aktion über die Konsole: Der Betreiber handelt nicht als Konto.
        Activity::useLog(ActivityChannel::SECURITY->value)
            ->event(ActivityEvent::PERSONAL_DATA_EXPORTED->value)
            ->causedByAnonymous()
            ->performedOn($user)
            ->log('');
    }
}
