<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Wer Sitzung und Passwort erbeutet hat, nimmt mit der Auskunft alle Daten der Person mit, ohne dass sich am Konto
 * etwas ändert. Die Mail ist das Einzige, woran die Person es bemerkt. Sie geht deshalb bei jedem Download raus, auch
 * wenn die Person ihn aller Wahrscheinlichkeit nach selbst angestoßen hat.
 */
final class PersonalDataExportedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('app.personal_data_exported_subject'))
            ->greeting(__('app.mail_greeting', ['name' => $notifiable->name]))
            ->line(__('app.personal_data_exported_intro'))
            ->line(__('app.personal_data_exported_warning'))
            ->action(__('app.personal_data_exported_action'), route('profile.show'))
            ->line(__('app.personal_data_exported_self_hint'));
    }
}
