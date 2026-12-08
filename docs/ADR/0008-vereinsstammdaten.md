# ADR-0008: Vereinsstammdaten

**Datum:** 2026-12-05

**Status:** Akzeptiert

## Kontext

Den Verein gibt es in der Anwendung bisher nur als ihren Namen: `APP_NAME` in der `.env` und „Kumiator“ in den Übersetzungen. Fachmodule brauchen mehr. Beitragsbescheide und PDFs brauchen eine Kopfzeile mit Anschrift, SEPA-Lastschriften die Gläubiger-ID, Mails eine Signatur. Ändern kann den Namen heute nur, wer Zugang zum Server hat. Wo die Stammdaten liegen, bestimmt, wie jedes Fachmodul sie liest. Das muss deshalb vor dem ersten Fachmodul feststehen.

## Betrachtete Alternativen

| Frage | Alternativen |
|---|---|
| Wo liegen die Stammdaten? | **Config-Datei** aus der `.env` · **eigenes Model** mit genau einem Datensatz · **spatie/laravel-settings** (Tabelle mit Gruppe, Name und JSON-Payload, dazu Settings-Klassen mit Typen) |
| Welche Felder kommen zuerst? | **alle**, die Fachmodule absehbar brauchen · nur, was die Anwendung **schon ausgibt** |
| Wer pflegt sie? | ein Recht für **`admin`** · ein eigenes Amt **„Vorstand“** · ein **Einzelrecht** pro Person |
| Was wird aus `APP_NAME`? | Der Vereinsname **ersetzt die Anzeige** · nur **neue Stellen** nutzen ihn |
| Was gilt vor dem ersten Speichern? | Eine **Migration** legt den Datensatz an · eine **Einrichtung** beim ersten Login eines Admins · ein **Befehl** auf der Kommandozeile |

## Entscheidung

Ich habe mich für ein **eigenes Model mit genau einem Datensatz** entschieden. Zuerst kommen **nur Name und Anschrift**, gepflegt über ein **Recht für `admin`**. Der Vereinsname **ersetzt die Anzeige**, und eine **Migration** legt den Datensatz an.

### Gründe

- **Eigenes Model:** Stammdaten ändern sich im Leben eines Vereins, etwa nach einer Vorstandswahl oder einem Umzug. Mit einer Config-Datei müsste der Verein dafür jedes Mal den Betreiber fragen, und keine Änderung hinterließe eine Spur. Kommen Bankverbindung und Gläubiger-ID dazu, kann eine Änderung Zahlungen umleiten. Dafür braucht es das Aktivitätslog und eine Passwortbestätigung, und beides gibt es für Models schon. spatie/laravel-settings brächte für einen einzelnen Datensatz ein zusätzliches Paket und JSON ohne Anbindung an das Aktivitätslog.
- **Nur Name und Anschrift:** Welche Prüfung ein Feld braucht, zeigt erst das Modul, das es ausgibt. Namen von Personen, etwa der Vertretungsberechtigten, lägen sonst auf Vorrat in der Datenbank.
- **Recht für `admin`:** Ein Amt „Vorstand“ prüfte heute nichts außer diesem einen Formular. Wie die Ämter in ADR-0007 kommt es mit dem Modul, das es braucht.
- **Anzeige ersetzen:** Mitglieder sollen den Namen ihres Vereins sehen, nicht den der Software. `APP_NAME` bleibt trotzdem ein technischer Wert: Ohne eigenes `SESSION_COOKIE` und `CACHE_PREFIX` entstehen aus ihm der Name des Session-Cookies und das Cache-Präfix, eine Umbenennung über `APP_NAME` beendete dann alle Sitzungen. Der Name in Passkey- und Authenticator-Apps bleibt ebenfalls bei `APP_NAME`. Die Apps übernehmen ihn nur beim Einrichten, nach einer Umbenennung stünden alte und neue Einträge sonst unter verschiedenen Namen. Den Absendernamen der Mails setzt der Betreiber weiter über `MAIL_FROM_NAME`.
- **Migration:** Die bestehende Instanz bekommt den Datensatz beim nächsten Deploy ohne Handarbeit, und jede Stelle kann sich darauf verlassen, dass er existiert.

### Annahme: vorerst nur Deutschland

Die Anschrift hat kein Land, und die PLZ muss genau fünf Ziffern haben. Kommt ein Verein außerhalb Deutschlands dazu, ergänzt eine Migration die Spalte für das Land mit der Vorgabe `DE`, und die Prüfung der PLZ richtet sich nach dem Land. Beides geht ohne Bereinigung, weil eine gelockerte Prüfung jede gespeicherte PLZ weiter gelten lässt.

## Konvention für Fachmodule

- **Lesen** geht über `App\Repositories\Contracts\ClubRepositoryContract::current()`. Es liefert ein unveränderliches `App\DataTransferObjects\ClubData`. Das Model `App\Models\Club` nutzt kein Fachmodul direkt.
- **Schreiben** geht nur über das Formular im Admin-Bereich und dessen `ClubUpdaterContract`. Eine Architekturregel hält fest, wer vom Model und vom Namespace `App\Services\Club` abhängen darf.
- **Ein neues Feld** bringt das Modul mit, das es als Erstes ausgibt:
  - eine Migration mit einer Spalte, die `null` erlaubt, weil bestehende Instanzen noch keinen Wert haben,
  - das Feld in `ClubData`,
  - ein Formularfeld mit Prüfung,
  - den Eintrag in `logOnly()` des Models, damit Änderungen im Aktivitätslog stehen.

  Wo ein Wert fehlt, muss das Modul damit umgehen.
- **Felder, über die Geld fließt,** etwa Bankverbindung und Gläubiger-ID, verlangen beim Speichern eine frische Passwortbestätigung.
- **Aufbewahrung:** Änderungen an den Stammdaten löscht das Aktivitätslog nach seiner allgemeinen Frist aus `config/activitylog.php`. Braucht ein Feld einen längeren Nachweis, etwa die Bankverbindung, legt das Modul dafür eine eigene Frist fest und begründet sie. Weil der allgemeine Löschlauf jeden Kanal erfasst, muss eine längere Frist den Kanal dort ausnehmen.
- **Rechte:** Gepflegt wird mit `club.update`. Ob ein Feld ein eigenes Recht braucht, etwa für einen Kassenwart, entscheidet das Modul, das es einführt.

## Konsequenzen

- Seiten und Mails lesen die Stammdaten beim Rendern aus der Datenbank, ohne Cache. Das sind wenige kleine Abfragen, dafür sieht auch ein Queue-Worker immer den aktuellen Stand.
- Die Mail-Vorlagen für Rahmen und Benachrichtigungen liegen als Kopie im Repo. Ändert Laravel sie, kommt das nicht mehr von selbst an, ein Test meldet es aber.
- Gepflegt werden die Stammdaten nur im Web, auf der Kommandozeile gibt es dafür keinen Befehl.
- Nach der Migration heißt der Verein wie die Instanz in `APP_NAME`, bis ein Admin ihn umbenennt.
- Einstellungen, die keine Stammdaten sind, etwa für ein einzelnes Fachmodul, regelt dieses ADR nicht. Ob dafür spatie/laravel-settings in Frage kommt, entscheidet das erste Modul, das welche braucht.
