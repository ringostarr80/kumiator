# ADR-0010: Auskunft und Datenübertragbarkeit

**Datum:** 2026-12-12

**Status:** Akzeptiert

## Kontext

Wer ein Konto hat, kann es löschen ([Art. 17 DSGVO][art-17]). Eine Auskunft über die gespeicherten Daten ([Art. 15 DSGVO][art-15]) und eine Kopie in maschinenlesbarer Form ([Art. 20 DSGVO][art-20]) gibt die Anwendung bisher nicht her. Der Verein müsste sie von Hand aus der Datenbank zusammensuchen, innerhalb eines Monats ([Art. 12 Abs. 3 DSGVO][art-12]). Die Daten einer Person liegen schon heute an mehreren Stellen: Konto, Rollen, Sitzungen, Passkeys, Aktivitätslog, Postfach und Profilfoto. Jedes Fachmodul fügt weitere hinzu. Wie ein Modul seinen Teil zur Auskunft beisteuert und wie auffällt, wenn es das vergisst, muss deshalb vor dem ersten Fachmodul feststehen.

## Betrachtete Alternativen

| Frage | Alternativen |
|---|---|
| Wer erstellt die Auskunft? | die **Person selbst** im Profil, dazu ein **Konsolenbefehl** für den Betreiber · zusätzlich **Admins im Web** für andere · **nur die Konsole** |
| In welchem Format? | ein **ZIP** mit lesbarer HTML-Datei, JSON-Datei und Profilfoto · **nur JSON** · eine **Seite in der App** und dazu JSON |
| Wann entsteht die Datei? | **beim Abruf**, ohne Kopie auf dem Server · im Hintergrund über die **Queue**, mit Link per Mail |
| Wie steuern Fachmodule bei? | **je Bereich eine Quelle** mit gemeinsamem Interface und einem **Guard-Test** · eine **zentrale Klasse**, die alle Tabellen kennt · Quellen **ohne Guard-Test** |
| Für wen gibt es die Auskunft? | vorerst nur für **Konten** · schon jetzt eine **Abstraktion** für jede betroffene Person |
| Was steht drin? | **alles**, Sicherheitsgeheimnisse nur als „vorhanden“ · alles **einschließlich der Geheimnisse** |
| Wie erscheinen andere Personen im Aktivitätslog? | **je nach Rolle** der Person im Eintrag, ohne Daten anderer · nur die **eigenen Handlungen** · alles **ungeschwärzt** |
| Wie wird der Export abgesichert? | **Eintrag im Aktivitätslog, Sicherheitsmail und Drosselung** · nur der **Eintrag** |

## Entscheidung

Ich habe mich entschieden, dass **jede Person ihre Auskunft selbst im Profil** herunterlädt. Für Konten, mit denen sich niemand mehr anmelden kann, erstellt der Betreiber sie per **Konsolenbefehl**. Die Auskunft kommt als **ZIP mit HTML, JSON und Profilfoto** und entsteht **beim Abruf**, auf dem Server bleibt keine Kopie. Fachmodule steuern **je Bereich eine Quelle** bei, ein **Guard-Test** meldet vergessene Models. Auskunft gibt es **vorerst nur für Konten**. Die Auskunft enthält **alles**, Sicherheitsgeheimnisse nur als „vorhanden“. Einträge im Aktivitätslog erscheinen **je nach Rolle der Person** und ohne Daten anderer. Jeder Export hinterlässt **einen Eintrag im Aktivitätslog**, im Web ist er **gedrosselt** und löst eine **Sicherheitsmail** aus.

### Gründe

