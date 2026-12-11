<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Models\Concerns\RemapsActivityEvent;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity as ActivityModel;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Die Stammdaten des Vereins. Es gibt genau einen Datensatz, die Migration legt ihn an (ADR-0008).
 *
 * @property int $id
 * @property string $name
 * @property ?string $street Straße mit Hausnummer.
 * @property ?string $postal_code
 * @property ?string $city
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
#[Fillable([
    'name',
    'street',
    'postal_code',
    'city',
])]
final class Club extends Model
{
    use LogsActivity;
    use RemapsActivityEvent;

    /**
     * Jede Änderung an den Stammdaten soll nachvollziehbar sein, ein neues Feld kommt deshalb auch in
     * `logOnly()` (ADR-0008).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'street', 'postal_code', 'city'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->useLogName(ActivityChannel::CLUB->value);
    }

    protected static function activityRemapChannel(): string
    {
        return ActivityChannel::CLUB->value;
    }

    /**
     * Nur `updated` hat einen fachlichen Code: Den Datensatz legt die Migration ohne das Model an, und
     * gelöscht wird er nie.
     */
    protected static function mapActivityEvent(string $eventName, ActivityModel $activity): ?ActivityEvent
    {
        return match ($eventName) {
            'updated' => ActivityEvent::CLUB_UPDATED,
            default => null,
        };
    }
}
