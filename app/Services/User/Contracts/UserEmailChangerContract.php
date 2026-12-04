<?php

declare(strict_types=1);

namespace App\Services\User\Contracts;

use App\Enums\ActivityFailureReason;
use App\Enums\EmailChangeCancellationReason;
use App\Models\User;

/**
 * Zweistufige Self-Service-E-Mail-Änderung.
 *
 * Ablauf:
 *   1. `requestChange()` — schreibt `pending_email*`, lässt `email` und
 *      `email_verified_at` UNBERÜHRT, versendet Verifizierungs-Mail an die
 *      neue Adresse und Hinweis-Mail an die alte. Gehört die neue Adresse
 *      schon einem anderen Konto, bekommt dessen Inhaber statt der
 *      Verifizierungs-Mail einen Hinweis, ein ausgetretenes Konto nichts.
 *      Audit: `auth/email_change_requested`.
 *      Eine bestehende offene Anfrage wird durch die neuen Tokens invalidiert
 *      (Spalten-Overwrite) und erhält dabei ihr Abschluss-Event
 *      `auth/email_change_cancelled` mit
 *      `cancelled_via = EmailChangeCancellationReason::SUPERSEDED_BY_NEW_REQUEST`.
 *   2. `confirmChange()` — auf Klick auf den Confirm-Link aus der Verifizierungs-
 *      Mail. Tauscht `email` ← `pending_email`, setzt `email_verified_at = now()`,
 *      leert `pending_email*`. Audit: `auth/email_changed` (ohne Properties:
 *      Subject und Causer = User selbst, Datenminimierung Art. 5(1)(c)).
 *   3. `cancelChange()` — auf Klick auf den Cancel-Link aus der Hinweis-Mail
 *      an die alte Adresse. Leert nur `pending_email*`. Audit:
 *      `auth/email_change_cancelled`, causer=anonymous (Hijack-Opfer hat
 *      typischerweise keine Session).
 *
 * Sicherheitsmodell: Der Token IST die Berechtigung — beide Endpoints sind
 * guest-zugänglich. Confirm und Cancel haben jeweils einen EIGENEN,
 * aktionsgebundenen Token: Die Cancel-Mail an die alte Adresse darf
 * niemanden zum Bestätigen befähigen (Mailbox-Zugriff, Link-Scanner-Logs).
 * In der DB liegen ausschließlich die SHA-256-Hex-Hashes der
 * Klartext-Tokens; Klartext wandert nur durch die URLs in den Mails.
 */
interface UserEmailChangerContract
{
    public function requestChange(User $user, string $newEmail): void;

    /**
     * Auditiert einen Änderungsantrag, der an der Re-Authentifizierung
     * gescheitert ist: `auth/email_change_request_failed` mit dem übergebenen
     * `failure_reason`. Forensisch relevant, weil genau dieser Fehlversuch das
     * Signal für eine gekaperte Session ist — ein legitimer Nutzer kennt sein
     * Passwort. Die versuchte Zieladresse wird nur als Hash abgelegt
     * (`pending_email_hash`, Datenminimierung wie bei `requestChange()`). Es
     * findet keine State-Mutation statt.
     */
    public function recordRequestFailed(
        User $user,
        ?string $attemptedEmail,
        ActivityFailureReason $failureReason,
    ): void;

    /**
     * Akzeptiert nur den CONFIRM-Token. Ein Cancel-Token landet im
     * Invalid-Pfad und wird als `auth/email_change_confirmation_rejected`
     * (`reason = 'cancel_token_on_confirm'`) auditiert — ohne State-Mutation.
     *
     * @throws \App\Services\User\Exceptions\EmailChangeTokenInvalidException Token unbekannt oder Cancel-Token
     * @throws \App\Services\User\Exceptions\EmailChangeTokenExpiredException Token älter als TTL (60 Min)
     * @throws \App\Services\User\Exceptions\EmailChangeTargetNotEligibleException User ist soft-deleted
     * @throws \App\Services\User\Exceptions\EmailChangeConflictException Adresse zwischenzeitlich Drittem belegt
     */
    public function confirmChange(string $plainToken): User;

    /**
     * Akzeptiert nur den CANCEL-Token. Idempotent: unbekannter Token (auch
     * ein Confirm-Token) → No-Op (kein Audit, keine Exception).
     */
    public function cancelChange(string $plainToken): void;

    /**
     * Räumt alle Anfragen, deren `pending_email_sent_at` älter als die TTL
     * ist, schreibt pro Eintrag einen `email_change_cancelled`-Audit-Eintrag
     * mit `cancelled_via = 'ttl_expired'` und gibt die Anzahl der bereinigten
     * Datensätze zurück. Aufgerufen vom Scheduled-Cleanup-Command.
     */
    public function cancelExpired(): int;

    /**
     * Audit: `auth/email_change_cancelled` mit `$reason` als `cancelled_via`.
     * Ohne offenen Wechsel ein No-Op, auch ohne Eintrag. Anders als beim Abbruch
     * über einen Link ist der angemeldete Nutzer der Causer: Der Abbruch folgt
     * aus seiner eigenen Handlung.
     */
    public function cancelOpenChange(User $user, EmailChangeCancellationReason $reason): void;
}
