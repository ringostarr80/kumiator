# ADR-0009: Benachrichtigungen

**Datum:** 2026-12-09

**Status:** Akzeptiert

## Kontext

Benachrichtigungen verschickt die Anwendung bisher nur per Mail. Bis auf den Hinweis an die Admins, dass eine Registrierung auf Freigabe wartet, sind es Sicherheits- und Kontomails. Fachmodule werden Hinweise verschicken, die in der Anwendung zu erledigen sind. Per Mail gehen sie zwischen anderen Mails unter, und in der Anwendung ist nicht zu sehen, was noch offen ist. Die Anwendung bekommt deshalb ein Postfach. Wie ein Hinweis dorthin kommt, was dabei gespeichert wird und wie lange, muss vor dem ersten Fachmodul feststehen.

## Betrachtete Alternativen

| Frage | Alternativen |
|---|---|
| Welche Benachrichtigung kommt zuerst ins Postfach? | der **Freigabe-Hinweis** an die Admins, zusätzlich zur Mail · **keine**, nur das Fundament · das Postfach **bis zum ersten Fachmodul** zurückstellen |
| Wie sieht man sie? | eine **Glocke mit Klappliste** in der Navigation, aktualisiert beim Seitenaufruf · zusätzlich eine **eigene Seite** · Aktualisierung ohne Neuladen über **Polling** oder **Broadcasting** |
| Was wird gespeichert? | nur **Parameter**, der Text entsteht beim Anzeigen · **fertiger Text** und URL |
| Was steht in der Spalte `type`? | ein **Backed-Enum** · der **Klassenname** (Laravels Vorgabe) |
| Wie lange bleiben sie? | **90 Tage**, gelesen oder nicht · **getrennte Fristen** für gelesene und ungelesene · **unbegrenzt** |
| Wer wählt die Kanäle? | die **Benachrichtigung** selbst · **jede Person** je Art der Benachrichtigung |

## Entscheidung

Ich habe mich entschieden, zuerst den **Freigabe-Hinweis** ins Postfach zu schicken. Angezeigt wird er unter einer **Glocke mit Klappliste**. Gespeichert werden nur **Parameter**, der Typ als **Backed-Enum**. Nach **90 Tagen** wird gelöscht, und jede **Benachrichtigung wählt ihre Kanäle** selbst.

### Gründe

- **Freigabe-Hinweis:** Ein Postfach ohne Absender wäre Code auf Vorrat, den kein Ablauf prüft. Stellte ich es bis zum ersten Fachmodul zurück, entstünden die Regeln mitten in dessen Umsetzung. Der Freigabe-Hinweis ist eine Aufgabe in der Anwendung und kommt ohne Name und Adresse des Registranten aus. Die Mail bleibt, weil sich Admins nicht täglich anmelden.
- **Glocke:** Für die wenigen Hinweise, die es zum Start gibt, bliebe eine eigene Seite fast leer. Polling fragt den Server von jeder offenen Seite aus regelmäßig ab, Broadcasting braucht einen eigenen WebSocket-Server. Beides lohnt sich nicht für Hinweise, die nicht auf die Sekunde eilen.
- **Parameter statt Text:** Jeder liest den Text in seiner eigenen Sprache, egal in welcher Sprache verschickt wurde. Ein fertiger Text hielte außerdem Sprache und `APP_URL` vom Zeitpunkt des Versands fest. Das Aktivitätslog leitet seine Beschreibung aus demselben Grund erst beim Lesen ab.
- **Backed-Enum:** Mit dem Klassennamen in der Datenbank machte jede umbenannte oder verschobene Klasse die gespeicherten Zeilen unlesbar, wie ohne Morph-Map. Der Enum-Cast lässt außerdem jede Zeile mit unbekanntem Typ beim Speichern scheitern.
- **90 Tage:** Speicherbegrenzung nach Art. 5 Abs. 1 lit. e DSGVO. Ein Hinweis verweist nur auf Daten, die im Fachmodul stehen. Nach drei Monaten ist er erledigt oder überholt. Getrennte Fristen hielten ausgerechnet die Hinweise länger, die niemand gelesen hat.
- **Kanäle in der Benachrichtigung:** Solange es einen Absender gibt, gibt es nichts zu wählen. Einstellungen je Person bräuchten eine Oberfläche und eine Regel, welche Hinweise sich nicht abbestellen lassen. Sie kommen mit dem ersten Fachmodul, dessen Hinweise man abbestellen kann.

