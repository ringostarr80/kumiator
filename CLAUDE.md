# Kumiator

In diesem Projekt geht es um eine WebApp, die eine Verwaltung für Vereine zur Verfügung stellt.
Jeder Verein hat dabei seine eigene unabhängige Instanz (URL) zur Verfügung.

---

## Harte Regeln

1. **Verifikations-Pipeline nach jeder Code-Änderung, außer bei reinen Kommentaränderungen** – folgende Kommandos nacheinander ausführen und nach jedem auf Fehler prüfen und korrigieren, bevor das nächste startet:
    - `vendor/bin/phpcs`
    - `vendor/bin/phpstan analyse --configuration=phpstan-8.4.neon --memory-limit=512M`
    - `vendor/bin/phpstan analyse --configuration=phpstan-arch.neon --memory-limit=512M`
    - `composer test:mutation:diff` – lässt die Tests mit Coverage laufen (Minimum 90 %) und mutiert danach die gegenüber `origin/main` geänderten Zeilen unter `app/`. Noch nicht versionierte Dateien (`git ls-files --others --exclude-standard -- app`) sieht der Diff nicht; sie zusätzlich per Pfad prüfen: `composer test:mutation:run -- <Pfade>`. Überlebende Mutanten nicht übergehen: Test ergänzen oder begründen, warum die Mutation das Verhalten nicht ändert.
    - `npm run test:frontend` – prüft die TypeScript-Typen und lässt die Frontend-Tests laufen

   Schlägt `dev:analyze:phpat` fehl, darfst du überlegen, ob eine Architekturregel angepasst werden sollte – **vorher nachfragen**, nie eigenmächtig ändern.

2. **Niemals direkt in die Datenbank schreiben.** Wenn du etwas an der DB ausprobieren willst, lege einen temporären Test an und führe ihn via `vendor/bin/phpunit --filter <ClassToTest>` aus.

3. **Tabu-Verzeichnisse:** In `./node_modules/` und `./vendor/` keine Dateien erstellen, ändern oder löschen. Der restliche Quellcode darf vollständig gelesen werden.

4. **Beim Schreiben die Fallen vermeiden, die kein Tool automatisch behebt.** Nach jedem Edit oder Write an einer PHP-Datei lässt ein Hook phpcbf laufen und meldet, was phpcs danach noch findet. Ändert ein Bash-Befehl PHP-Dateien (`sed -i`, Heredoc), läuft der Hook nicht: danach `vendor/bin/phpcbf` und `vendor/bin/phpcs` mit diesen Dateien selbst aufrufen. Am häufigsten bleibt nach phpcbf übrig:
    - Zeilen über 120 Zeichen, Kommentare eingeschlossen.
    - Zahlen ab vier Ziffern ohne `_`-Trenner: `1_000`, `2_048`.
    - Ungenutzte Imports: Der Hook meldet sie nur. Den Import deshalb erst nach der Verwendung einfügen, sonst meldet ihn der Hook zwischen den beiden Edits als ungenutzt.

   PHPStan (Level max) scheitert in diesem Projekt am häufigsten an:
    - `mixed` oder `?string` als Argument, wo ein konkreter Typ erwartet wird (`argument.type`): vorher eingrenzen, etwa mit `Config::string()`, `is_string()`, `?? throw` oder einem frühen `return`; `/** @var */` nur, wo der Typ sicher feststeht. Ein `(string)`-Cast auf `mixed` scheitert selbst.
    - `?->` beim Property-Zugriff links von `??` (`nullsafe.neverNull`): `->` genügt, weil `??` den null-Fall schon abfängt.
    - Arrays ohne Werttyp im Docblock (`missingType.iterableValue`): z. B. `list<string>` oder `array<string, int>` angeben.

5. **Hash-relevantes Feld in `composer.json` geändert?** Dann `composer update --lock` ausführen, damit der Hash in `composer.lock` aktualisiert wird. Welche Felder das sind, legt Composers `Locker::getContentHash()` fest – im Alltag `require`, `require-dev`, `extra`, `repositories`, `minimum-stability`, `config.platform` und `config.policy`. Reine `scripts`-Änderungen lassen den Hash unberührt.

---

## Arbeitsweise: Erst fragen, dann ändern

**Nichts annehmen. Unklarheiten nicht verbergen. Kompromisse offenlegen.**

- Wenn ich eine Frage stelle, beantworte sie – **keine Code-Änderungen ohne meine Bestätigung**.
- Annahmen explizit benennen. Bei Unsicherheit nachfragen.
- Wenn mehrere Interpretationen möglich sind, alle darlegen – nicht stillschweigend eine auswählen.
- Wenn es einen einfacheren Ansatz gibt, sag es. Wo angebracht, Einwände erheben.
- Wenn etwas unklar ist, innehalten. Benennen, was verwirrt. Nachfragen.

---

## Arbeitsweise: Minimal & punktgenau

**Minimaler Code, der das Problem löst. Nichts auf Vorrat. Nur den eigenen Schlamassel aufräumen.**

Beim Schreiben von Code:
- Keine Funktionen, Abstraktionen oder „Flexibilität" über das Geforderte hinaus.
- Keine Fehlerbehandlung für unmögliche Szenarien.
- Wenn du 200 Zeilen schreibst und es auch mit 50 ginge, schreib es neu.
- Selbsttest: „Würde ein erfahrener Entwickler sagen, das ist überkompliziert?" Wenn ja, vereinfachen.

