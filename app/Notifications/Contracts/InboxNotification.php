<?php

declare(strict_types=1);

namespace App\Notifications\Contracts;

use App\Enums\NotificationType;

/**
 * Für Benachrichtigungen, die ins Postfach gehen (ADR-0009). Laravels Datenbank-Kanal fragt beide Methoden ab:
 * Ohne den Typ speicherte er den Klassennamen, und `data` hält nur die Parameter, aus denen der Typ beim Lesen
 * Text und Ziel macht.
 */
interface InboxNotification
{
    public function databaseType(): NotificationType;

    /**
     * @return array<string, scalar|null>
     */
    public function toDatabase(): array;
}
