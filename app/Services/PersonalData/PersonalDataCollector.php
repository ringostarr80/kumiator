<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\Enums\PersonalDataSection;
use App\Models\User;

/**
 * Die Quellen kommen per Tag, damit ein Fachmodul seine Quelle registriert, ohne diese Klasse zu ändern
 * (ADR-0010).
 */
final readonly class PersonalDataCollector
{
    /**
     * @param iterable<\App\Services\PersonalData\Contracts\PersonalDataSourceContract> $sources
     */
    public function __construct(private iterable $sources)
    {
    }

    /**
     * In der Reihenfolge der Cases, nicht der Registrierung: Sie ist die Reihenfolge in der Auskunft.
     *
     * @return list<array{section: PersonalDataSection, data: \App\DataTransferObjects\PersonalDataSectionData}>
     */
    public function collect(User $user): array
    {
        $sourcesBySection = [];

        foreach ($this->sources as $source) {
            $sourcesBySection[$source->section()->value][] = $source;
        }

        $sections = [];

        foreach (PersonalDataSection::cases() as $section) {
            foreach ($sourcesBySection[$section->value] ?? [] as $source) {
                $sections[] = ['section' => $section, 'data' => $source->collect($user)];
            }
        }

        return $sections;
    }
}
