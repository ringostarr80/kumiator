<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\PersonalDataSection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ein Bereich ohne Texte zeigte in der Auskunft rohe Schlüssel statt der Angaben nach Art. 15 Abs. 1 DSGVO.
 */
final class PersonalDataSectionTest extends TestCase
{
    #[Test]
    #[DataProvider('textProvider')]
    public function textExistsInBothLocales(PersonalDataSection $section, string $text): void
    {
        $key = 'app.personal_data_' . $section->value . '_' . $text;

        foreach (['de', 'en'] as $locale) {
            App::setLocale($locale);

            $translation = match ($text) {
                'title' => $section->title(),
                'purpose' => $section->purpose(),
                'origin' => $section->origin(),
                default => $section->retention([]),
            };

            $this->assertNotSame(
                $key,
                $translation,
                sprintf("Übersetzungs-Schlüssel '%s' fehlt in Locale '%s'.", $key, $locale),
            );
        }
    }

    #[Test]
    public function retentionFillsInTheConfiguredPeriod(): void
    {
        Lang::addLines(['app.personal_data_account_retention' => 'Gelöscht nach :days Tagen.'], 'de');
        App::setLocale('de');

        $this->assertSame('Gelöscht nach 90 Tagen.', PersonalDataSection::ACCOUNT->retention(['days' => 90]));
    }

    #[Test]
    public function fieldLabelUsesTheKeyOfTheSection(): void
    {
        App::setLocale('de');

        $this->assertSame('E-Mail-Adresse', PersonalDataSection::ACCOUNT->fieldLabel('email'));
    }

    /**
     * @return iterable<string, array{PersonalDataSection, string}>
     */
    public static function textProvider(): iterable
    {
        foreach (PersonalDataSection::cases() as $case) {
            foreach (['title', 'purpose', 'origin', 'retention'] as $text) {
                yield $case->value . ' ' . $text => [$case, $text];
            }
        }
    }
}