### Sicherheits- und Kontomails nur per Mail

Mails zu Passwort, E-Mail-Adresse, Passkeys und Registrierung gehen nicht ins Postfach. Eine Warnung soll die Person erreichen, der das Konto gehört, auch wenn sie sich nicht mehr anmelden kann. Wer ein Konto übernommen hat, sähe sie im Postfach und könnte sie als gelesen markieren.

## Konvention für Fachmodule

- **Ein neuer Hinweis** braucht:
  - einen Case in `App\Enums\NotificationType` mit Text in de und en unter `app.notification_<type>` und der Route, auf die er führt. Ein Test prüft für jeden Case beide Texte und die Route.
  - eine Benachrichtigung, die `App\Notifications\Contracts\InboxNotification` implementiert. `via()` nennt den Kanal als `DatabaseChannel::class`, nicht als `'database'`.
- **Die Architekturregel** lässt in `App` nur Klassen mit diesem Interface von `DatabaseChannel` abhängen. Den String `'database'` sieht sie nicht. Wer ihn nutzt, speichert den Klassennamen als Typ, und das Speichern scheitert am Enum-Cast, sobald ein Test die Benachrichtigung verschickt.
- **In `data`** steht nur, was Text und Route brauchen, und kein Name und keine Adresse einer anderen Person. Der Text nennt sie nicht, das Ziel zeigt sie. Sonst müsste das Löschen dieser Person auch die Benachrichtigungen aller anderen erfassen. Alle Werte sind skalar, weil sie in den Text und in die Route eingesetzt werden.
- **Ein Typ entfällt** erst, wenn eine Migration seine Zeilen gelöscht hat. Sonst scheitert das Lesen der alten Zeilen am Enum-Cast.
- **Die Kanäle** legt jede Benachrichtigung in `via()` fest. Sicherheits- und Kontomails gehen nur per Mail.
- **Geht ein Hinweis auch per Mail,** nimmt `toMail()` das Ziel von `NotificationType::url()`. So führen Mail und Postfach auf dasselbe Ziel.

## Konsequenzen

- Benachrichtigungen werden nach 90 Tagen gelöscht, die Frist ist über `NOTIFICATIONS_PRUNE_AFTER_DAYS` änderbar. Was länger gebraucht wird, muss im Fachmodul stehen.
- Das endgültige Löschen eines Kontos löscht dessen Benachrichtigungen. Ein Fremdschlüssel erledigt das nicht, weil Laravel den Empfänger polymorph speichert. Der Soft-Delete lässt sie stehen, damit eine Wiederherstellung nichts verliert.
- Die Auskunft nach Art. 15 DSGVO muss die Benachrichtigungen einer Person mit ausgeben.
- Ein neuer Hinweis erscheint erst beim nächsten Seitenaufruf.
- Ändert sich eine Übersetzung, ändert sich auch der Text bereits gespeicherter Benachrichtigungen.
- Hat ein Admin eine Registrierung freigegeben, bleibt der Hinweis bei den anderen stehen, ihr Link zeigt dann eine leere Liste. Ihn für alle zu erledigen, bräuchte einen Verweis auf den Registranten in `data`.
- Verliert jemand das Recht, das das Ziel eines Hinweises verlangt, bleibt der Hinweis stehen. Sein Link führt dann wie der Link in der Mail auf eine 403-Seite, und das Aktivitätslog verzeichnet einen abgelehnten Zugriff (`authorization_denied`). Ihn auszublenden, bräuchte zu jedem Typ das Recht, das sein Ziel verlangt.
- Ob und wann jemand eine Benachrichtigung gelesen hat, steht nicht im Aktivitätslog.
