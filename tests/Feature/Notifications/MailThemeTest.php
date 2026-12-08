<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MailThemeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function mailsCarryNoPosition(): void
    {
        $html = $this->renderMail();

        $this->assertStringNotContainsString('position:', $html);
        // Gegenprobe: Ohne sie bestünde der Test auch, wenn gar kein Theme mehr inline landet
        $this->assertStringContainsString('font-family:', $html);
    }

    #[Test]
    public function onlyTheButtonCarriesBoxSizing(): void
    {
        $html = $this->renderMail();

        $this->assertSame(1, substr_count($html, 'box-sizing:'));
        $this->assertMatchesRegularExpression('/<a [^>]*class="button [^>]*box-sizing: border-box/', $html);
    }

    #[Test]
    public function textAlignAvoidsFlowRelativeValues(): void
    {
        $html = $this->renderMail();

        $this->assertDoesNotMatchRegularExpression('/text-align: (start|end)/', $html);
        $this->assertMatchesRegularExpression('/<h1 [^>]*text-align: left/', $html);
    }

    #[Test]
    public function centeredTablesRelyOnAlignAttributes(): void
    {
        $html = $this->renderMail();

        $this->assertDoesNotMatchRegularExpression('/<table class="action"[^>]*text-align/', $html);
        $this->assertDoesNotMatchRegularExpression('/<table class="footer"[^>]*text-align/', $html);
        // Die Attribute kommen aus Laravels Blade-Vorlagen, die kein Hash-Test bewacht; ohne sie wäre nichts
        // mehr zentriert
        $this->assertMatchesRegularExpression('/<table class="action"[^>]*>\s*<tr>\s*<td align="center"/', $html);
        $this->assertMatchesRegularExpression(
            '/<table class="footer"[^>]*>\s*<tr>\s*<td class="content-cell" align="center"/',
            $html,
        );
    }

    private function renderMail(): string
    {
        return (string) (new AccountApprovedNotification())->toMail(User::factory()->make())->render();
    }
}
