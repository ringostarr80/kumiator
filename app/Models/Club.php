<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
final class Club extends Model
{
    protected $fillable = [
        'name',
        'street',
        'postal_code',
        'city',
    ];
}
