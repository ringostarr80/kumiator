<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Enums\PasskeyChange;
use App\Models\User;
use App\Notifications\PasskeyChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PasskeyChangedNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function addedMailNamesThePasskeyAndLeadsToTheProfile(): void
    {
        $user = User::factory()->make(['name' => 'Erika']);

        $mail = (new PasskeyChangedNotification(PasskeyChange::ADDED, 'Mein iPhone'))->toMail($user);

        $this->assertSame(__('app.passkey_added_subject'), $mail->subject);
        $this->assertSame(__('app.mail_greeting', ['name' => 'Erika']), $mail->greeting);
        $this->assertContains(__('app.passkey_added_intro', ['passkey' => 'Mein iPhone']), $mail->introLines);
        $this->assertSame(route('profile.show'), $mail->actionUrl);
    }

    #[Test]
    public function removedMailNamesThePasskey(): void
    {
        $user = User::factory()->make();

        $mail = (new PasskeyChangedNotification(PasskeyChange::REMOVED, 'Altes Handy'))->toMail($user);

        $this->assertSame(__('app.passkey_removed_subject'), $mail->subject);
        $this->assertContains(__('app.passkey_removed_intro', ['passkey' => 'Altes Handy']), $mail->introLines);
    }

    #[Test]
    public function passkeyNameIsNotRenderedAsMarkdownLink(): void
    {
        $user = User::factory()->make();
        $name = '[Jetzt widerrufen](https://evil.example)';

        $html = (string)(new PasskeyChangedNotification(PasskeyChange::ADDED, $name))->toMail($user)->render();

        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringContainsString($name, $html);
    }
}
