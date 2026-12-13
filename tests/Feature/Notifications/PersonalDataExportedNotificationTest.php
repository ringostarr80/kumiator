<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Notifications\PersonalDataExportedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PersonalDataExportedNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function mailWarnsAboutTheDownloadAndLeadsToTheProfile(): void
    {
        $user = User::factory()->make(['name' => 'Erika']);

        $mail = (new PersonalDataExportedNotification())->toMail($user);

        $this->assertSame(__('app.personal_data_exported_subject'), $mail->subject);
        $this->assertSame(__('app.mail_greeting', ['name' => 'Erika']), $mail->greeting);
        $this->assertSame(
            [__('app.personal_data_exported_intro'), __('app.personal_data_exported_warning')],
            $mail->introLines,
        );
        $this->assertSame(__('app.personal_data_exported_action'), $mail->actionText);
        $this->assertSame(route('profile.show'), $mail->actionUrl);
        $this->assertSame([__('app.personal_data_exported_self_hint')], $mail->outroLines);
    }

    #[Test]
    public function goesOutOnlyByMail(): void
    {
        $this->assertSame(['mail'], (new PersonalDataExportedNotification())->via());
    }
}
