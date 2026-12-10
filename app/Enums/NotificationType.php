<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Der Wert steht in `notifications.type` und darf sich nicht ändern. Text und Ziel hängen am Typ statt an der
 * gespeicherten Zeile, damit eine umbenannte Übersetzung oder Route alte Zeilen mitnimmt (ADR-0009).
 *
 * Ein Case verschwindet erst, wenn eine Migration seine Zeilen gelöscht hat: Der Enum-Cast am Model ließe das
 * Lesen der übrigen sonst scheitern.
 */
enum NotificationType: string
{
    case REGISTRATION_AWAITING_APPROVAL = 'registration_awaiting_approval';

    /**
     * Der Rückfall auf den Wert grenzt nur die Rückgabe von `__()` ein: Die Schlüssel sind flach, und ein Test
     * verlangt je Case einen Text in jeder Sprache.
     *
     * @param array<string, scalar|null> $parameters
     */
    public function text(array $parameters): string
    {
        $translation = __('app.notification_' . $this->value, $parameters);

        return is_string($translation)
            ? $translation
            : $this->value;
    }

    /**
     * @param array<string, scalar|null> $parameters
     */
    public function url(array $parameters): string
    {
        return match ($this) {
            self::REGISTRATION_AWAITING_APPROVAL => route('admin.users', ['pending' => 1]),
        };
    }
}
