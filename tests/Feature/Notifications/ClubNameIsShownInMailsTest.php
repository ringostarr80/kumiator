<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\Club;
use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

final class ClubNameIsShownInMailsTest extends TestCase
{
    use RefreshDatabase;

    private const string CLUB_NAME = 'TSV Beispielstadt';
    private const string FOOTER_WITH_ADDRESS = self::CLUB_NAME . ' · Musterstraße 1 · 12345 Musterstadt';

    #[Test]
    public function htmlPartShowsTheClubNameInHeaderAndFooter(): void
    {
        $this->giveTheClubAnAddress();

        $html = $this->htmlBodyOf($this->sendMail());

        $this->assertMatchesRegularExpression(
            '/<td class="header"[^>]*>\s*<a [^>]*>\s*' . self::CLUB_NAME . '\s*<\/a>/',
            $html,
        );
        $this->assertMatchesRegularExpression(
            '/<table class="footer".*<p[^>]*>' . self::FOOTER_WITH_ADDRESS . '<\/p>/su',
            $html,
        );
    }

    #[Test]
    public function htmlTitleIsTheClubName(): void
    {
        $this->assertStringContainsString(
            '<title>' . self::CLUB_NAME . '</title>',
            $this->htmlBodyOf($this->sendMail()),
        );
    }

    #[Test]
    public function textPartShowsTheClubNameInHeaderAndFooter(): void
    {
        $this->giveTheClubAnAddress();

        $text = $this->textBodyOf($this->sendMail());

        $this->assertStringStartsWith(self::CLUB_NAME . ': ', $text);
        $this->assertStringEndsWith(self::FOOTER_WITH_ADDRESS, $text);
    }

    #[Test]
    public function footerShowsOnlyTheClubNameWithoutAddress(): void
    {
        $email = $this->sendMail();

        $this->assertMatchesRegularExpression(
            '/<table class="footer".*<p[^>]*>' . self::CLUB_NAME . '<\/p>/s',
            $this->htmlBodyOf($email),
        );
        $this->assertStringEndsWith("\n" . self::CLUB_NAME, $this->textBodyOf($email));
    }

    #[Test]
    #[DataProvider('salutationProvider')]
    public function salutationIsFollowedByTheClubName(string $locale, string $salutation): void
    {
        $email = $this->sendMail($locale);

        $this->assertMatchesRegularExpression(
            '/' . $salutation . '<br>\s*' . self::CLUB_NAME . '<\/p>/u',
            $this->htmlBodyOf($email),
        );
        $this->assertStringContainsString($salutation . "\n" . self::CLUB_NAME, $this->textBodyOf($email));
    }

    /**
     * Vereinsnamen wie „1. FC …“ sind verbreitet, und Grußformel und Fußzeile laufen durch Markdown.
     */
    #[Test]
    public function markdownLeavesTheClubNameAsWritten(): void
    {
        $name = '1. FC *Beispielstadt*';
        Club::query()->sole()->updateOrFail(['name' => $name]);

        $html = $this->htmlBodyOf($this->sendMail());

        $this->assertMatchesRegularExpression('/<br>\s*' . preg_quote($name, '/') . '<\/p>/', $html);
        $this->assertMatchesRegularExpression(
            '/<table class="footer".*<p[^>]*>' . preg_quote($name, '/') . '<\/p>/s',
            $html,
        );
    }

    #[Test]
    public function senderNameStaysTheConfiguredOne(): void
    {
        $from = $this->sendMail()->getFrom();

        $this->assertCount(1, $from);
        $this->assertSame(Config::string('mail.from.name'), $from[0]->getName());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function salutationProvider(): iterable
    {
        yield 'de' => ['de', 'Viele Grüße'];
        yield 'en' => ['en', 'Regards,'];
    }

    protected function setUp(): void
    {
        parent::setUp();

        Club::query()->sole()->updateOrFail(['name' => self::CLUB_NAME]);
    }

    private function giveTheClubAnAddress(): void
    {
        Club::query()->sole()->updateOrFail([
            'street' => 'Musterstraße 1',
            'postal_code' => '12345',
            'city' => 'Musterstadt',
        ]);
    }

    private function sendMail(string $locale = 'de'): Email
    {
        User::factory()->create()->notify((new AccountApprovedNotification())->locale($locale));

        $transport = Mail::mailer()->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $sentMessage = $transport->messages()->sole();
        $this->assertInstanceOf(SentMessage::class, $sentMessage);
        $email = $sentMessage->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $email);

        return $email;
    }

    private function htmlBodyOf(Email $email): string
    {
        $html = $email->getHtmlBody();
        $this->assertIsString($html);

        return $html;
    }

    private function textBodyOf(Email $email): string
    {
        $text = $email->getTextBody();
        $this->assertIsString($text);

        return trim($text);
    }
}
