[← Zurück zur README](../README.md)

# CLI-Kommandos

Alle Verwaltungsaufgaben können direkt über die Kommandozeile durchgeführt werden.
Die Sprache der Ausgaben richtet sich nach der in `.env` gesetzten `APP_LOCALE`.

Konten freischalten, Rollen zuweisen und entziehen sowie Konten löschen geht auch im Admin-Bereich
unter `/admin/users`, für alle mit der Rolle `admin`. Rollen und Löschen sind dort für das eigene
Konto gesperrt, damit sich niemand selbst eine Rolle gibt oder der letzte Admin sich aussperrt. Am
eigenen Konto bleibt dafür die Kommandozeile.

## Inhaltsverzeichnis

- [Benutzerverwaltung](#benutzerverwaltung)
  - [Benutzer anlegen (`user:create`)](#benutzer-anlegen-usercreate)
  - [Benutzer auflisten (`user:list`)](#benutzer-auflisten-userlist)
  - [Benutzer freischalten (`user:approve`)](#benutzer-freischalten-userapprove)
  - [Benutzer verifizieren (`user:verify`)](#benutzer-verifizieren-userverify)
  - [Passwort zurücksetzen (`user:reset-password`)](#passwort-zurücksetzen-userreset-password)
  - [2FA aktivieren (`user:enable-2fa`)](#2fa-aktivieren-userenable-2fa)
  - [2FA deaktivieren (`user:disable-2fa`)](#2fa-deaktivieren-userdisable-2fa)
  - [Benutzer löschen (`user:delete`)](#benutzer-löschen-userdelete)
  - [Benutzer wiederherstellen (`user:restore`)](#benutzer-wiederherstellen-userrestore)
  - [Benutzer endgültig löschen (`user:force-delete`)](#benutzer-endgültig-löschen-userforce-delete)
  - [Auskunft erstellen (`user:export-personal-data`)](#auskunft-erstellen-userexport-personal-data)
- [Rollenverwaltung](#rollenverwaltung)
  - [Rolle zuweisen (`role:assign`)](#rolle-zuweisen-roleassign)
  - [Rolle entziehen (`role:revoke`)](#rolle-entziehen-rolerevoke)
  - [Rollen auflisten (`role:list`)](#rollen-auflisten-rolelist)
- [Activity-Log-Berechtigung](#activity-log-berechtigung)
  - [Zugriff gewähren (`activity-log:grant`)](#activity-log-zugriff-gewähren-activity-loggrant)
  - [Zugriff entziehen (`activity-log:revoke`)](#activity-log-zugriff-entziehen-activity-logrevoke)

---

# Benutzerverwaltung

## Benutzer anlegen (`user:create`)

Nach der Erstinstallation gibt es noch keine Benutzer. Den ersten Administrator-Account
legt man direkt über die Kommandozeile an:

```bash
php artisan user:create
```

Der Befehl fragt interaktiv nach Name, E-Mail-Adresse, Passwort und Rolle:

```
Neuen Benutzer anlegen
----------------------
 Name: Max Mustermann
 E-Mail: max@example.com
 E-Mail bestätigen: max@example.com
 Passwort:
 Passwort bestätigen:
 Rolle:
  [0] admin
  [1] member
 > 0

Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich angelegt.
```

Das Konto ist sofort freigeschaltet, anschließend kann man sich unter `/login` mit den angelegten
Zugangsdaten einloggen. Die E-Mail-Adresse ist dabei noch unbestätigt: Nach der Anmeldung verlangt
die Anwendung, sie über einen Link zu bestätigen, den man auf der angezeigten Seite per Mail
anfordert. Ohne Mailversand, etwa direkt nach der Installation, übernimmt das
[`user:verify`](#benutzer-verifizieren-userverify).

## Benutzer auflisten (`user:list`)

Gibt eine tabellarische Übersicht aller vorhandenen Benutzer aus:

```bash
php artisan user:list
```

```
+----------------+-----------------+--------+-------------+----------------+------------------+
| Name           | E-Mail          | Rollen | Verifiziert | Freigeschaltet | Erstellt am      |
+----------------+-----------------+--------+-------------+----------------+------------------+
| Max Mustermann | max@example.com | admin  | ✓           | ✓              | 19.03.2026 10:00 |
+----------------+-----------------+--------+-------------+----------------+------------------+
Gesamt: 1 Benutzer
```

Hat ein Konto mehrere Rollen, stehen sie alphabetisch sortiert und durch Kommas getrennt in der
Spalte, etwa `admin, member`.

## Benutzer verifizieren (`user:verify`)

Verifiziert die E-Mail-Adresse eines Benutzers manuell, ohne dass dieser den
Bestätigungslink anklicken muss:

```bash
php artisan user:verify
```

```
Benutzer verifizieren
---------------------
 E-Mail: max@example.com

Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich verifiziert.
```

## Benutzer freischalten (`user:approve`)

Schaltet ein über die Oberfläche registriertes Konto frei. Bis dahin weist die Anmeldung es ab.
Konten aus `user:create` sind bereits freigeschaltet.

Hat ein registriertes Konto seine Adresse bestätigt, bekommen alle, die Konten freischalten dürfen,
eine Mail mit einem Link auf die wartenden Konten im Admin-Bereich. Name und Adresse des Kontos
stehen bewusst nicht darin, weil Mails über fremde Server laufen.

Die Bestätigung der E-Mail-Adresse ist davon unabhängig: Ein freigeschaltetes Konto mit
unbestätigter Adresse muss sie nach der Anmeldung noch bestätigen (siehe
[`user:verify`](#benutzer-verifizieren-userverify)).

```bash
php artisan user:approve
```

```
Benutzer freischalten
---------------------
 E-Mail: max@example.com

Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich freigeschaltet.
```

Der Benutzer bekommt eine E-Mail, dass er sich jetzt anmelden kann. Sie geht wie alle Mails
über die Queue raus und kommt deshalb nur an, wenn der Worker läuft.

Die Mail ist in der Sprache aus `APP_LOCALE` verfasst, ebenso die an die Freischaltenden. Das gilt
auch, wenn sich der Benutzer in einer anderen Sprache registriert hat oder der Admin, der im
Admin-Bereich freischaltet, eine andere gewählt hat. Das Konto speichert keine Sprache.

Ist der Benutzer bereits freigeschaltet, gibt das Kommando eine Warnung aus und endet
erfolgreich ohne eine erneute Änderung vorzunehmen.

## Passwort zurücksetzen (`user:reset-password`)

Setzt das Passwort eines Benutzers direkt über die Kommandozeile zurück. Für das neue
Passwort gelten dieselben Regeln wie beim Festlegen oder Ändern des Passworts in der
Anwendung, zur Bestätigung wird es zweimal abgefragt:

```bash
php artisan user:reset-password
```

```
Passwort zurücksetzen
---------------------
 E-Mail: max@example.com
 Neues Passwort:
 Neues Passwort bestätigen:

Das Passwort für Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich zurückgesetzt.
```

Hat der Benutzer die Anmeldung per Passwort abgeschaltet (Profil → „Passwort-Anmeldung"), fragt
das Kommando zusätzlich, ob sie wieder eingeschaltet werden soll. Enter belässt die Sperre; das
neue Passwort gilt dann erst nach dem Wiedereinschalten:

```
Passwort zurücksetzen
---------------------
 E-Mail: max@example.com
 Neues Passwort:
 Neues Passwort bestätigen:
 Für dieses Konto ist die Anmeldung per Passwort abgeschaltet. Soll sie wieder eingeschaltet werden? (yes/no) [no]: yes

Das Passwort für Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich zurückgesetzt.
Hinweis: Die Anmeldung per Passwort war für dieses Konto abgeschaltet und gilt jetzt wieder.
```

**Identität vorher prüfen.** Für ein Konto mit abgeschalteter Passwort-Anmeldung ist dieses
Kommando der einzige Weg zurück, wenn der letzte Passkey verloren ging — „Passwort vergessen?"
verschickt für solche Konten keinen Link. Die Abschaltung schließt den E-Mail-Kanal bewusst; eine
Anfrage allein über die hinterlegte E-Mail-Adresse genügt deshalb nicht als Nachweis. Vor dem
Zurücksetzen ist die Person persönlich oder auf gleichwertigem Weg zu identifizieren.

## 2FA aktivieren (`user:enable-2fa`)

Aktiviert die Zwei-Faktor-Authentifizierung (TOTP) für einen Benutzer. Der Befehl zeigt
einen QR-Code sowie das TOTP-Secret an, damit die Authenticator-App eingerichtet werden
kann. Anschließend muss zur Bestätigung ein gültiger Code eingegeben werden. Bei Erfolg
werden die Wiederherstellungscodes angezeigt – diese sollten sicher aufbewahrt werden:

```bash
php artisan user:enable-2fa
```

```
Zwei-Faktor-Authentifizierung aktivieren
-----------------------------------------
 E-Mail: max@example.com

QR-Code (zum Einrichten in einer Authenticator-App):
█████████████████████████████
█ ▄▄▄▄▄ █▀█ █▄█▀▀▄ █ ▄▄▄▄▄ █
█ █   █ █▀▀▀█▀▄▄   █ █   █ █
  ... (QR-Code) ...

TOTP-Secret:
JBSWY3DPEHPK3PXP

 Bitte den 6-stelligen Code aus der Authenticator-App eingeben: 123456

Zwei-Faktor-Authentifizierung für Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich aktiviert.

Wiederherstellungscodes:
  xxxx-xxxx
  xxxx-xxxx
  ...
```

Ist die 2FA für den Benutzer bereits aktiv, gibt das Kommando eine Warnung aus und
endet ohne Änderung. Wird ein ungültiger Code eingegeben, wird der 2FA-Setup
rückgängig gemacht und das Kommando endet mit einem Fehler.

## 2FA deaktivieren (`user:disable-2fa`)

Deaktiviert die Zwei-Faktor-Authentifizierung für einen Benutzer nach Bestätigung:

```bash
php artisan user:disable-2fa
```

```
Zwei-Faktor-Authentifizierung deaktivieren
-------------------------------------------
 E-Mail: max@example.com

Benutzer gefunden: Max Mustermann (max@example.com)
 Soll die Zwei-Faktor-Authentifizierung wirklich deaktiviert werden? (yes/no) [no]: yes

Zwei-Faktor-Authentifizierung für Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich deaktiviert.
```

Hat der Benutzer die 2FA nicht aktiviert, gibt das Kommando eine Warnung aus und endet
erfolgreich ohne Änderung.

## Benutzer löschen (`user:delete`)

Löscht einen Benutzer nach Bestätigung. Das Konto bleibt gespeichert, damit seine Einträge im
Aktivitätslog erhalten bleiben und es sich mit [`user:restore`](#benutzer-wiederherstellen-userrestore)
zurückholen lässt. Anmelden kann sich niemand mehr damit: Das Löschen entfernt Passkeys, Passwort
und offene Links zum Zurücksetzen oder zum E-Mail-Wechsel und beendet die Sitzungen. Endgültig
löscht erst [`user:force-delete`](#benutzer-endgültig-löschen-userforce-delete).

```bash
php artisan user:delete
```

```
Benutzer löschen
----------------
 E-Mail: max@example.com

Benutzer gefunden: Max Mustermann (max@example.com)
 Soll dieser Benutzer wirklich gelöscht werden? (yes/no) [no]: yes

Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich gelöscht.
```

## Benutzer wiederherstellen (`user:restore`)

Holt ein gelöschtes Konto zurück. Das geht nur auf der Kommandozeile, auch für Konten, die im
Admin-Bereich gelöscht wurden:

```bash
php artisan user:restore
```

```
Soft-deleted Benutzer wiederherstellen
--------------------------------------
 E-Mail: max@example.com

Soft-deleted Benutzer gefunden: Max Mustermann (max@example.com), gelöscht am 19.03.2026 10:00
Hinweis: Passkeys wurden beim Löschen entfernt und Sessions beendet; beides wird nicht wiederhergestellt. Der Benutzer muss sich neu anmelden und ggf. seine Passkeys neu registrieren.
Hinweis: Das Passwort wurde beim Löschen verworfen, ein abgeschalteter Passwort-Login wieder geöffnet. Die Anmeldung führt über den Link zum Zurücksetzen oder user:reset-password.
Achtung: Rollen und Direkt-Berechtigungen (z. B. activity-log.view) wurden beim Löschen nicht entfernt und gelten nach der Wiederherstellung sofort wieder.
 Soll dieser Benutzer wirklich wiederhergestellt werden? (yes/no) [no]: yes

Benutzer "Max Mustermann" (max@example.com) wurde erfolgreich wiederhergestellt.
```

Ist das Konto nicht gelöscht oder gibt es die Adresse nicht, endet das Kommando mit einem Fehler.

## Benutzer endgültig löschen (`user:force-delete`)

Löscht ein gelöschtes Konto endgültig, etwa wenn die Person verlangt, dass ihre Daten gelöscht
werden (Art. 17 DSGVO). Ein aktives Konto muss vorher mit
[`user:delete`](#benutzer-löschen-userdelete) gelöscht werden, sonst endet das Kommando mit einem
Fehler. So bleibt bis zuletzt der Weg zurück über `user:restore`.

```bash
php artisan user:force-delete
```

```
Soft-deleted Benutzer endgültig löschen
---------------------------------------
 E-Mail: max@example.com

Soft-deleted Benutzer gefunden: Max Mustermann (max@example.com), gelöscht am 19.03.2026 10:00
Achtung: Diese Aktion ist DSGVO-konform und unwiderruflich. Der Benutzer und alle personenbezogenen Activity-Log-Einträge werden gelöscht.
 Soll dieser Benutzer wirklich endgültig gelöscht werden? (yes/no) [no]: yes

Benutzer "max@example.com" wurde endgültig gelöscht.
```

Einträge im Aktivitätslog über das Konto gehen mit ihm. Einträge über Aktionen, die es selbst
ausgelöst hat, bleiben erhalten, nennen die Person aber nicht mehr. Zurück bleibt ein Eintrag ohne
Personenbezug, dass ein Konto endgültig gelöscht wurde.

## Auskunft erstellen (`user:export-personal-data`)

Erstellt dieselbe Auskunft, die jede Person im Profil unter „Meine Daten“ herunterladen kann: eine
ZIP-Datei mit einer lesbaren Übersicht, allen Daten als JSON und dem Profilfoto. Gedacht ist der
Befehl für Konten, die sich nicht mehr anmelden können, etwa nach
[`user:delete`](#benutzer-löschen-userdelete). Er findet deshalb auch gelöschte Konten.

```bash
php artisan user:export-personal-data
```

```
Auskunft über gespeicherte Daten erstellen
------------------------------------------
 E-Mail: max@example.com

Die Auskunft für "Max Mustermann" (max@example.com) liegt in "personal-data-42-2026-12-13.zip".
Hinweis: Die Datei enthält alle gespeicherten Daten der Person und ist nach der Übergabe zu löschen.
```

Die Datei landet im aktuellen Verzeichnis, mit `--output=<Pfad>` an einer anderen Stelle. Eine
vorhandene Datei überschreibt der Befehl nicht. Lesen kann die Datei nur der Benutzer, unter dem der
Befehl läuft. Die Auskunft ist in der Sprache aus `APP_LOCALE`, mit `--locale=de` oder `--locale=en`
in einer anderen.

Der Befehl hinterlässt einen Eintrag im Aktivitätslog. Anders als beim Download im Profil bekommt die
Person keine Mail.

**Identität vorher prüfen.** Die Datei enthält alle Daten, die über die Person gespeichert sind. Vor
dem Erstellen ist die Person persönlich oder auf gleichwertigem Weg zu identifizieren, wie bei
[`user:reset-password`](#passwort-zurücksetzen-userreset-password). Die Datei ist auf sicherem Weg zu
übergeben und danach zu löschen.

---

# Rollenverwaltung

Welche Rollen es gibt, steht im Code. Der `RoleSeeder` legt sie an und läuft bei `composer setup`
und `composer deploy` automatisch. Über die Kommandozeile werden Rollen deshalb nur zugewiesen und
entzogen, nicht angelegt oder gelöscht. Ein Konto kann mehrere Rollen haben, mindestens aber eine.
Die Gründe stehen in [ADR-0007](ADR/0007-autorisierung.md).

## Rolle zuweisen (`role:assign`)

Weist einem Benutzer eine weitere Rolle zu. Seine bisherigen Rollen bleiben erhalten:

```bash
php artisan role:assign
```

Der Befehl fragt nach der E-Mail-Adresse des Benutzers und bietet die verfügbaren Rollen zur Auswahl an:

```
Rolle zuweisen
--------------
 E-Mail: max@example.com
 Rolle:
  [0] admin
  [1] member
 > 0

Benutzer "Max Mustermann" (max@example.com) wurde die Rolle "admin" erfolgreich zugewiesen.
```

Hat der Benutzer die Rolle bereits, gibt das Kommando eine Warnung aus und endet erfolgreich ohne
Änderung.

## Rolle entziehen (`role:revoke`)

Entzieht einem Benutzer eine Rolle. Zur Auswahl stehen nur die Rollen, die er hat:

```bash
php artisan role:revoke
```

```
Rolle entziehen
---------------
 E-Mail: max@example.com
 Rolle:
  [0] admin
  [1] member
 > 1

Benutzer "Max Mustermann" (max@example.com) wurde die Rolle "member" erfolgreich entzogen.
```

Die letzte Rolle bleibt: Hat der Benutzer nur eine, bricht das Kommando mit einem Fehler ab. Wer
sie ersetzen will, weist zuerst mit [`role:assign`](#rolle-zuweisen-roleassign) die neue zu und
entzieht danach die alte.

## Rollen auflisten (`role:list`)

Gibt eine tabellarische Übersicht aller vorhandenen Rollen aus:

```bash
php artisan role:list
```

```
+--------+----------+------------------+
| Name   | Benutzer | Erstellt am      |
+--------+----------+------------------+
| admin  | 1        | 19.03.2026 10:00 |
| member | 0        | 19.03.2026 10:00 |
+--------+----------+------------------+
Gesamt: 2 Rollen
```

---

# Activity-Log-Berechtigung

Das Recht, den Mitglieder-Audit-Trail (`/admin/activity-log`) einzusehen, ist
bewusst **keiner Rolle** zugeordnet – auch nicht `admin`. Weil das Log
personenbezogene Daten aller Mitglieder bündelt, wird die Permission
`activity-log.view` nach dem Need-to-know-Prinzip (Art. 32 DSGVO) **pro Person**
vergeben und entzogen. Jede Vergabe und jeder Entzug wird im Activity-Log
auditiert.

Die Permission selbst wird vom `RoleSeeder` angelegt, der bei `composer setup`
und `composer deploy` automatisch läuft. Fehlt sie auf einer manuell migrierten
Datenbank, schlagen die folgenden Kommandos mit `PermissionDoesNotExist` fehl –
in dem Fall einmalig den Seeder nachziehen:

```bash
php artisan db:seed --class=RoleSeeder
```

## Activity-Log-Zugriff gewähren (`activity-log:grant`)

Gewährt einem Benutzer das Recht, das Activity-Log einzusehen:

```bash
php artisan activity-log:grant
```

Der Befehl fragt nach der E-Mail-Adresse des Benutzers:

```
Activity-Log-Zugriff gewähren
-----------------------------
 E-Mail: max@example.com

Benutzer "Max Mustermann" (max@example.com) darf das Activity-Log jetzt einsehen.
```

Darf der Benutzer das Activity-Log bereits einsehen, gibt das Kommando eine
Warnung aus und endet erfolgreich ohne Änderung.

## Activity-Log-Zugriff entziehen (`activity-log:revoke`)

Entzieht einem Benutzer das Recht wieder – das Gegenstück zu `activity-log:grant`:

```bash
php artisan activity-log:revoke
```

```
Activity-Log-Zugriff entziehen
------------------------------
 E-Mail: max@example.com

Der Activity-Log-Zugriff für Benutzer "Max Mustermann" (max@example.com) wurde entzogen.
```

Hat der Benutzer keinen Activity-Log-Zugriff, gibt das Kommando eine Warnung aus
und endet erfolgreich ohne Änderung.
