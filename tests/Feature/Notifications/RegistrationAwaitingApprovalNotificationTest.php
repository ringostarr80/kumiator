<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\RegistrationAwaitingApprovalNotification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class RegistrationAwaitingApprovalNotificationTest extends TestCase
{
    #[Test]
    public function mailLeadsToTheAccountsAwaitingApproval(): void
    {
        $admin = User::factory()->make(['name' => 'Ada']);

        $mail = (new RegistrationAwaitingApprovalNotification())->toMail($admin);

        $this->assertSame(__('app.registration_pending_subject'), $mail->subject);
        $this->assertSame(__('app.mail_greeting', ['name' => 'Ada']), $mail->greeting);
        $this->assertContains(__('app.registration_pending_intro'), $mail->introLines);
        $this->assertSame(__('app.registration_pending_action'), $mail->actionText);
        $this->assertSame(route('admin.users', ['pending' => 1]), $mail->actionUrl);
        $this->assertContains(__('app.registration_pending_reason'), $mail->outroLines);
    }

    /**
     * Admins melden sich nicht täglich an. Stünde der Hinweis nur im Postfach, sähen sie ihn zu spät.
     */
    #[Test]
    public function inboxDoesNotReplaceTheMail(): void
    {
        $this->assertContains('mail', (new RegistrationAwaitingApprovalNotification())->via());
    }
}