- **Selbst im Profil:** Der Verantwortliche soll der Person die Ausübung ihrer Rechte erleichtern ([Art. 12 Abs. 2 DSGVO][art-12]), nach Möglichkeit über einen „Fernzugang zu einem sicheren System“ ([ErwG 63][rct-63]). Die Anmeldung mit frischer Bestätigung prüft die Identität, wie [ErwG 64][rct-64] es verlangt. Der Konsolenbefehl deckt Konten ab, die sich nicht mehr anmelden können, etwa nach `user:delete`. Admins im Web sähen Sitzungen mit voller IP-Adresse, Passkeys und den Sicherheitsverlauf anderer. Das brauchen sie für ihre Aufgaben nicht.
- **ZIP mit HTML und JSON:** Die Kopie nach [Art. 15 Abs. 3 DSGVO][art-15] muss eine „originalgetreue und verständliche Reproduktion“ der Daten sein (EuGH, Urteil vom 4. Mai 2023, [C-487/21][eugh-c-487-21]). Eine JSON-Datei allein ist originalgetreu, aber für die meisten nicht verständlich. Die HTML-Datei erklärt jeden Bereich in der Sprache der Person und lädt nichts von außen nach. Die JSON-Datei liefert die Daten zugleich im „strukturierten, gängigen und maschinenlesbaren Format“ nach [Art. 20 Abs. 1 DSGVO][art-20]. Sie bringt je Bereich Titel, Zweck, Herkunft und Speicherdauer und die Bezeichnung jedes Feldes in der Sprache der Person mit und ist so auch für sich verständlich, wie es die Leitlinien der Artikel-29-Datenschutzgruppe zur Datenübertragbarkeit ([WP 242 rev.01][wp-242]) empfehlen. Eine Seite in der App wäre eine zweite Darstellung derselben Daten, und nach dem Löschen des Kontos hätte die Person nichts mehr in der Hand.
- **Beim Abruf:** Eine gespeicherte Auskunft wäre eine weitere Kopie aller Daten einer Person. Sie dürfte nur für die Auskunft verwendet werden ([§ 34 Abs. 2 S. 3 BDSG][bdsg-34]), bräuchte einen Speicherort, den der Webserver nicht ausliefert, und eine eigene Löschfrist. Bei den heutigen Datenmengen lohnt sich die Queue nicht. Sie lässt sich nachrüsten, ohne die Konvention zu ändern.
- **Je Bereich eine Quelle mit Guard-Test:** Eine zentrale Klasse müsste jedes Fachmodul anfassen, und vergäße es das, fiele nichts auf. Die Quelle liegt beim Modul, das die Daten speichert, und kennt deren Zweck, Herkunft und Speicherdauer ([Art. 15 Abs. 1 lit. a, d und g DSGVO][art-15]). Ohne Guard-Test fiele ein vergessenes Modul erst auf, wenn jemand Daten in seiner Auskunft vermisst.
- **Vorerst nur für Konten:** Heute speichert die Anwendung nur Daten zu Personen mit Konto. Wie Mitglieder ohne Konto erfasst werden, entscheidet das Mitgliedermodul. Eine Abstraktion für sie hätte heute eine geratene Form.
- **Alles, Geheimnisse nur als „vorhanden“:** Die Kopie umfasst alle Daten, die Gegenstand der Verarbeitung sind ([Art. 15 Abs. 3 DSGVO][art-15]). Passwort-Hash, Remember-Token, 2FA-Geheimnis, Recovery-Codes und die Token-Hashes für E-Mail-Wechsel und Passwort-Reset sagen der Person nichts. Eine verlorene oder abgefangene Datei wäre mit ihnen aber ein Schlüssel zum Konto. Keine Vorschrift nimmt sie ausdrücklich aus, [Art. 15 Abs. 4 DSGVO][art-15] schützt nur die Rechte anderer. Die Auskunft nennt deshalb, dass es sie gibt, und seit wann, wenn ein Zeitpunkt gespeichert ist. Das ist eine Abwägung, keine gesicherte Rechtslage.
- **Aktivitätslog je nach Rolle:** Wann und wozu auf ihre Daten zugegriffen wurde, darf die Person erfahren. Die Identität von Beschäftigten, die dabei nach Weisung gehandelt haben, in der Regel nicht (EuGH, Urteil vom 22. Juni 2023, [C-579/21][eugh-c-579-21]). Hat ein Admin an ihrem Konto gehandelt, steht deshalb „ein Admin“ statt seines Namens im Eintrag. Dass das Urteil auf ehrenamtliche Admins übertragbar ist, ist eine Einschätzung. Hat die Person selbst an einem anderen Konto gehandelt, fehlen dessen Name, ID und Änderungen ([Art. 15 Abs. 4 DSGVO][art-15]). Einträge der Forensik, also Registrierungsversuche und fehlgeschlagene Anmeldungen mit ihrer Adresse, erscheinen mit Ereignis und Zeitpunkt. IP-Adresse und Browser fehlen, denn sie gehören zu dem, der es versucht hat, und das war womöglich jemand anderes. Nur die eigenen Handlungen auszugeben, ließe ausgerechnet weg, was ein Admin am Konto geändert hat.
- **Eintrag, Drosselung und Mail:** Der Eintrag im Aktivitätslog weist nach, dass und wann Auskunft erteilt wurde ([Art. 5 Abs. 2 DSGVO][art-5]), und enthält nichts aus der Auskunft. Wer Sitzung und Passwort erbeutet hat, könnte sonst alle Daten unbemerkt mitnehmen. Die Sicherheitsmail lässt das auffallen, und die Drosselung begrenzt, wie oft es geht. Über die Konsole geht keine Mail, denn dort exportiert der Betreiber auf Anfrage der Person, nachdem er sie identifiziert hat.

