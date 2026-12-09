<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Notifications\DatabaseNotification as IlluminateDatabaseNotification;
use Illuminate\Support\Facades\Config;
use UnexpectedValueException;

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
    use MassPrunable;

    /**
     * Gelesen oder nicht: Eine getrennte Frist hielte ausgerechnet die Hinweise länger, die niemand gelesen hat
     * (ADR-0009).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = Config::integer('notifications.prune_after_days');

        // Unter einem Tag wäre jeder Hinweis älter als die Frist. Ein gescheiterter Lauf fällt auf, ein still
        // geleertes Postfach nicht.
        if ($days < 1) {
            throw new UnexpectedValueException('NOTIFICATIONS_PRUNE_AFTER_DAYS must be a positive integer: ' . $days);
        }

        return self::query()->where('created_at', '<', now()->subDays($days));
    }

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
