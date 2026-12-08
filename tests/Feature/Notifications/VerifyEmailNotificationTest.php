<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class VerifyEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function mailLeadsToTheVerificationWithoutUsingTheStoredName(): void
    {
        $user = User::factory()->unverified()->create(['name' => 'Erika']);

        $mail = (new VerifyEmailNotification())->toMail($user);
        $this->assertInstanceOf(MailMessage::class, $mail);

        $this->assertSame(__('app.verify_email_subject'), $mail->subject);
        $this->assertSame(__('app.mail_greeting_without_name'), $mail->greeting);
        $this->assertContains(__('app.verify_email_intro'), $mail->introLines);
        $this->assertSame(__('app.verify_email_action'), $mail->actionText);
        $actionUrl = $mail->actionUrl;
        $this->assertIsString($actionUrl);
        $this->assertStringStartsWith(
            route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]) . '?',
            $actionUrl,
        );
        $this->assertContains(__('app.verify_email_ignore'), $mail->outroLines);
    }
}
