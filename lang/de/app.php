<?php

declare(strict_types=1);

return [

    // Navigation
    'dashboard' => 'Dashboard',
    'login' => 'Anmelden',
    'log_in' => 'Anmelden',
    'log_out' => 'Abmelden',
    'register' => 'Registrieren',
    'manage_account' => 'Konto verwalten',
    'manage_team' => 'Team verwalten',
    'team_settings' => 'Team-Einstellungen',
    'create_new_team' => 'Neues Team erstellen',
    'switch_teams' => 'Team wechseln',
    'profile' => 'Profil',

    // Welcome page
    'welcome_title' => 'Willkommen bei :name',
    'welcome_subtitle' => 'Diese Web-Applikation dient der zentralen Verwaltung deines Vereins. Mitglieder,'
        . ' Beiträge und weitere vereinsinterne Daten lassen sich hier übersichtlich erfassen und pflegen.',
    'to_dashboard' => 'Zum Dashboard',

    // Language switcher
    'language' => 'Sprache',
    'lang_de' => 'Deutsch',
    'lang_en' => 'English',

    // Common
    'email' => 'E-Mail',
    'password' => 'Passwort',
    'name' => 'Name',
    'save' => 'Speichern',
    'saved' => 'Gespeichert.',
    'cancel' => 'Abbrechen',
    'close' => 'Schließen',
    'confirm' => 'Bestätigen',
    'delete' => 'Löschen',
    'enable' => 'Aktivieren',
    'disable' => 'Deaktivieren',
    'unknown' => 'Unbekannt',
    'done' => 'Erledigt.',
    'whoops' => 'Hoppla! Etwas ist schiefgelaufen.',

    // Auth - Login
    'remember_me' => 'Angemeldet bleiben',
    'forgot_password' => 'Passwort vergessen?',
    'forgot_password_description' => 'Passwort vergessen? Kein Problem. Gib einfach deine E-Mail-Adresse ein und'
        . ' wir senden dir einen Link zum Zurücksetzen deines Passworts.',
    'email_password_reset_link' => 'Link zum Zurücksetzen senden',
    'save_password' => 'Passwort speichern',
    'confirm_password' => 'Passwort bestätigen',
    'already_registered' => 'Bereits registriert?',

    // Auth - Two Factor
    'two_factor_auth' => 'Zwei-Faktor-Authentifizierung',
    'two_factor_description' => 'Füge deinem Konto zusätzliche Sicherheit durch Zwei-Faktor-Authentifizierung hinzu.',
    'two_factor_finish_enabling' => 'Aktivierung der Zwei-Faktor-Authentifizierung abschließen.',
    'two_factor_enabled' => 'Du hast die Zwei-Faktor-Authentifizierung aktiviert.',
    'two_factor_not_enabled' => 'Du hast die Zwei-Faktor-Authentifizierung nicht aktiviert.',
    'two_factor_prompt' => 'Wenn die Zwei-Faktor-Authentifizierung aktiviert ist, wirst du bei der Anmeldung nach'
        . ' einem sicheren, zufälligen Token gefragt. Du kannst diesen Token aus der Google Authenticator-App auf'
        . ' deinem Smartphone abrufen.',
    'two_factor_scan_qr_finish' => 'Um die Aktivierung der Zwei-Faktor-Authentifizierung abzuschließen,'
        . ' scanne den folgenden QR-Code mit der Authenticator-App auf deinem Smartphone oder gib den'
        . ' Einrichtungsschlüssel ein und trage den generierten OTP-Code ein.',
    'two_factor_scan_qr_enabled' => 'Die Zwei-Faktor-Authentifizierung ist jetzt aktiviert. Scanne den folgenden'
        . ' QR-Code mit der Authenticator-App auf deinem Smartphone oder gib den Einrichtungsschlüssel ein.',
    'setup_key' => 'Einrichtungsschlüssel',
    'two_factor_recovery_store' => 'Speichere diese Wiederherstellungscodes in einem sicheren Passwort-Manager.'
        . ' Sie können verwendet werden, um den Zugriff auf dein Konto wiederherzustellen,'
        . ' falls dein Zwei-Faktor-Authentifizierungsgerät verloren geht.',
    'code' => 'Code',
    'recovery_code' => 'Wiederherstellungscode',
    'use_recovery_code' => 'Wiederherstellungscode verwenden',
    'use_auth_code' => 'Authentifizierungscode verwenden',
    'regenerate_recovery_codes' => 'Wiederherstellungscodes neu generieren',
    'show_recovery_codes' => 'Wiederherstellungscodes anzeigen',
    'two_factor_confirm_code' => 'Bitte bestätige den Zugriff auf dein Konto, indem du den Authentifizierungscode'
        . ' aus deiner Authenticator-App eingibst.',
    'two_factor_confirm_recovery' => 'Bitte bestätige den Zugriff auf dein Konto, indem du einen deiner'
        . ' Notfall-Wiederherstellungscodes eingibst.',

    // Auth - Confirm Password
    'confirm_password_title' => 'Passwort bestätigen',
    'confirm_identity_title' => 'Identität bestätigen',
    'confirm_password_security' => 'Bitte bestätige aus Sicherheitsgründen dein Passwort, um fortzufahren.',
    'secure_area' => 'Dies ist ein geschützter Bereich der Anwendung. Bitte bestätige dein Passwort,'
        . ' bevor du fortfährst.',
    'password_confirmation_unavailable' => 'Für dieses Konto ist die Passwort-Anmeldung abgeschaltet und es ist'
        . ' kein Passkey hinterlegt. Eine Bestätigung ist hier nicht möglich — bitte wende dich an die Administration.',

    // Auth - Email Verification
    'verify_email_description' => 'Bevor du fortfährst, bestätige bitte deine E-Mail-Adresse über einen Link, den'
        . ' wir dir per E-Mail schicken. Hast du keinen erhalten oder ist er abgelaufen, fordere unten einen neuen'
        . ' an.',
    'verification_link_sent_profile' => 'Ein neuer Bestätigungslink wurde an die in deinen Profileinstellungen'
        . ' angegebene E-Mail-Adresse gesendet.',
    'resend_verification_email' => 'Bestätigungs-E-Mail senden',
    'edit_profile' => 'Profil bearbeiten',
    'email_already_verified_message' => 'Deine E-Mail-Adresse war bereits bestätigt.',
    'email_verified_message' => 'Deine E-Mail-Adresse ist bestätigt.',
    'password_set_pending_approval_message' => 'Dein Passwort wurde gespeichert. Wir benachrichtigen dich, sobald'
        . ' ein Administrator dein Konto freigeschaltet hat.',
    'login_pending_approval_message' => 'Dein Konto wartet noch auf die Freischaltung. Wir benachrichtigen dich,'
        . ' sobald ein Administrator es freigeschaltet hat.',

    // Auth - Registration Pending
    'registration_pending_title' => 'Konto wartet auf Freischaltung',
    'registration_pending_message' => 'Vielen Dank für deine Registrierung. Ein Administrator prüft dein Konto'
        . ' und schaltet es zeitnah frei. Du erhältst eine Benachrichtigung, sobald du dich anmelden kannst.',

    // Auth - Registration
    'registration_submitted' => 'Vielen Dank! Wir haben dir eine E-Mail mit den nächsten Schritten geschickt.'
        . ' Kommt sie nicht an, fordere über „Passwort vergessen?" einen Link an.',
    'agree_terms' => 'Ich stimme den :terms_of_service und der :privacy_policy zu',
    'terms_of_service' => 'Nutzungsbedingungen',
    'privacy_policy' => 'Datenschutzrichtlinie',

    // Profile Information
    'profile_information' => 'Profilinformationen',
    'profile_information_description' => 'Aktualisiere die Profilinformationen und E-Mail-Adresse deines Kontos.',
    'photo' => 'Foto',
    'select_new_photo' => 'Neues Foto auswählen',
    'remove_photo' => 'Foto entfernen',
    'profile_photo_max_size' => 'Maximale Dateigröße: :size',
    'profile_photo_limited_by_server' => '(durch Server-Konfiguration begrenzt)',
    'profile_photo_upload_failed' => 'Das Foto konnte nicht hochgeladen werden — '
        . 'es überschreitet vermutlich das zulässige Limit von :size.',

    // Profilfoto-Optimizer: Exception-Messages für nicht-erwartbare GD-/IO-Fehler.
    // Werden nur im 500-Fehlerpfad sichtbar (Logs, Debug-Ausgabe).
    'profile_photo_optimizer_read_failed' => 'Das hochgeladene Profilfoto konnte nicht gelesen werden.',
    'profile_photo_optimizer_not_an_image' => 'Das hochgeladene Profilfoto konnte nicht als Bild gelesen werden.',
    'profile_photo_optimizer_too_many_pixels' => 'Das Profilfoto hat zu viele Pixel'
        . ' (maximal :max_megapixels Megapixel).',
    'profile_photo_optimizer_rotation_failed' => 'Das Profilfoto konnte nicht in die richtige Lage gedreht werden.',
    'profile_photo_optimizer_thumbnail_buffer_failed' => 'Für das Profilfoto-Thumbnail konnte kein Bildpuffer'
        . ' angelegt werden.',
    'profile_photo_optimizer_temp_file_failed' => 'Für das optimierte Profilfoto konnte keine temporäre Datei'
        . ' angelegt werden.',
    'profile_photo_optimizer_encode_failed' => 'Das Profilfoto konnte nicht als AVIF kodiert werden.',

    'role' => 'Rolle|Rollen',
    'email_unverified' => 'Deine E-Mail-Adresse ist nicht verifiziert.',
    'resend_verification' => 'Klicke hier, um die Bestätigungs-E-Mail erneut zu senden.',
    'verification_link_sent_email' => 'Ein neuer Bestätigungslink wurde an deine E-Mail-Adresse gesendet.',

    // Update Password
    'update_password' => 'Passwort ändern',
    'update_password_description' => 'Stelle sicher, dass dein Konto ein langes, zufälliges Passwort verwendet,'
        . ' um sicher zu bleiben.',
    'current_password' => 'Aktuelles Passwort',
    'new_password' => 'Neues Passwort',

    // Browser Sessions
    'browser_sessions' => 'Browser-Sitzungen',
    'browser_sessions_description' => 'Verwalte und beende deine aktiven Sitzungen auf anderen Browsern und Geräten.',
    'browser_sessions_info' => 'Falls nötig, kannst du alle deine anderen Browser-Sitzungen auf all deinen Geräten'
        . ' beenden. Einige deiner letzten Sitzungen sind unten aufgelistet; diese Liste ist jedoch möglicherweise'
        . ' nicht vollständig. Wenn du glaubst, dass dein Konto kompromittiert wurde, solltest du auch dein Passwort'
        . ' ändern.',
    'this_device' => 'Dieses Gerät',
    'last_active' => 'Zuletzt aktiv',
    'logout_other_sessions' => 'Andere Browser-Sitzungen beenden',
    'logout_other_sessions_confirm' => 'Möchtest du wirklich alle anderen Browser-Sitzungen auf all deinen Geräten'
        . ' beenden?',

    // My Data
    'my_data' => 'Meine Daten',
    'my_data_description' => 'Lade alle Daten herunter, die über dich gespeichert sind.',
    'my_data_info' => 'Du bekommst eine ZIP-Datei mit einer Übersicht zum Lesen im Browser, denselben Daten in'
        . ' maschinenlesbarer Form und, falls vorhanden, deinem Profilfoto. Nach jedem Download geht zur Sicherheit'
        . ' eine E-Mail an dich.',
    'my_data_download' => 'Daten herunterladen',

    // Delete Account
    'delete_account' => 'Konto löschen',
    'delete_account_description' => 'Dein Konto dauerhaft löschen.',
    'delete_account_info' => 'Sobald dein Konto gelöscht wird, werden alle zugehörigen Daten unwiderruflich gelöscht.'
        . ' Bitte lade vor dem Löschen alle Daten herunter, die du behalten möchtest.',
    'delete_account_confirm' => 'Bist du sicher, dass du dein Konto löschen möchtest? Sobald dein Konto gelöscht wird,'
        . ' werden alle zugehörigen Daten unwiderruflich gelöscht.',

    // Team Invitation Email
    'team_invitation' => 'Du wurdest eingeladen, dem Team :team beizutreten!',
    'team_invitation_no_account' => 'Wenn du noch kein Konto hast, kannst du eines erstellen, indem du auf die'
        . ' Schaltfläche unten klickst. Nach der Kontoerstellung kannst du auf die Einladungsannahme-Schaltfläche'
        . ' in dieser E-Mail klicken, um die Teameinladung anzunehmen:',
    'create_account' => 'Konto erstellen',
    'team_invitation_has_account' => 'Wenn du bereits ein Konto hast, kannst du diese Einladung annehmen, indem du'
        . ' auf die Schaltfläche unten klickst:',
    'team_invitation_accept' => 'Du kannst diese Einladung annehmen, indem du auf die Schaltfläche unten klickst:',
    'accept_invitation' => 'Einladung annehmen',
    'team_invitation_discard' => 'Wenn du keine Einladung zu diesem Team erwartet hast,'
        . ' kannst du diese E-Mail ignorieren.',

    // Passkeys
    'passkeys' => 'Passkeys',
    'passkeys_description' => 'Verwalte deine Passkeys für eine passwortlose Anmeldung.'
        . ' Passkeys sind sicherer als Passwörter und deutlich einfacher zu verwenden.',
    'passkeys_empty' => 'Du hast noch keine Passkeys registriert.',
    'passkey_second_hint' => 'Du hast erst einen Passkey. Richte am besten einen zweiten ein,'
        . ' etwa auf einem Sicherheitsschlüssel oder in einem anderen Passwort-Manager,'
        . ' damit du auch dann noch in dein Konto kommst, wenn der erste verloren geht.',
    'add_passkey' => 'Passkey hinzufügen',
    'passkey_name' => 'Passkey-Name',
    'passkey_name_placeholder' => 'z.B. iPhone, MacBook, YubiKey',
    'passkey_default_name' => 'Mein Passkey',
    'passkey_added' => 'Passkey erfolgreich hinzugefügt.',
    'passkey_deleted' => 'Passkey gelöscht.',
    'passkey_delete_confirm' => 'Möchtest du diesen Passkey wirklich löschen?',
    'passkey_delete_last_blocked' => 'Das ist dein letzter Passkey.'
        . ' Solange die Passwort-Anmeldung abgeschaltet ist, käme niemand mehr in das Konto.',
    'password_login_title' => 'Passwort-Anmeldung',
    'password_login_description' => 'Steuert, ob dieses Konto sich noch mit E-Mail-Adresse und Passwort anmelden darf.',
    'password_login_state_on' => 'Die Anmeldung mit Passwort ist möglich.',
    'password_login_state_off' => 'Die Anmeldung ist nur noch per Passkey möglich.',
    'password_login_disable' => 'Passwort-Anmeldung abschalten',
    'password_login_enable' => 'Passwort-Anmeldung wieder zulassen',
    'password_login_needs_passkey' => 'Registriere zuerst einen Passkey — sonst führt kein Weg mehr in das Konto.',
    'password_login_disabled_flash' => 'Die Passwort-Anmeldung ist abgeschaltet.',
    'password_login_enabled_flash' => 'Die Passwort-Anmeldung ist wieder zugelassen.',
    'password_change_passkey_hint' => 'Bestätige den Wechsel mit deinem Passkey.'
        . ' Dein bisheriges Passwort zählt an diesem Konto nicht mehr.',
    'password_login_disabled_hint' => 'Danach bestätigst du Änderungen auf dieser Seite mit deinem Passkey'
        . ' statt mit dem Passwort, und der Link zum Zurücksetzen wird nicht mehr verschickt.'
        . ' Wer seinen letzten Passkey verliert, braucht die Hilfe einer Administration.',
    'password_login_enable_warning' => 'Dein Passwort aus der Zeit vor dem Abschalten wird dabei verworfen,'
        . ' und deine anderen Geräte werden abgemeldet.'
        . ' Willst du dich danach wieder mit Passwort anmelden, setze vorher oben unter „Passwort ändern" ein neues'
        . ' — sonst bleibt nur „Passwort vergessen?" auf der Anmeldeseite, nachdem du dich abgemeldet hast.',
    'passkey_rename' => 'Umbenennen',
    'passkey_renamed' => 'Passkey umbenannt.',
    'passkey_registered_at' => 'Registriert am',
    'passkey_last_used' => 'Zuletzt verwendet',
    'passkey_never_used' => 'Noch nicht verwendet',
    'sign_in_with_passkey' => 'Mit Passkey anmelden',
    'passkey_auth_error' => 'Passkey-Anmeldung fehlgeschlagen. Bitte versuche es erneut.',
    'passkey_session_expired' => 'Authentifizierungs-Sitzung abgelaufen. Bitte versuche es erneut.',
    'passkey_registration_session_expired' => 'Registrierungs-Sitzung abgelaufen. Bitte versuche es erneut.',
    'passkey_empty_request' => 'Leerer Anfrage-Body.',
    'passkey_authentication_failed' => 'Authentifizierung fehlgeschlagen.',
    'passkey_registration_failed' => 'Passkey-Registrierung fehlgeschlagen.',
    'passkey_registration_server_error' => 'Der Passkey konnte nicht gespeichert werden. Bitte versuche es'
        . ' später erneut.',
    'passkey_confirmation_failed' => 'Die Bestätigung mit dem Passkey ist fehlgeschlagen.'
        . ' Bitte versuche es erneut.',
    'passkey_confirmation_server_error' => 'Die Bestätigung konnte nicht abgeschlossen werden. Bitte versuche'
        . ' es später erneut.',
    'passkey_confirmation_no_passkey' => 'Für dieses Konto ist kein Passkey hinterlegt.',
    'confirm_with_passkey' => 'Mit Passkey bestätigen',
    'confirm_password_or_passkey_security' => 'Bitte weise aus Sicherheitsgründen erneut nach, dass du es'
        . ' bist, um fortzufahren.',
    // Abbruch, Timeout und ein voller Sicherheitsschlüssel kommen ununterscheidbar als
    // `NotAllowedError` an, und der Text dient zugleich als Ausweichtext für jeden Fehler
    // ohne Server-Antwort. Deshalb beide Ursachen nur als Möglichkeit nennen.
    'passkey_registration_aborted' => 'Der Passkey wurde nicht angelegt. Möglicherweise wurde der Vorgang'
        . ' abgebrochen — oder, falls du einen Sicherheitsschlüssel verwendest, ist dort kein Platz mehr frei.',
    'passkey_confirmation_expired' => 'Die Passwortbestätigung ist abgelaufen. Bitte bestätige dein Passwort'
        . ' erneut.',
    'passkey_too_many_attempts' => 'Zu viele Versuche. Bitte warte einen Moment und versuche es erneut.',
    'passkey_page_expired' => 'Deine Sitzung ist abgelaufen. Bitte lade die Seite neu.',
    'passkey_login_expired' => 'Deine Anmeldung ist abgelaufen. Bitte melde dich erneut an.',
    'unsupported_media_type' => 'Nicht unterstützter Medientyp.',
    'request_payload_too_large' => 'Die Anfrage ist zu groß.',

    // Welcome Component (Jetstream Dashboard)
    'welcome_jetstream' => 'Willkommen in deiner Jetstream-Anwendung!',
    'welcome_jetstream_description' => 'Laravel Jetstream bietet einen eleganten und robusten Ausgangspunkt für deine'
        . ' nächste Laravel-Anwendung. Laravel wurde entwickelt, um dir beim Erstellen deiner Anwendung mit einer'
        . ' einfachen, leistungsstarken und angenehmen Entwicklungsumgebung zu helfen.',
    'documentation' => 'Dokumentation',
    'documentation_description' => 'Laravel verfügt über eine hervorragende Dokumentation, die jeden Aspekt des'
        . ' Frameworks abdeckt. Egal ob du neu im Framework bist oder bereits Erfahrung hast, wir empfehlen dir,'
        . ' die gesamte Dokumentation von Anfang bis Ende zu lesen.',
    'explore_documentation' => 'Dokumentation erkunden',
    'laracasts' => 'Laracasts',
    'laracasts_description' => 'Laracasts bietet Tausende von Video-Tutorials zur Entwicklung mit Laravel, PHP und'
        . ' JavaScript. Schau sie dir an und verbessere deine Entwicklungsfähigkeiten dabei enorm.',
    'start_watching_laracasts' => 'Laracasts ansehen',
    'tailwind' => 'Tailwind',
    'tailwind_description' => 'Laravel Jetstream basiert auf Tailwind, einem großartigen Utility-First-CSS-Framework,'
        . ' das dir nicht im Weg steht. Du wirst erstaunt sein, wie einfach du frische, moderne Designs erstellen und'
        . ' pflegen kannst.',
    'authentication' => 'Authentifizierung',
    'authentication_description' => 'Authentifizierungs- und Registrierungsansichten sind in Laravel Jetstream'
        . ' enthalten, ebenso wie die Unterstützung für E-Mail-Verifizierung und das Zurücksetzen vergessener'
        . ' Passwörter. So kannst du direkt mit dem Wichtigsten beginnen: dem Erstellen deiner Anwendung.',

    // Activity-Log (Admin)
    'activity_log' => 'Aktivitätsprotokoll',
    'activity_log_empty' => 'Es sind keine Einträge im Aktivitätsprotokoll vorhanden.',
    'activity_log_when' => 'Zeitpunkt',
    'activity_log_log_name' => 'Kategorie',
    'activity_log_event' => 'Ereignis',
    'activity_log_causer' => 'Ausgelöst von',
    'activity_log_subject' => 'Betroffener Datensatz',
    'activity_log_description' => 'Beschreibung',
    'activity_log_properties' => 'Details',
    'activity_log_properties_show' => 'Details anzeigen',
    'activity_log_properties_modal_title' => 'Aktivitäts-Details',
    'activity_log_properties_modal_close' => 'Schließen',
    'activity_log_deleted_record' => ':type (gelöscht)',
    'activity_log_filter_toggle' => 'Filter',
    'activity_log_filter_date_from' => 'Von',
    'activity_log_filter_date_to' => 'Bis',
    'activity_log_filter_all' => 'Alle',
    'activity_log_filter_reset' => 'Filter zurücksetzen',
    'activity_log_filter_date_invalid' => 'Bitte ein gültiges Datum (JJJJ-MM-TT) angeben.',
    'activity_log_filter_date_range' => 'Das Bis-Datum darf nicht vor dem Von-Datum liegen.',
    'activity_log_no_matches' => 'Keine Einträge für die aktuelle Filterauswahl.',

    // Kontenverwaltung (Admin)
    'users' => 'Benutzer',
    'users_name' => 'Name',
    'users_email' => 'E-Mail',
    'users_roles' => 'Rollen',
    'users_verified' => 'E-Mail bestätigt',
    'users_approved' => 'Freigeschaltet',
    'users_created_at' => 'Erstellt am',
    'users_yes' => 'Ja',
    'users_no' => 'Nein',
    'users_filter_pending' => 'Nur nicht freigeschaltete',
    'users_none_pending' => 'Kein Konto wartet auf Freischaltung.',
    'users_actions' => 'Aktionen',
    'users_approve' => 'Freischalten',
    'users_approve_success' => 'Das Konto von :name ist freigeschaltet.',
    'users_already_approved' => 'Das Konto von :name war schon freigeschaltet.',
    'users_change_roles' => 'Rollen ändern',
    'users_roles_of' => 'Rollen von :name',
    'users_role_assign' => 'Zuweisen',
    'users_role_revoke' => 'Entziehen',
    'users_role_assigned' => 'Das Konto von :name hat jetzt die Rolle :role.',
    'users_role_already_assigned' => 'Das Konto von :name hatte die Rolle :role schon.',
    'users_role_revoked' => 'Dem Konto von :name ist die Rolle :role entzogen.',
    'users_role_not_assigned' => 'Das Konto von :name hatte die Rolle :role nicht mehr.',
    'users_role_last' => 'Die Rolle :role bleibt, weil sie die letzte des Kontos von :name ist.'
        . ' Zum Ersetzen zuerst die neue Rolle zuweisen.',
    'users_delete' => 'Löschen',
    'users_delete_title' => 'Konto von :name löschen',
    'users_delete_confirm' => 'Das Konto verschwindet aus der Liste und wird abgemeldet. Passkeys und Passwort'
        . ' werden entfernt. Wiederherstellen lässt es sich nur über die Konsole.',
    'users_deleted' => 'Das Konto von :name ist gelöscht.',
    'users_confirmation_expired' => 'Deine Bestätigung ist abgelaufen, es wurde nichts geändert. Bestätige beim'
        . ' nächsten Versuch noch einmal deine Identität.',

    // Vereinsstammdaten (Admin)
    'club' => 'Verein',
    'club_details' => 'Stammdaten',
    'club_details_description' => 'Name und Anschrift des Vereins. Die Anschrift darf leer bleiben, sonst braucht'
        . ' sie Straße, Postleitzahl und Ort.',
    'club_name' => 'Name des Vereins',
    'club_street' => 'Straße und Hausnummer',
    'club_postal_code' => 'Postleitzahl',
    'club_city' => 'Ort',
    'club_outdated' => 'Jemand hat die Stammdaten inzwischen geändert. Das Formular zeigt jetzt den aktuellen Stand.'
        . ' Trage deine Änderung bitte noch einmal ein.',

    // Activity-Log: fachliche Ereignis-Beschreibungen
    'activity_passkey_registered' => 'Passkey registriert',
    'activity_passkey_renamed' => 'Passkey umbenannt',
    'activity_passkey_removed' => 'Passkey gelöscht',
    'activity_passkey_login_succeeded' => 'Passkey-Anmeldung erfolgreich',
    'activity_passkey_login_failed' => 'Passkey-Anmeldung fehlgeschlagen',
    'activity_passkey_registration_failed' => 'Passkey-Registrierung fehlgeschlagen',
    'activity_passkey_confirmation_succeeded' => 'Bestätigung per Passkey erfolgreich',
    'activity_passkey_confirmation_failed' => 'Bestätigung per Passkey fehlgeschlagen',
    'activity_authorization_denied' => 'Autorisierung verweigert',
    'activity_activity_log_viewed' => 'Aktivitätsprotokoll eingesehen',
    'activity_personal_data_exported' => 'Auskunft über gespeicherte Daten erstellt',
    'activity_password_login_succeeded' => 'Passwort-Anmeldung erfolgreich',
    'activity_remember_login_succeeded' => 'Anmeldung über „Angemeldet bleiben"',
    'activity_logout' => 'Abmeldung',
    'activity_login_failed' => 'Anmeldung fehlgeschlagen',
    'activity_login_unapproved' => 'Anmeldung abgelehnt (Konto nicht freigeschaltet)',
    'activity_login_password_disabled' => 'Anmeldung abgelehnt (Passwort-Anmeldung abgeschaltet)',
    'activity_login_locked_out' => 'Anmeldung gesperrt (zu viele Fehlversuche)',
    'activity_password_updated' => 'Passwort geändert',
    'activity_password_update_failed' => 'Passwortänderung fehlgeschlagen',
    'activity_password_confirmation_failed' => 'Passwort-Bestätigung fehlgeschlagen',
    'activity_password_attempts_locked_out' => 'Abgemeldet (zu viele Passwortversuche)',
    'activity_password_login_disabled' => 'Passwort-Anmeldung abgeschaltet',
    'activity_password_login_enabled' => 'Passwort-Anmeldung wieder zugelassen',
    'activity_password_reset' => 'Passwort zurückgesetzt',
    'activity_password_reset_requested' => 'Passwort-Reset-Link angefordert',
    'activity_password_reset_failed' => 'Passwort-Reset abgelehnt',
    'activity_user_self_registered' => 'Konto durch Selbstregistrierung angelegt',
    'activity_registration_email_taken' => 'Registrierung mit vergebener E-Mail-Adresse',
    'activity_user_created' => 'Konto angelegt',
    'activity_user_approved' => 'Konto freigeschaltet',
    'activity_user_renamed' => 'Name geändert',
    'activity_user_deleted' => 'Konto gelöscht (soft-delete)',
    'activity_user_restored' => 'Konto wiederhergestellt',
    'activity_email_verified' => 'E-Mail-Adresse bestätigt',
    'activity_email_verification_requested' => 'Bestätigungs-E-Mail erneut angefordert',
    'activity_email_change_requested' => 'E-Mail-Änderung beantragt',
    'activity_email_changed' => 'E-Mail-Adresse geändert',
    'activity_email_change_cancelled' => 'E-Mail-Änderung abgebrochen',
    'activity_email_change_confirmation_rejected' => 'E-Mail-Änderungs-Bestätigung abgelehnt',
    'activity_email_change_request_failed' => 'E-Mail-Änderung fehlgeschlagen',
    'activity_email_verification_failed' => 'E-Mail-Bestätigung fehlgeschlagen',
    'activity_other_sessions_logged_out' => 'Andere Browser-Sessions abgemeldet',
    'activity_other_devices_logged_out' => 'Andere Geräte abgemeldet',
    'activity_account_self_deleted' => 'Konto durch Nutzer selbst gelöscht (anonymisiert)',
    'activity_account_admin_force_deleted' => 'Konto durch Administrator endgültig gelöscht (anonymisiert)',
    'activity_api_token_created' => 'API-Token erstellt',
    'activity_api_token_revoked' => 'API-Token widerrufen',
    'activity_api_token_permissions_changed' => 'API-Token-Berechtigungen geändert',
    'activity_profile_photo_updated' => 'Profilfoto aktualisiert',
    'activity_profile_photo_removed' => 'Profilfoto entfernt',
    'activity_2fa_enabled' => 'Zwei-Faktor-Authentifizierung aktiviert',
    'activity_2fa_confirmed' => 'Zwei-Faktor-Authentifizierung bestätigt',
    'activity_2fa_disabled' => 'Zwei-Faktor-Authentifizierung deaktiviert',
    'activity_2fa_setup_aborted' => 'Zwei-Faktor-Setup abgebrochen',
    'activity_2fa_recovery_codes_regenerated' => 'Recovery-Codes neu erzeugt',
    'activity_2fa_recovery_code_used' => 'Recovery-Code verwendet',
    'activity_2fa_failed' => 'Zwei-Faktor-Code ungültig',
    'activity_role_attached' => 'Rolle zugewiesen',
    'activity_role_detached' => 'Rolle entzogen',
    'activity_role_created' => 'Rolle angelegt',
    'activity_role_deleted' => 'Rolle gelöscht',
    'activity_permission_attached' => 'Berechtigung zugewiesen',
    'activity_permission_detached' => 'Berechtigung entzogen',
    'activity_club_updated' => 'Vereinsstammdaten geändert',

    // Morph-Typen (Anzeigenamen für die in AppServiceProvider registrierte Morph-Map)
    'morph_user' => 'Benutzer',
    'morph_passkey' => 'Passkey',
    'morph_role' => 'Rolle',
    'morph_club' => 'Verein',

    // Anrede der App-eigenen Mails
    'mail_greeting' => 'Hallo :name,',
    'mail_greeting_without_name' => 'Hallo,',

    // Grußformel aller Mails, darunter steht der Vereinsname
    'mail_salutation' => 'Viele Grüße',

    // Hinweis unter dem Button aller Mails, dahinter steht der Link
    'mail_action_hint' => 'Falls der Button „:actionText“ nicht funktioniert, kopiere den folgenden Link in die'
        . ' Adresszeile deines Browsers:',

    // E-Mail-Änderung: Mail-Texte
    'email_change_verify_subject' => 'Bestätige deine neue E-Mail-Adresse',
    'email_change_verify_intro' => 'für dein Konto wurde eine Änderung der E-Mail-Adresse auf :email beantragt.'
        . ' Klicke auf den folgenden Button, um die neue Adresse zu bestätigen — erst dann wird sie übernommen.',
    'email_change_verify_action' => 'Neue E-Mail-Adresse bestätigen',
    'email_change_verify_ttl' => 'Aus Sicherheitsgründen läuft dieser Link nach 60 Minuten ab.',
    'email_change_verify_ignore' => 'Wenn du diese Änderung nicht angefragt hast, ignoriere diese E-Mail einfach.'
        . ' Eine zusätzliche Hinweis-Mail mit Abbruch-Link wurde an deine alte Adresse gesendet.',
    'email_change_requested_subject' => 'Sicherheitshinweis: Änderung deiner E-Mail-Adresse beantragt',
    'email_change_requested_intro' => 'für dein Konto wurde eine Änderung der E-Mail-Adresse auf :email beantragt.'
        . ' Diese Adresse erhält parallel eine Bestätigungs-Mail.',
    'email_change_requested_warning' => 'Falls du diese Änderung NICHT selbst veranlasst hast, brich sie umgehend ab.'
        . ' Bis zur Bestätigung über die neue Adresse bleibt diese aktuelle Adresse für deinen Login gültig.',
    'email_change_requested_cancel_action' => 'Änderung abbrechen',
    'email_change_requested_ttl' => 'Die Anfrage läuft nach 60 Minuten automatisch ab.',
    'email_change_requested_self_hint' => 'Wenn du die Änderung selbst angestoßen hast, ist nichts weiter zu tun.',
    'email_change_target_taken_subject' => 'Deine E-Mail-Adresse wurde für ein anderes Konto angegeben',
    'email_change_target_taken_intro' => 'in einem anderen Konto wurde soeben beantragt, die E-Mail-Adresse auf deine'
        . ' zu ändern. Sie gehört bereits zu deinem Konto, deshalb wird die Änderung nicht übernommen.',
    'email_change_target_taken_hint' => 'Wolltest du deine Adresse für ein weiteres Konto verwenden, wende dich an'
        . ' die Administration. Andernfalls kannst du diese E-Mail ignorieren. An deinem Konto hat sich nichts'
        . ' geändert.',

    // Passkey-Bestand: Hinweis-Mail an den Kontoinhaber
    'passkey_added_subject' => 'Sicherheitshinweis: Neuer Passkey in deinem Konto',
    'passkey_removed_subject' => 'Sicherheitshinweis: Passkey aus deinem Konto entfernt',
    'passkey_added_intro' => 'in deinem Konto wurde soeben der Passkey „:passkey" hinzugefügt.',
    'passkey_removed_intro' => 'aus deinem Konto wurde soeben der Passkey „:passkey" entfernt.',
    'passkey_changed_warning' => 'Falls du das NICHT selbst warst, prüfe umgehend die Passkeys in deinem Profil'
        . ' und ändere dein Passwort.',
    'passkey_changed_action' => 'Passkeys verwalten',
    'passkey_changed_self_hint' => 'Wenn du die Änderung selbst vorgenommen hast, ist nichts weiter zu tun.',

    // Auskunft heruntergeladen: Hinweis-Mail an den Kontoinhaber
    'personal_data_exported_subject' => 'Sicherheitshinweis: Deine Daten wurden heruntergeladen',
    'personal_data_exported_intro' => 'über dein Konto wurde soeben eine Auskunft mit allen Daten heruntergeladen,'
        . ' die die Anwendung über dich gespeichert hat.',
    'personal_data_exported_warning' => 'Falls du das NICHT selbst warst, hat jemand anderes Zugriff auf dein Konto.'
        . ' Beende umgehend alle anderen Browser-Sitzungen in deinem Profil und ändere dein Passwort.',
    'personal_data_exported_action' => 'Profil öffnen',
    'personal_data_exported_self_hint' => 'Wenn du die Auskunft selbst heruntergeladen hast, ist nichts weiter zu'
        . ' tun.',

    // Registrierung mit vergebener Adresse: Hinweis-Mail an den Kontoinhaber
    'account_exists_subject' => 'Registrierungsversuch mit deiner E-Mail-Adresse',
    'account_exists_intro' => 'mit deiner E-Mail-Adresse wollte sich soeben jemand neu registrieren. Du hast bereits'
        . ' ein Konto, deshalb wurde kein weiteres angelegt.',
    'account_exists_action' => 'Zur Anmeldung',
    'account_exists_ignore' => 'Wenn du das nicht warst, kannst du diese E-Mail ignorieren. An deinem Konto hat sich'
        . ' nichts geändert.',

    // Freischaltung durch einen Administrator
    'account_approved_subject' => 'Dein Konto ist freigeschaltet',
    'account_approved_intro' => 'ein Administrator hat dein Konto freigeschaltet. Du kannst dich jetzt anmelden.',
    'account_approved_action' => 'Zur Anmeldung',
    'account_approved_password_hint' => 'Hast du noch kein Passwort festgelegt, fordere auf der Anmeldeseite über'
        . ' „Passwort vergessen?“ einen Link an.',
    'account_approved_ignore' => 'Wenn du dich nicht registriert hast, kannst du diese E-Mail ignorieren.',

    // Wartende Registrierung: Hinweis an alle, die freischalten dürfen
    'registration_pending_subject' => 'Eine Registrierung wartet auf Freischaltung',
    'registration_pending_intro' => 'jemand hat sich registriert und die E-Mail-Adresse bestätigt. Das Konto wartet'
        . ' jetzt auf die Freischaltung.',
    'registration_pending_action' => 'Wartende Konten ansehen',
    'registration_pending_reason' => 'Du bekommst diese E-Mail, weil du Konten freischalten darfst.',

    // Postfach: ein Text je `NotificationType`
    'notification_registration_awaiting_approval' => 'Eine Registrierung wartet auf Freischaltung.',

    // Postfach: Glocke und Klappliste in der Navigation
    'notifications_title' => 'Benachrichtigungen',
    'notifications_bell_label' => '{0} Benachrichtigungen|{1} Benachrichtigungen, 1 ungelesen'
        . '|[2,*] Benachrichtigungen, :count ungelesen',
    'notifications_mark_all_read' => 'Alle als gelesen markieren',
    'notifications_unread' => 'Ungelesen',
    'notifications_empty' => 'Keine Benachrichtigungen.',

    // Auskunft: je `PersonalDataSection` Titel, Zweck, Herkunft, Speicherdauer und Feldnamen
    'personal_data_account_title' => 'Konto',
    'personal_data_account_purpose' => 'Damit du dich anmelden und die Anwendung nutzen kannst. Die Rollen und'
        . ' einzeln vergebenen Rechte legen fest, was du darfst. Die Angaben zur Sicherheit schützen dein Konto vor'
        . ' fremdem Zugriff.',
    'personal_data_account_origin' => 'Name und E-Mail-Adresse hast du bei der Registrierung oder im Profil'
        . ' angegeben, oder der Betreiber hat sie beim Anlegen des Kontos eingetragen. Freischaltung und Rollen'
        . ' vergibt ein Admin oder der Betreiber, einzeln vergebene Rechte nur der Betreiber. Zeitpunkte, Kennungen'
        . ' und Angaben zur Sicherheit erzeugt die Anwendung.',
    'personal_data_account_retention' => 'Bis das Konto gelöscht wird. Löschst du es im Profil selbst, sind die'
        . ' Daten sofort endgültig gelöscht. Löscht es ein Admin, bleibt es gespeichert, damit es sich'
        . ' wiederherstellen lässt, bis der Betreiber es endgültig löscht.',
    'personal_data_account_field_id' => 'Interne Kennung',
    'personal_data_account_field_name' => 'Name',
    'personal_data_account_field_email' => 'E-Mail-Adresse',
    'personal_data_account_field_email_verified_at' => 'E-Mail-Adresse bestätigt am',
    'personal_data_account_field_pending_email' => 'Neue E-Mail-Adresse, noch nicht bestätigt',
    'personal_data_account_field_pending_email_confirm_token_hash' => 'Link zum Bestätigen der neuen Adresse'
        . ' gespeichert',
    'personal_data_account_field_pending_email_cancel_token_hash' => 'Link zum Abbrechen der Änderung gespeichert',
    'personal_data_account_field_pending_email_sent_at' => 'Änderung der E-Mail-Adresse beantragt am',
    'personal_data_account_field_approved_at' => 'Freigeschaltet am',
    'personal_data_account_field_password' => 'Passwort gespeichert',
    'personal_data_account_field_password_changed_at' => 'Passwort zuletzt gesetzt am',
    'personal_data_account_field_password_login_disabled_at' => 'Anmeldung mit Passwort abgeschaltet am',
    'personal_data_account_field_remember_token' => 'Schlüssel für „Angemeldet bleiben“ gespeichert',
    'personal_data_account_field_two_factor_secret' => 'Geheimnis für die Zwei-Faktor-Authentifizierung'
        . ' gespeichert',
    'personal_data_account_field_two_factor_recovery_codes' => 'Wiederherstellungscodes gespeichert',
    'personal_data_account_field_two_factor_confirmed_at' => 'Zwei-Faktor-Authentifizierung bestätigt am',
    'personal_data_account_field_webauthn_user_handle' => 'Kennung des Kontos auf deinen Passkeys',
    'personal_data_account_field_profile_photo_path' => 'Profilfoto (Dateiname)',
    'personal_data_account_field_roles' => 'Rollen',
    'personal_data_account_field_permissions' => 'Einzeln vergebene Rechte',
    'personal_data_account_field_password_reset_token' => 'Link zum Zurücksetzen des Passworts gespeichert',
    'personal_data_account_field_password_reset_requested_at' => 'Link zum Zurücksetzen angefordert am',
    'personal_data_account_field_created_at' => 'Angelegt am',
    'personal_data_account_field_updated_at' => 'Zuletzt geändert am',
    'personal_data_account_field_deleted_at' => 'Gelöscht am',
    'personal_data_passkeys_title' => 'Passkeys',
    'personal_data_passkeys_purpose' => 'Damit du dich mit deinen Passkeys anmelden kannst und im Profil siehst,'
        . ' welche eingerichtet sind.',
    'personal_data_passkeys_origin' => 'Dein Gerät hat den Passkey erzeugt, als du ihn im Profil eingerichtet hast.'
        . ' Den Namen hast du selbst vergeben. Zähler, Sicherungsstatus und letzte Nutzung aktualisiert die'
        . ' Anwendung bei jeder Anmeldung mit dem Passkey.',
    'personal_data_passkeys_retention' => 'Bis du den Passkey im Profil entfernst oder das Konto gelöscht wird.',
    'personal_data_passkeys_field_id' => 'Interne Kennung',
    'personal_data_passkeys_field_uuid' => 'Öffentliche Kennung',
    'personal_data_passkeys_field_name' => 'Name',
    'personal_data_passkeys_field_credential_id' => 'Kennung des Passkeys',
    'personal_data_passkeys_field_credential_public_key' => 'Öffentlicher Schlüssel mit Angaben deines Geräts',
    'personal_data_passkeys_field_counter' => 'Signaturzähler',
    'personal_data_passkeys_field_transports' => 'Verbindungswege des Geräts',
    'personal_data_passkeys_field_backup_eligible' => 'Kann gesichert werden',
    'personal_data_passkeys_field_backup_state' => 'Ist gesichert',
    'personal_data_passkeys_field_aaguid' => 'Gerätemodell (AAGUID)',
    'personal_data_passkeys_field_last_used_at' => 'Zuletzt genutzt am',
    'personal_data_passkeys_field_created_at' => 'Eingerichtet am',
    'personal_data_passkeys_field_updated_at' => 'Zuletzt geändert am',
    'personal_data_sessions_title' => 'Sitzungen',
    'personal_data_sessions_purpose' => 'Damit du angemeldet bleibst und im Profil siehst, wo du angemeldet bist.'
        . ' So kannst du fremde Sitzungen erkennen und beenden.',
    'personal_data_sessions_origin' => 'IP-Adresse und Browser übermittelt dein Browser mit jeder Anfrage. Den'
        . ' Zeitpunkt der letzten Aktivität setzt die Anwendung.',
    'personal_data_sessions_retention' => 'Bis du dich abmeldest. Eine Sitzung, die :minutes Minuten nicht genutzt'
        . ' wurde, läuft ab und wird bald danach gelöscht. Wird das Konto gelöscht, sofort.',
    'personal_data_sessions_field_ip_address' => 'IP-Adresse',
    'personal_data_sessions_field_user_agent' => 'Browser (User-Agent)',
    'personal_data_sessions_field_last_activity' => 'Zuletzt aktiv am',
    'personal_data_notifications_title' => 'Benachrichtigungen',
    'personal_data_notifications_purpose' => 'Damit du im Postfach siehst, was deine Aufmerksamkeit braucht.',
    'personal_data_notifications_origin' => 'Die Anwendung legt sie an, wenn etwas geschieht, um das du dich'
        . ' kümmern sollst.',
    'personal_data_notifications_retention' => 'Nach :days Tagen, gelesen oder nicht. Wird das Konto endgültig'
        . ' gelöscht, sofort.',
    'personal_data_notifications_field_id' => 'Kennung',
    'personal_data_notifications_field_type' => 'Art',
    'personal_data_notifications_field_text' => 'Text',
    'personal_data_notifications_field_url' => 'Link',
    'personal_data_notifications_field_read_at' => 'Gelesen am',
    'personal_data_notifications_field_created_at' => 'Erhalten am',
    'personal_data_notifications_field_updated_at' => 'Zuletzt geändert am',
    'personal_data_activity_log_title' => 'Aktivitätsprotokoll',
    'personal_data_activity_log_purpose' => 'Damit sich nachweisen lässt, wer wann etwas an Konten, Rollen und'
        . ' Zugängen geändert hat, und damit Angriffe auf dein Konto auffallen.',
    'personal_data_activity_log_origin' => 'Die Anwendung schreibt einen Eintrag, wenn du dich anmeldest, etwas an'
        . ' deinem Konto änderst oder als Admin handelst, wenn ein Admin dein Konto ändert und wenn jemand versucht,'
        . ' sich mit deiner Adresse anzumelden oder zu registrieren.',
    'personal_data_activity_log_retention' => 'Nach :days Tagen, Einträge der Kategorie „forensic“ nach'
        . ' :forensic_days Tagen. Wird das Konto endgültig gelöscht, werden die Einträge über das Konto sofort'
        . ' gelöscht, und in Einträgen, in denen du gehandelt hast, fehlt danach der Verweis auf dich.',
    'personal_data_activity_log_field_created_at' => 'Zeitpunkt',
    'personal_data_activity_log_field_channel' => 'Kategorie',
    'personal_data_activity_log_field_event' => 'Ereignis',
    'personal_data_activity_log_field_description' => 'Beschreibung',
    'personal_data_activity_log_field_causer' => 'Ausgelöst von',
    'personal_data_activity_log_field_subject' => 'Betroffener Datensatz',
    'personal_data_activity_log_field_subject_id' => 'Kennung des betroffenen Datensatzes',
    'personal_data_activity_log_field_attribute_changes' => 'Änderungen',
    'personal_data_activity_log_field_properties' => 'Details',

    // Auskunft: feste Texte der HTML-Datei, darunter die Angaben nach Art. 15 Abs. 1 DSGVO, die nicht von einem
    // Bereich abhängen
    'personal_data_export_title' => 'Deine gespeicherten Daten',
    'personal_data_export_intro' => 'Hier steht alles, was die Anwendung über dich gespeichert hat, Stand'
        . ' :created_at. Dieselben Daten liegen maschinenlesbar in der Datei :json bei, etwa um sie in ein anderes'
        . ' Programm zu übernehmen.',
    'personal_data_export_photo' => 'Dein Profilfoto liegt als Datei :file bei.',
    'personal_data_export_timestamps' => 'Zeitpunkte stehen im Format ISO 8601: Datum, Uhrzeit und Abstand zur'
        . ' koordinierten Weltzeit (UTC).',
    'personal_data_export_secrets' => 'Passwort, Schlüssel und Codes, mit denen du dich anmeldest, stehen hier nur'
        . ' mit der Angabe, ob sie gespeichert sind. Ihr Wert sagt dir nichts, wäre in einer verlorenen Datei aber'
        . ' ein Schlüssel zu deinem Konto.',
    'personal_data_export_rights_title' => 'Deine Rechte',
    'personal_data_export_recipients' => 'Wem der Verein deine Daten übermittelt, etwa dem Hoster oder dem'
        . ' Mail-Anbieter, und ob Daten in ein Land außerhalb der Europäischen Union oder an eine internationale'
        . ' Organisation gehen, steht in seiner Datenschutzinformation.',
    'personal_data_export_rights' => 'Du kannst verlangen, dass der Verein unrichtige Daten berichtigt'
        . ' (Art. 16 DSGVO), deine Daten löscht (Art. 17 DSGVO) oder ihre Verarbeitung einschränkt (Art. 18 DSGVO).'
        . ' Aus Gründen, die sich aus deiner besonderen Situation ergeben, kannst du einer Verarbeitung'
        . ' widersprechen, die auf einem berechtigten Interesse oder einer Aufgabe im öffentlichen Interesse beruht'
        . ' (Art. 21 DSGVO). Wende dich dafür an den Verein.',
    'personal_data_export_complaint' => 'Du kannst dich bei einer Datenschutz-Aufsichtsbehörde beschweren,'
        . ' insbesondere in dem EU-Staat, in dem du dich gewöhnlich aufhältst oder arbeitest oder in dem der'
        . ' mutmaßliche Verstoß geschah (Art. 77 DSGVO).',
    'personal_data_export_automated_decision' => 'Es gibt keine automatisierte Entscheidung einschließlich'
        . ' Profiling nach Art. 22 DSGVO.',
    'personal_data_export_purpose' => 'Zweck',
    'personal_data_export_origin' => 'Herkunft',
    'personal_data_export_retention' => 'Speicherdauer',
    'personal_data_export_empty' => 'Dazu ist nichts gespeichert.',
    'personal_data_export_not_listable' => 'Diese Daten werden gespeichert, lassen sich in dieser Installation aber'
        . ' nicht auflisten.',
    'personal_data_export_yes' => 'ja',
    'personal_data_export_no' => 'nein',

    // Registrierung mit freier oder unbestätigter Adresse: Reset-Link an das Postfach
    'complete_registration_subject' => 'Registrierung abschließen',
    'complete_registration_intro' => 'zu deiner E-Mail-Adresse liegt eine Registrierung vor, die noch nicht'
        . ' bestätigt ist. Lege dein Passwort über den Button fest, damit ist auch deine E-Mail-Adresse bestätigt.',
    'complete_registration_action' => 'Passwort festlegen',
    'complete_registration_ignore' => 'Wenn du dich nicht registriert hast, kannst du diese E-Mail ignorieren.',

    // Passwort vergessen: Reset-Link
    'reset_password_subject' => 'Passwort zurücksetzen',
    'reset_password_intro' => 'für dein Konto wurde ein Link zum Zurücksetzen des Passworts angefordert.',
    'reset_password_action' => 'Passwort zurücksetzen',
    'reset_password_ttl' => 'Aus Sicherheitsgründen läuft dieser Link nach :count Minuten ab.',
    'reset_password_ignore' => 'Wenn du das nicht angefordert hast, kannst du diese E-Mail ignorieren.',

    // Bestätigung der E-Mail-Adresse
    'verify_email_subject' => 'Bestätige deine E-Mail-Adresse',
    'verify_email_intro' => 'bitte bestätige deine E-Mail-Adresse über den folgenden Button.',
    'verify_email_action' => 'E-Mail-Adresse bestätigen',
    'verify_email_ignore' => 'Wenn du kein Konto angelegt hast, kannst du diese E-Mail ignorieren.',

    // E-Mail-Änderung: Landingpages (GET nebenwirkungsfrei, Aktion per POST)
    'email_change_confirm_prompt' => 'Hier bestätigst du die Änderung deiner E-Mail-Adresse. Erst mit dem Klick'
        . ' auf den Button wird die neue Adresse übernommen.',
    'email_change_confirm_button' => 'Neue E-Mail-Adresse bestätigen',
    'email_change_cancel_prompt' => 'Hier brichst du die beantragte Änderung deiner E-Mail-Adresse ab. Deine'
        . ' bisherige Adresse bleibt erhalten.',
    'email_change_cancel_button' => 'Änderung abbrechen',

    // E-Mail-Änderung: View-Nachrichten
    'email_change_confirmed_message' => 'Deine neue E-Mail-Adresse ist jetzt aktiv. Du kannst dich ab sofort mit'
        . ' ihr anmelden.',
    'email_change_expired_message' => 'Dieser Bestätigungslink ist abgelaufen. Bitte stoße die E-Mail-Änderung in'
        . ' deinem Profil erneut an.',
    'email_change_conflict_message' => 'Diese E-Mail-Adresse wird inzwischen von einem anderen Konto verwendet.'
        . ' Bitte wähle eine andere Adresse und stoße die Änderung erneut an.',
    'email_change_invalid_message' => 'Dieser Link ist ungültig.',
    'email_change_cancelled_message' => 'Sofern eine offene E-Mail-Änderung zu diesem Link existierte, wurde sie'
        . ' abgebrochen. Deine bestehende E-Mail-Adresse bleibt unverändert.',

    // E-Mail-Änderung: Profil-Formular (Re-Authentifizierung)
    'email_change_passkey_hint' => 'Bestätige die Änderung deiner E-Mail-Adresse mit deinem Passkey.'
        . ' Dein Passwort zählt an diesem Konto nicht mehr.',
    'email_change_current_password_hint' => 'Bestätige die Änderung deiner E-Mail-Adresse mit deinem'
        . ' aktuellen Passwort.',
    'email_change_current_password_required' => 'Für die Änderung der E-Mail-Adresse ist dein aktuelles'
        . ' Passwort erforderlich.',
    'email_change_too_many_requests' => 'Du hast zu oft eine Änderung der E-Mail-Adresse beantragt.'
        . ' Bitte versuche es später erneut.',

];