Beim Bearbeiten von bestehendem Code:
- Nur anfassen, was unbedingt nötig ist. Minimal-invasiv arbeiten.
- Benachbarten Code, Kommentare oder Formatierung nicht „verbessern".
- **Nichts nebenbei refaktorieren.** Eigenständige Refactorings nur nach Rückfrage.
- Vorhandenen Stil übernehmen, auch wenn du es anders machen würdest.
- Toten Code, der dir auffällt: **darauf hinweisen, nicht löschen**.

Aufräumen verwaister Elemente:
- Imports/Variablen/Funktionen, die durch **deine** Änderungen ungenutzt wurden, entfernen.
- Bereits vorhandenen toten Code nur entfernen, wenn ich darum bitte.

Selbsttest: Jede geänderte Zeile sollte sich direkt auf meine Anfrage zurückführen lassen.

---

## Arbeitsweise: Test-getrieben & verifiziert

**Erfolgskriterien definieren. Wiederholen, bis verifiziert.**

Aufgaben in überprüfbare Ziele umwandeln:
- „Validierung hinzufügen" → „Tests für ungültige Eingaben schreiben und dann bestehen lassen"
- „Den Fehler beheben" → „Test schreiben, der ihn reproduziert, und dann bestehen lassen"
- „X refaktorieren" → „Sicherstellen, dass die Tests vorher und nachher bestehen"

Bei mehrstufigen Aufgaben einen kurzen Plan angeben:
```
1. [Schritt] → verifizieren: [Prüfung]
2. [Schritt] → verifizieren: [Prüfung]
3. [Schritt] → verifizieren: [Prüfung]
```

Test-Anforderungen für dieses Projekt:
- Neue Features ohne dazugehörige Tests gibt es nicht.
- Coverage-Ziel **für erreichbare Pfade**: ideal 100 %, Minimum 90 %. Keine Pseudo-Tests für unmögliche Szenarien (siehe „Minimal & punktgenau").
- Mocks/Stubs in Tests **so weit wie möglich vermeiden**.

Starke Erfolgskriterien ermöglichen eigenständiges Iterieren. Schwache Kriterien („bring es zum Laufen") erfordern ständige Rückfragen.

---

## Arbeitsweise: Code-Kommentare

**Kommentare erklären das Warum. Was der Code, der Methodenname oder die Signatur schon sagt, gehört nicht in den Kommentar.**

- **Kein Methodennamen-Echo:** Ein Docblock, dessen erster Satz nur den Methodennamen übersetzt, beginnt stattdessen mit dem Warum – oder entfällt.
- **Kein Nacherzählen des Bodys:** Ist der Code mit gutem Namen lesbar, braucht er keinen Kommentar. Eine triviale Methode darf ganz ohne Docblock auskommen.
- **Nur die aktuell verwendete Version beschreiben:** keine Kontraste zu alten/deprecated Lib-Versionen, keine „bisher war es so"-Historie, kein Recherche-/Entstehungsweg.
- **Driftquellen meiden:** Keine `{@see}`-/Methoden-Links und keine „Wer ruft mich auf?"-Verweise – nichts in der Toolchain (PHPStan/PHPCS) prüft sie. Stabile Anker bevorzugen (Enum-Cases, Event-Code-Values, feste Framework-Methoden) oder auf die *eine* Quelle der Wahrheit zeigen (z. B. die Morph-Map), statt Listen zu kopieren.
- **Nichts Driftendes aufzählen:** Werte-/Feldlisten, die eine Quelle der Wahrheit duplizieren, nicht abschreiben – auf die Quelle verweisen.
- **Konsistenz ist Pflicht:** Ein Kommentar, der dem Code widerspricht, ist ein Bug. Fachliche/architektonische Aussagen vor dem Festschreiben verifizieren.
- **Typ-Annotationen sind kein Prosa-Kommentar:** `@param`/`@return`-Generics (z. B. `@param Builder<Activity>`) bleiben erhalten, auch wenn die Prosa gestrichen wird – sie halten die Analyse grün.
- **Architekturregeln (`tests/Architecture/`):** `because()` erscheint als Hinweis unter der Meldung von phpat und hat höchstens zwei Sätze: was die Regel schützt und wohin der Code stattdessen gehört. Keine Allowlist im Text, keine Wiederholung der Meldung, keine Verweise auf andere Regeln oder diese Datei; Verweise auf ADRs sind erlaubt. Sagt die Meldung schon alles, entfällt `because()`. Den Grund für eine einzelne Freigabe nennt ein einzeiliger Kommentar am Selektor, und nur, wenn er nicht offensichtlich ist.

Selbsttest: Lässt sich jeder Kommentarsatz auf ein „Warum" zurückführen? Wer nur beschreibt, was direkt darunter steht, fliegt raus.

---

## Issues, Branches und Commits

Die Regeln stehen in der [CONTRIBUTING.md](CONTRIBUTING.md). Vorgeschlagene Branch-Namen, Commit-Messages und PR-Texte folgen ihnen.

---

## Code-Konventionen

- **Architektur:** SOLID-Prinzipien und CQRS anwenden, wo sinnvoll. Im fachlichen Teil **DDD** (Domain-Driven Design).
- **Eloquent-Models:** `->saveOrFail()`, `->updateOrFail()`, `->deleteOrFail()` statt der Varianten ohne `OrFail` – Ausnahme: wenn bewusst keine Exception geworfen werden soll.
- **`assert()` vermeiden.**
- **DSGVO berücksichtigen** – die App richtet sich an den deutschen Markt.
- **Enums / Backed-Enums** statt Magic-Strings oder Magic-Numbers.
