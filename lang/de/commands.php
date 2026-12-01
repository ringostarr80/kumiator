<?php

declare(strict_types=1);

return [

    'common' => [
        'ask_email' => 'E-Mail',
        'not_found' => 'Kein Benutzer mit der E-Mail-Adresse ":email" gefunden.',
        'user_found' => 'Benutzer gefunden: :name (:email)',
        'trashed_user_found' => 'Soft-deleted Benutzer gefunden: :name (:email), gelöscht am :deleted_at',
        'aborted' => 'Abgebrochen.',
    ],

    'create_user' => [
        'title' => 'Neuen Benutzer anlegen',
        'ask_name' => 'Name',
        'ask_email_confirm' => 'E-Mail bestätigen',
        'ask_password' => 'Passwort',
        'ask_password_confirm' => 'Passwort bestätigen',
        'ask_role' => 'Rolle',
        'no_roles' => 'Keine Rollen vorhanden. Bitte zuerst eine Rolle mit role:create anlegen.',
        'success' => 'Benutzer ":name" (:email) wurde erfolgreich angelegt.',
    ],

    'delete_user' => [
        'title' => 'Benutzer löschen',
        'confirm_delete' => 'Soll dieser Benutzer wirklich gelöscht werden?',
        'success' => 'Benutzer ":name" (:email) wurde erfolgreich gelöscht.',
    ],

    'restore_user' => [
        'title' => 'Soft-deleted Benutzer wiederherstellen',
        'not_trashed' => 'Benutzer ":email" ist nicht soft-deleted.',
        'confirm_restore' => 'Soll dieser Benutzer wirklich wiederhergestellt werden?',
        'hint' => 'Hinweis: Passkeys wurden beim Löschen entfernt und Sessions beendet;'
            . ' beides wird nicht wiederhergestellt. Der Benutzer muss sich neu anmelden'
            . ' und ggf. seine Passkeys neu registrieren.',
        'permissions_hint' => 'Achtung: Rollen und Direkt-Berechtigungen (z. B. activity-log.view)'
            . ' wurden beim Löschen nicht entfernt und gelten nach der Wiederherstellung'
            . ' sofort wieder.',
        'password_hint' => 'Hinweis: Das Passwort wurde beim Löschen verworfen, ein abgeschalteter'
            . ' Passwort-Login wieder geöffnet. Die Anmeldung führt über den Link zum Zurücksetzen'
            . ' oder user:reset-password.',
        'success' => 'Benutzer ":name" (:email) wurde erfolgreich wiederhergestellt.',
    ],

    'force_delete_user' => [
        'title' => 'Soft-deleted Benutzer endgültig löschen',
        'not_trashed' => 'Benutzer ":email" muss erst per user:delete soft-deleted werden,'
            . ' bevor er endgültig gelöscht werden kann.',
        'warning' => 'Achtung: Diese Aktion ist DSGVO-konform und unwiderruflich.'
            . ' Der Benutzer und alle personenbezogenen Activity-Log-Einträge werden gelöscht.',
        'confirm_force_delete' => 'Soll dieser Benutzer wirklich endgültig gelöscht werden?',
        'success' => 'Benutzer ":email" wurde endgültig gelöscht.',
    ],

    'list_users' => [
        'no_users' => 'Keine Benutzer vorhanden.',
        'header_name' => 'Name',
        'header_email' => 'E-Mail',
        'header_role' => 'Rollen',
        'header_verified' => 'Verifiziert',
        'header_approved' => 'Freigeschaltet',
        'header_created_at' => 'Erstellt am',
        'header_deleted_at' => 'Gelöscht am',
        'total' => 'Gesamt: :count Benutzer',
    ],

    'create_role' => [
        'title' => 'Neue Rolle anlegen',
        'ask_name' => 'Rollenname',
        'success' => 'Rolle ":name" wurde erfolgreich angelegt.',
    ],

    'delete_role' => [
        'title' => 'Rolle löschen',
        'ask_name' => 'Rollenname',
        'role_found' => 'Rolle gefunden: :name (:users_count Benutzer zugewiesen)',
        'confirm_delete' => 'Soll diese Rolle wirklich gelöscht werden?',
        'has_sole_users' => 'Rolle ":name" kann nicht gelöscht werden.'
            . ' :count Benutzer haben nur diese Rolle.',
        'success' => 'Rolle ":name" wurde erfolgreich gelöscht.',
    ],

    'list_roles' => [
        'no_roles' => 'Keine Rollen vorhanden.',
        'header_name' => 'Name',
        'header_users_count' => 'Benutzer',
        'header_created_at' => 'Erstellt am',
        'total' => 'Gesamt: :count Rollen',
    ],

    'assign_role' => [
        'title' => 'Rolle zuweisen',
        'ask_role' => 'Rolle',
        'no_roles' => 'Keine Rollen vorhanden. Bitte zuerst eine Rolle mit role:create anlegen.',
        'already_assigned' => 'Benutzer ":name" (:email) hat die Rolle ":role" bereits.',
        'success' => 'Benutzer ":name" (:email) wurde die Rolle ":role" erfolgreich zugewiesen.',
    ],

    'revoke_role' => [
        'title' => 'Rolle entziehen',
        'ask_role' => 'Rolle',
        'no_roles' => 'Benutzer ":name" (:email) hat keine Rollen.',
        'last_role' => 'Benutzer ":name" (:email) hat nur die Rolle ":role". Die letzte Rolle bleibt;'
            . ' zum Ersetzen zuerst die neue Rolle mit role:assign zuweisen.',
        'not_assigned' => 'Benutzer ":name" (:email) hat die Rolle ":role" nicht mehr.',
        'success' => 'Benutzer ":name" (:email) wurde die Rolle ":role" erfolgreich entzogen.',
    ],

    'activity_log_grant' => [
        'title' => 'Activity-Log-Zugriff gewähren',
        'already_granted' => 'Benutzer ":name" (:email) darf das Activity-Log bereits einsehen.',
        'success' => 'Benutzer ":name" (:email) darf das Activity-Log jetzt einsehen.',
    ],

    'activity_log_revoke' => [
        'title' => 'Activity-Log-Zugriff entziehen',
        'not_granted' => 'Benutzer ":name" (:email) hat keinen Activity-Log-Zugriff.',
        'success' => 'Der Activity-Log-Zugriff für Benutzer ":name" (:email) wurde entzogen.',
    ],

    'approve_user' => [
        'title' => 'Benutzer freischalten',
        'already_approved' => 'Benutzer ":name" (:email) ist bereits freigeschaltet.',
        'success' => 'Benutzer ":name" (:email) wurde erfolgreich freigeschaltet.',
    ],

    'verify_user' => [
        'title' => 'Benutzer verifizieren',
        'already_verified' => 'Benutzer ":name" (:email) ist bereits verifiziert.',
        'success' => 'Benutzer ":name" (:email) wurde erfolgreich verifiziert.',
    ],

    'enable_two_factor' => [
        'title' => 'Zwei-Faktor-Authentifizierung aktivieren',
        'already_enabled' => 'Benutzer ":name" (:email) hat die Zwei-Faktor-Authentifizierung bereits aktiviert.',
        'secret_label' => 'TOTP-Secret:',
        'qr_code_label' => 'QR-Code (zum Einrichten in einer Authenticator-App):',
        'ask_code' => 'Bitte den 6-stelligen Code aus der Authenticator-App eingeben',
        'invalid_code' => 'Ungültiger Code. Die Zwei-Faktor-Authentifizierung wurde nicht aktiviert.',
        'success' => 'Zwei-Faktor-Authentifizierung für Benutzer ":name" (:email) wurde erfolgreich aktiviert.',
        'recovery_codes_label' => 'Wiederherstellungscodes:',
    ],

    'disable_two_factor' => [
        'title' => 'Zwei-Faktor-Authentifizierung deaktivieren',
        'not_enabled' => 'Benutzer ":name" (:email) hat die Zwei-Faktor-Authentifizierung nicht aktiviert.',
        'confirm_disable' => 'Soll die Zwei-Faktor-Authentifizierung wirklich deaktiviert werden?',
        'success' => 'Zwei-Faktor-Authentifizierung für Benutzer ":name" (:email) wurde erfolgreich deaktiviert.',
    ],

    'reset_password' => [
        'title' => 'Passwort zurücksetzen',
        'ask_password' => 'Neues Passwort',
        'ask_password_confirm' => 'Neues Passwort bestätigen',
        'success' => 'Das Passwort für Benutzer ":name" (:email) wurde erfolgreich zurückgesetzt.',
        'confirm_reenable_password_login' => 'Für dieses Konto ist die Anmeldung per Passwort'
            . ' abgeschaltet. Soll sie wieder eingeschaltet werden?',
        'password_login_reenabled' => 'Hinweis: Die Anmeldung per Passwort war für dieses Konto'
            . ' abgeschaltet und gilt jetzt wieder.',
        'password_login_kept_disabled' => 'Hinweis: Für dieses Konto bleibt die Anmeldung per Passwort'
            . ' abgeschaltet. Das neue Passwort gilt erst nach dem Wiedereinschalten.',
    ],

    'cleanup_pending_email_changes' => [
        'none' => 'Keine abgelaufenen E-Mail-Änderungsanfragen vorhanden.',
        'success' => ':count abgelaufene E-Mail-Änderungsanfrage(n) bereinigt.',
    ],

];
