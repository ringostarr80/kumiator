<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Ohne diese Mail erführe niemand von einer Registrierung, bevor der Registrant nachfragt.
 *
 * Name und Adresse des Registranten stehen bewusst nicht darin: Mails laufen über fremde Server, die Daten
 * stehen hinter dem Link (Art. 5 Abs. 1 lit. c DSGVO).
 */
final class RegistrationAwaitingApprovalNotification extends Notification implements ShouldQueue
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
            ->subject(__('app.registration_pending_subject'))
            ->greeting(__('app.mail_greeting', ['name' => $notifiable->name]))
            ->line(__('app.registration_pending_intro'))
            ->action(__('app.registration_pending_action'), route('admin.users', ['pending' => 1]))
            ->line(__('app.registration_pending_reason'));
    }
}
