<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Laravels Passwort-Broker schreibt die Tabelle selbst. Das Model dient nur dem Lesen, damit die Auskunft einen
 * offenen Link zum Zurücksetzen findet, ohne die Tabelle am Model vorbei abzufragen.
 *
 * @property string $email
 * @property string $token Hash des Tokens aus dem Link.
 * @property ?string $created_at Ohne Timestamps castet Eloquent die Spalte nicht.
 */
#[Table(name: 'password_reset_tokens', key: 'email', keyType: 'string', incrementing: false, timestamps: false)]
final class PasswordResetToken extends Model
{
}
