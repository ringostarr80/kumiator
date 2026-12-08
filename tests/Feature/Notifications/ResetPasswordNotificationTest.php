<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ResetPasswordNotificationTest extends TestCase
{
    private const string TOKEN = 'reset-token';

    #[Test]
    public function mailLeadsToTheResetFormWithoutUsingTheStoredName(): void
    {
        $user = User::factory()->make(['name' => 'Erika']);

        $mail = $this->mailFor($user);

        $this->assertSame(__('app.reset_password_subject'), $mail->subject);
        $this->assertSame(__('app.mail_greeting_without_name'), $mail->greeting);
        $this->assertContains(__('app.reset_password_intro'), $mail->introLines);
        $this->assertSame(__('app.reset_password_action'), $mail->actionText);
        $this->assertSame(route('password.reset', ['token' => self::TOKEN, 'email' => $user->email]), $mail->actionUrl);
        $this->assertContains(__('app.reset_password_ignore'), $mail->outroLines);
    }

    #[Test]
    public function mailStatesTheConfiguredLinkLifetime(): void
    {
        Config::set('auth.passwords.users.expire', 30);

        $mail = $this->mailFor(User::factory()->make());

        $this->assertContains(__('app.reset_password_ttl', ['count' => 30]), $mail->outroLines);
    }

    private function mailFor(User $user): MailMessage
    {
        $mail = (new ResetPasswordNotification(self::TOKEN))->toMail($user);
        $this->assertInstanceOf(MailMessage::class, $mail);

        return $mail;
    }
}
