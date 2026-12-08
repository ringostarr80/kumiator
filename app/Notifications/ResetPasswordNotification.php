<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;
use Override;

/**
 * Über die Queue, weil nur eine bekannte Adresse eine Mail auslöst: Ein
 * synchroner Versand verlängerte genau diese Antworten und verriete damit, zu
 * welcher Adresse ein Konto besteht.
 *
 * `ShouldBeEncrypted`, weil der Job den Token im Klartext trägt und in `jobs`
 * bzw. `failed_jobs` liegt, während `password_reset_tokens` ihn nur als Hash
 * hält.
 */
final class ResetPasswordNotification extends ResetPassword implements ShouldQueue, ShouldBeEncrypted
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
        $expire = Config::integer('auth.passwords.' . Config::string('auth.defaults.passwords') . '.expire');

        return (new MailMessage())
            ->subject(__('app.reset_password_subject'))
            ->greeting(__('app.mail_greeting_without_name'))
            ->line(__('app.reset_password_intro'))
            ->action(__('app.reset_password_action'), $url)
            ->line(__('app.reset_password_ttl', ['count' => $expire]))
            ->line(__('app.reset_password_ignore'));
    }
}
