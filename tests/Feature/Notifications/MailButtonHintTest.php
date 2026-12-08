<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

final class MailButtonHintTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[DataProvider('hintProvider')]
    public function hintBelowTheButtonIsInTheLanguageOfTheMail(string $locale, string $hint): void
    {
        $email = $this->sendMail($locale);

        $html = $email->getHtmlBody();
        $this->assertIsString($html);
        $this->assertStringContainsString($hint, $html);

        $text = $email->getTextBody();
        $this->assertIsString($text);
        $this->assertStringContainsString($hint, $text);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function hintProvider(): iterable
    {
        yield 'de' => [
            'de',
            'Falls der Button „Zur Anmeldung“ nicht funktioniert, kopiere den folgenden Link in die Adresszeile'
                . ' deines Browsers:',
        ];
        yield 'en' => [
            'en',
            'If you\'re having trouble clicking the "Go to login" button, copy and paste the URL below into your web'
                . ' browser:',
        ];
    }

    private function sendMail(string $locale): Email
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
}