### Frische Bestätigung

Der Download im Profil verlangt eine Bestätigung, die höchstens `PasswordConfirmationTimeout::FRESH` zurückliegt, wie das Einrichten von 2FA und Passkeys. Konten ohne Passwort-Login bestätigen per Passkey. Mit der allgemeinen Frist aus `auth.password_timeout`, ohne eigene Einstellung drei Stunden, nähme eine gekaperte Sitzung alle Daten mit, solange eine ältere Bestätigung gilt.

### Angaben neben den Daten

[Art. 15 Abs. 1 und 2 DSGVO][art-15] verlangen neben den Daten weitere Angaben. Zweck, Kategorie, Speicherdauer und Herkunft liefert jeder Bereich selbst. Empfänger und Übermittlungen in Drittländer hängen vom Betrieb ab, etwa von Hoster und Mail-Anbieter. Die Auskunft verweist dafür auf die Datenschutzinformation des Vereins. Die Rechte auf Berichtigung, Löschung, Einschränkung und Widerspruch, das Beschwerderecht und der Hinweis, dass es keine automatisierte Entscheidung gibt, sind feste Texte. Eine Übermittlung direkt an einen anderen Verantwortlichen ([Art. 20 Abs. 2 DSGVO][art-20]) gibt es nicht. Sie ist nur geschuldet, „soweit dies technisch machbar ist“, und für Vereinssoftware gibt es kein gängiges Format dafür.

## Konvention für Fachmodule

- **Ein Fachmodul, das Daten zu einer Person speichert,** braucht:
  - einen Case in `App\Enums\PersonalDataSection` mit Titel, Zweck, Herkunft und Speicherdauer in de und en. Die Reihenfolge der Cases ist die Reihenfolge in der Auskunft. Ein Test prüft für jeden Case alle Texte.
  - eine Quelle, die `App\Services\PersonalData\Contracts\PersonalDataSourceContract` implementiert und per Tag im Container registriert ist. Sie nennt ihren Bereich und die Models, deren Daten sie abdeckt, und liefert die Daten eines Kontos als Zeilen aus Feldschlüssel und skalarem Wert.
  - für jeden Feldschlüssel eine Übersetzung in de und en. Die JSON-Datei nutzt die Schlüssel und liefert die Übersetzungen mit, die HTML-Datei zeigt die Übersetzungen. Ein Test prüft die Übersetzungen für ein Konto, bei dem jedes Feld befüllt ist.
