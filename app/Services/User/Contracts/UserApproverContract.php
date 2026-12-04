<?php

declare(strict_types=1);

namespace App\Services\User\Contracts;

use App\Models\User;

/**
 * Schaltet einen Benutzer frei (setzt `approved_at`) und sagt ihm per Mail,
 * dass er sich anmelden kann.
 *
 * Audit (bewusst implizit): Anders als der `UserEmailVerifierContract` schreibt
 * dieser Service KEINEN expliziten Activity-Log-Eintrag. `approved_at` steht in
 * der `logOnly`-Liste des Activity-Log-Setups am `User`-Model, weshalb der
 * `saveOrFail()` bereits einen Eintrag erzeugt; der `Activity::saving`-Hook
 * mappt das generische `updated`-Event auf den fachlichen Code `user_approved`.
 * Im CLI-Pfad hängt der `ConsoleActorContext` zusätzlich `cli_actor` an und
 * nullt den Causer.
 *
 * Der Service prüft unter einer Sperre des Kontos, ob es schon freigeschaltet
 * ist. Schalten zwei Admins gleichzeitig frei, sähen ohne die Sperre beide ein
 * wartendes Konto: Die Freischaltung stünde zweimal im Audit-Log, und das
 * Mitglied bekäme zwei Mails.
 */
interface UserApproverContract
{
    /**
     * @return bool `false`, wenn das Konto schon freigeschaltet war. Dann ändert sich nichts.
     */
    public function approve(User $user): bool;
}
