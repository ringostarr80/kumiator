<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Ein Bereich der Auskunft (ADR-0010). Der Wert ist der Schlüssel in der JSON-Datei und darf sich nicht ändern.
 * Die Reihenfolge der Cases ist die Reihenfolge in der Auskunft.
 *
 * Die Texte hängen am Case statt an der Quelle, damit ein Test für jeden Bereich alle Angaben nach Art. 15
 * Abs. 1 DSGVO in jeder Sprache verlangen kann.
 */
enum PersonalDataSection: string
{
    case ACCOUNT = 'account';
    case PASSKEYS = 'passkeys';
    case SESSIONS = 'sessions';
    case NOTIFICATIONS = 'notifications';
    case ACTIVITY_LOG = 'activity_log';

    public function title(): string
    {
        return $this->translate('title');
    }

    public function purpose(): string
    {
        return $this->translate('purpose');
    }

    public function origin(): string
    {
        return $this->translate('origin');
    }

    /**
     * Die Fristen kommen als Parameter aus der Konfiguration, die auch das Löschen steuert. Ein fester Text
     * stimmte nach einer geänderten Frist nicht mehr.
     *
     * @param array<string, int|string> $parameters
     */
    public function retention(array $parameters): string
    {
        return $this->translate('retention', $parameters);
    }

    public function fieldLabel(string $field): string
    {
        return $this->translate('field_' . $field);
    }

    /**
     * Der Rückfall auf den Schlüssel grenzt nur die Rückgabe von `__()` ein: Die Schlüssel sind flach, und ein
     * Test verlangt jeden Text in jeder Sprache.
     *
     * @param array<string, int|string> $parameters
     */
    private function translate(string $suffix, array $parameters = []): string
    {
        $key = 'app.personal_data_' . $this->value . '_' . $suffix;
        $translation = __($key, $parameters);

        return is_string($translation)
            ? $translation
            : $key;
    }
}
