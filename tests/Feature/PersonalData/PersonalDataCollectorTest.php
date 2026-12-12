<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\PersonalDataSection;
use App\Services\PersonalData\Contracts\PersonalDataSourceContract;
use App\Services\PersonalData\PersonalDataCollector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\PersonalData\Concerns\CreatesFullyPopulatedAccount;
use Tests\TestCase;

final class PersonalDataCollectorTest extends TestCase
{
    use CreatesFullyPopulatedAccount;
    use RefreshDatabase;

    /**
     * Ohne Quelle fehlte ein Bereich still in der Auskunft, mit zweien stünde er doppelt darin.
     */
    #[Test]
    public function everySectionHasExactlyOneRegisteredSource(): void
    {
        $sections = [];

        foreach (App::tagged(PersonalDataSourceContract::class) as $source) {
            $this->assertInstanceOf(PersonalDataSourceContract::class, $source);
            $sections[] = $source->section()->value;
        }

        foreach (PersonalDataSection::cases() as $case) {
            $this->assertSame(
                1,
                array_count_values($sections)[$case->value] ?? 0,
                sprintf("Für den Bereich '%s' muss genau eine Quelle registriert sein.", $case->value),
            );
        }
    }

    #[Test]
    public function collectsEverySectionInTheOrderOfTheCases(): void
    {
        $collected = App::make(PersonalDataCollector::class)->collect($this->fullyPopulatedAccount());

        $this->assertSame(
            PersonalDataSection::cases(),
            array_column($collected, 'section'),
        );
    }

    /**
     * Die Reihenfolge im Provider hängt davon ab, wann ein Modul seine Quelle eingetragen hat. In der Auskunft
     * soll sie trotzdem fest sein.
     */
    #[Test]
    public function ordersTheSectionsByTheCasesNotByTheRegistration(): void
    {
        $sources = [];

        foreach (App::tagged(PersonalDataSourceContract::class) as $source) {
            $this->assertInstanceOf(PersonalDataSourceContract::class, $source);
            array_unshift($sources, $source);
        }

        $collected = (new PersonalDataCollector($sources))->collect($this->fullyPopulatedAccount());

        $this->assertSame(
            PersonalDataSection::cases(),
            array_column($collected, 'section'),
        );
    }

    /**
     * Die HTML-Datei zeigt die übersetzten Feldnamen. Ein Feld ohne Übersetzung erschiene dort als roher
     * Schlüssel.
     */
    #[Test]
    public function everyReportedFieldHasALabelInBothLocales(): void
    {
        $collected = App::make(PersonalDataCollector::class)->collect($this->fullyPopulatedAccount());

        foreach ($collected as ['section' => $section, 'data' => $data]) {
            $this->assertNotSame([], $data->rows, sprintf("Der Bereich '%s' ist leer.", $section->value));

            foreach ($data->rows as $row) {
                foreach (array_keys($row) as $field) {
                    foreach (['de', 'en'] as $locale) {
                        App::setLocale($locale);
                        $key = 'app.personal_data_' . $section->value . '_field_' . $field;

                        $this->assertNotSame(
                            $key,
                            $section->fieldLabel($field),
                            sprintf("Übersetzungs-Schlüssel '%s' fehlt in Locale '%s'.", $key, $locale),
                        );
                    }
                }
            }
        }
    }
}
