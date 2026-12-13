<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Models\User;
use App\Notifications\PersonalDataExportedNotification;
use App\Services\PersonalData\Contracts\SelfPersonalDataExporterContract;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Spatie\Activitylog\Facades\Activity;

/**
 * Der Eintrag im Aktivitätslog weist nach, dass und wann die Person Auskunft bekommen hat, die Mail lässt einen
 * Download aus einer gekaperten Sitzung auffallen (ADR-0010).
 */
final readonly class SelfPersonalDataExporter implements SelfPersonalDataExporterContract
{
    public function __construct(private PersonalDataExporter $exporter)
    {
    }

    public function export(User $user): string
    {
        $path = tempnam(sys_get_temp_dir(), 'personal-data-')
            ?: throw new RuntimeException('Could not create a temporary file.');

        try {
            $this->exporter->export($user, $path);
            $zip = File::get($path);
        } finally {
            unlink($path);
        }

        Activity::useLog(ActivityChannel::SECURITY->value)
            ->event(ActivityEvent::PERSONAL_DATA_EXPORTED->value)
            ->causedBy($user)
            ->performedOn($user)
            ->log('');

        // Die Auskunft steht der Person zu. Ein Fehler beim Einreihen der Mail soll sie ihr nicht vorenthalten.
        try {
            $user->notify(new PersonalDataExportedNotification());
        } catch (\Throwable $e) {
            report($e);
        }

        return $zip;
    }
}
