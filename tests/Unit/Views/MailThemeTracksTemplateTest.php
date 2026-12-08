<?php

declare(strict_types=1);

namespace Tests\Unit\Views;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Theme und Vorlagen der Mails sind Kopien: Verbessert Laravel das Original, kommt davon nichts mehr an, und
 * niemand würde es bemerken. Unter `fixtures/` liegt je die Fassung, auf der eine Kopie beruht, damit der Diff
 * beim Fehlschlag Laravels Änderung zeigt. Übernehmen per Dreiwege-Merge, Konflikte auflösen, die Kommentare
 * der Kopie prüfen, dann die Basis nachziehen. Die Kopie ist der Name des Datensatzes, Original und Basis
 * stehen in seinen Daten:
 *
 *     git merge-file <Kopie> tests/Unit/Views/fixtures/<Basis> <Original>
 *     cp <Original> tests/Unit/Views/fixtures/<Basis>
 */
final class MailThemeTracksTemplateTest extends TestCase
{
    #[Test]
    #[DataProvider('copyProvider')]
    public function templateIsUnchanged(string $original, string $baseline): void
    {
        $this->assertFileEquals(
            __DIR__ . '/fixtures/' . $baseline,
            base_path($original),
            'Laravel hat das Original geändert — die Kopie hinkt hinterher.',
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function copyProvider(): iterable
    {
        yield 'resources/views/vendor/mail/html/themes/kumiator.css' => [
            'vendor/laravel/framework/src/Illuminate/Mail/resources/views/html/themes/default.css',
            'laravel-mail-default.css',
        ];
        yield 'resources/views/vendor/mail/html/layout.blade.php' => [
            'vendor/laravel/framework/src/Illuminate/Mail/resources/views/html/layout.blade.php',
            'laravel-mail-html-layout.blade.php',
        ];
        yield 'resources/views/vendor/mail/html/message.blade.php' => [
            'vendor/laravel/framework/src/Illuminate/Mail/resources/views/html/message.blade.php',
            'laravel-mail-html-message.blade.php',
        ];
        yield 'resources/views/vendor/mail/text/message.blade.php' => [
            'vendor/laravel/framework/src/Illuminate/Mail/resources/views/text/message.blade.php',
            'laravel-mail-text-message.blade.php',
        ];
        yield 'resources/views/vendor/notifications/email.blade.php' => [
            'vendor/laravel/framework/src/Illuminate/Notifications/resources/views/email.blade.php',
            'laravel-notifications-email.blade.php',
        ];
    }
}
