<?php

declare(strict_types=1);

namespace App\DataTransferObjects;

/**
 * Die Daten eines Bereichs der Auskunft (ADR-0010). Nur skalare Werte, damit JSON- und HTML-Datei dieselben
 * Daten ohne eigene Umwandlung je Bereich ausgeben. Die Feldschlüssel stehen so in der JSON-Datei, die
 * HTML-Datei übersetzt sie.
 */
final readonly class PersonalDataSectionData
{
    /**
     * @param list<array<string, scalar|null>> $rows Ein Datensatz je Zeile.
     * @param array<string, int|string> $retentionParameters Fristen für den Text zur Speicherdauer.
     * @param bool $listable Falsch, wenn die Anwendung die Daten des Bereichs nicht auflisten kann. Leere Zeilen
     *        hießen sonst, es gebe keine.
     */
    public function __construct(
        public array $rows,
        public array $retentionParameters = [],
        public bool $listable = true,
    ) {
    }
}
