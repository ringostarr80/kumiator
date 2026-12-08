<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Override;

/**
 * Über die Queue, damit das Anfordern des Links nicht davon abhängt, ob der
 * Mailserver gerade antwortet.
 */
final class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Eigene Texte, weil Laravel seine nur auf Englisch mitbringt. Anrede ohne
     * Namen: Den eines unbestätigten Kontos kann jeder eingetragen haben.
     *
     * `$url` bleibt ohne nativen Typ: Laravel deklariert keinen, und PHP
     * verbietet, ihn beim Überschreiben einzuengen.
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
     * @param string $url
     */
    #[Override]
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage())
            ->subject(__('app.verify_email_subject'))
            ->greeting(__('app.mail_greeting_without_name'))
            ->line(__('app.verify_email_intro'))
            ->action(__('app.verify_email_action'), $url)
            ->line(__('app.verify_email_ignore'));
    }
}
