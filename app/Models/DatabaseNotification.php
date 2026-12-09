<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Notifications\DatabaseNotification as IlluminateDatabaseNotification;

/**
 * Eine Benachrichtigung im Postfach (ADR-0009). Text und Ziel entstehen erst beim Lesen, damit jeder sie in
 * seiner eigenen Sprache liest und unter der aktuellen Adresse der Anwendung öffnet.
 *
 * Der Enum-Cast lässt eine Zeile mit unbekanntem Typ schon beim Zuweisen scheitern. Eine Benachrichtigung,
 * die den Datenbank-Kanal ohne eigenen Typ nutzt, fällt so im ersten Test auf, der sie verschickt.
 *
 * @property NotificationType $type
 * @property array<string, scalar|null> $data
 */
final class DatabaseNotification extends IlluminateDatabaseNotification
{
    public function text(): string
    {
        return $this->type->text($this->data);
    }

    public function url(): string
    {
        return $this->type->url($this->data);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
        ];
    }
}
