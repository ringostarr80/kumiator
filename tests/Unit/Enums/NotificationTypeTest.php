<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\NotificationType;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Lang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ein Typ ohne Text zeigte im Postfach den rohen Schlüssel, einer ohne Ziel ließe das Postfach beim Anzeigen
 * scheitern.
 */
final class NotificationTypeTest extends TestCase
{
    #[Test]
    #[DataProvider('typeProvider')]
    public function textExistsInBothLocales(NotificationType $type): void
    {
        $key = 'app.notification_' . $type->value;

        foreach (['de', 'en'] as $locale) {
            $translation = Lang::get($key, [], $locale);

            $this->assertIsString($translation, sprintf("'%s' liefert keinen String in '%s'.", $key, $locale));
            $this->assertNotSame(
                $key,
                $translation,
                sprintf("Übersetzungs-Schlüssel '%s' fehlt in Locale '%s'.", $key, $locale),
            );
        }
    }

    #[Test]
    #[DataProvider('typeProvider')]
    public function urlPointsIntoTheApplication(NotificationType $type): void
    {
        $this->assertStringStartsWith(Config::string('app.url') . '/', $type->url([]));
    }

    /**
     * @return iterable<string, array{NotificationType}>
     */
    public static function typeProvider(): iterable
    {
        foreach (NotificationType::cases() as $case) {
            yield $case->value => [$case];
        }
    }
}
