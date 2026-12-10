<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\User;
use App\Notifications\Contracts\InboxNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Channels\DatabaseChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Ohne diesen Hinweis erführe niemand von einer Registrierung, bevor der Registrant nachfragt. Neben dem Postfach
 * geht er per Mail, weil sich Admins nicht täglich anmelden.
 *
 * Name und Adresse des Registranten stehen bewusst nicht in der Mail: Mails laufen über fremde Server, die Daten
 * stehen hinter dem Link (Art. 5 Abs. 1 lit. c DSGVO).
 */
final class RegistrationAwaitingApprovalNotification extends Notification implements InboxNotification, ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(): array
    {
        return ['mail', DatabaseChannel::class];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('app.registration_pending_subject'))
            ->greeting(__('app.mail_greeting', ['name' => $notifiable->name]))
            ->line(__('app.registration_pending_intro'))
            ->action(__('app.registration_pending_action'), $this->databaseType()->url($this->toDatabase()))
            ->line(__('app.registration_pending_reason'));
    }

    public function databaseType(): NotificationType
    {
        return NotificationType::REGISTRATION_AWAITING_APPROVAL;
    }

    /**
     * Auch im Postfach kein Verweis auf den Registranten: Das Löschen seines Kontos müsste sonst die Postfächer
     * der Admins mit erfassen (ADR-0009).
     *
     * @return array<string, scalar|null>
     */
    public function toDatabase(): array
    {
        return [];
    }
}