- **Die Quelle baut ihre Zeilen selbst auf** und verlässt sich nicht auf `toArray()`. So wird jedes neue Feld bewusst als Datum oder als Geheimnis eingeordnet.
- **Daten anderer Personen** gibt eine Quelle nicht aus. Was ein anderes Konto betrifft, erscheint ohne dessen Name, ID und Änderungen.
- **Sicherheitsgeheimnisse** erscheinen nur als „vorhanden“, mit Zeitpunkt, wenn einer gespeichert ist.
- **Vorläufig gelöschte Datensätze** gehören dazu, denn sie sind noch gespeichert.
- **Die Speicherdauer** kommt aus der Konfiguration, die auch das Löschen steuert, nicht als fester Text. Sonst stimmt die Auskunft nach einer geänderten Frist nicht mehr.
- **Der Guard-Test** schlägt fehl, wenn ein Model unter `App\Models` weder von einer Quelle abgedeckt ist noch in der Liste „ohne Personenbezug“ steht. Wer ein Model in diese Liste einträgt, begründet es dort. Tabellen ohne eigenes Model sieht der Test nicht. Heute sind das die Sitzungen und die Zuordnung von Rollen und einzeln vergebenen Rechten, die Quellen für Sitzungen und Konto decken sie ausdrücklich ab. Ein Fachmodul legt für seine Tabellen Models an.

## Konsequenzen

- Bis die Anwendung eine Datenschutzinformation mitbringt, muss der Verein sie selbst bereitstellen, sonst läuft der Verweis auf Empfänger und Drittländer ins Leere.
- Sitzungen mit IP-Adresse und Browser stehen nur mit `SESSION_DRIVER=database` in der Auskunft. Bei anderen Treibern kann die Anwendung die Sitzungen einer Person nicht auflisten.
- Fehlgeschlagene Anmeldungen findet die Auskunft nur über die aktuelle Adresse und die heutigen Passkeys. Das Aktivitätslog speichert dafür nur einen Hash der Adresse oder der Kennung des Passkeys, Versuche mit einer früheren Adresse oder einem entfernten Passkey lassen sich der Person nicht mehr zuordnen. Dasselbe gilt, wenn der Betreiber Passkeys über die Konsole entfernt, etwa bei `user:delete`: Der Eintrag verweist nur auf den Passkey, und den gibt es danach nicht mehr.
- Die Nutzdaten einer Sitzung fehlen, sie enthalten unter anderem das CSRF-Token. Drosselungszähler im Cache und Jobs in der Queue fehlen ebenfalls, sie verfallen von selbst. Fehlgeschlagene Jobs bleiben dagegen liegen, bis sie aufgeräumt werden, und fehlen trotzdem.
- Anwendungslogs und Backups erfasst die Auskunft nicht. Was dort steht, hängt vom Betrieb ab.
- Der Text einer Benachrichtigung entsteht beim Export, in der Sprache des Exports (ADR-0009).
- Ein neues Feld in einem bestehenden Model erscheint nicht von selbst in der Auskunft. Der Guard-Test prüft Models, nicht Felder.
- Speichert das Mitgliedermodul Personen ohne Konto, erweitert es diese Konvention um sie.

[art-5]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:02016R0679-20160504#art_5
[art-12]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:02016R0679-20160504#art_12
[art-15]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:02016R0679-20160504#art_15
[art-17]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:02016R0679-20160504#art_17
[art-20]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:02016R0679-20160504#art_20
[rct-63]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679#rct_63
[rct-64]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:32016R0679#rct_64
[bdsg-34]: https://www.gesetze-im-internet.de/bdsg_2018/__34.html
[eugh-c-487-21]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:62021CJ0487
[eugh-c-579-21]: https://eur-lex.europa.eu/legal-content/DE/TXT/HTML/?uri=CELEX:62021CJ0579
[wp-242]: https://ec.europa.eu/newsroom/article29/items/611233
