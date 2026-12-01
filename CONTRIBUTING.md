# Beitragen

Jede Änderung hängt an einem Issue, damit sich später nachvollziehen lässt, warum sie gemacht wurde.
Commit-Messages folgen [Conventional Commits 1.0.0](https://www.conventionalcommits.org/en/v1.0.0/)
statt einem eigenen Format. Die einzelnen Commits bleiben auf `main` erhalten.

## Ablauf

1. **Issue anlegen**, mit Type und Labels.
2. **Branch von `main` anlegen**, benannt nach `<type>/<N>-<kurzname>`, z. B. `feat/137-authorization-model`.
   `<type>` ist einer der Commit-Typen unten, `<N>` die Nummer des Issues. Über „Development → Create a
   branch“ im Issue ist der Branch gleich mit dem Issue verknüpft.
3. **Committen** nach dem Format unten.
4. **Pull Request öffnen.** Der Titel hat dasselbe Format wie die Kopfzeile eines Commits. Die
   Beschreibung erklärt das Warum und endet mit `Closes #N`, damit GitHub das Issue beim Merge schließt.
5. **Mergen** wie unter [Merge](#merge) beschrieben.

## Commit-Messages

```text
<type>[(<bereich>)][!]: <beschreibung>

<body>

Refs: #N
```

| Typ        | Wofür                                                   |
|------------|---------------------------------------------------------|
| `feat`     | neue Funktion                                           |
| `fix`      | Fehlerbehebung                                          |
| `refactor` | Umbau ohne geändertes Verhalten                         |
| `perf`     | Performance                                             |
| `test`     | nur Tests                                               |
| `docs`     | nur Dokumentation                                       |
| `style`    | nur Formatierung                                        |
| `build`    | Build und Abhängigkeiten                                |
| `ci`       | CI-Konfiguration                                        |
| `chore`    | sonstige Wartung                                        |

- **Kopfzeile:** möglichst höchstens 50 Zeichen, ohne Punkt am Ende. Der Bereich in Klammern ist
  optional. Typen bleiben englisch, Beschreibung und Body sind deutsch.
- **Inkompatible Änderung:** `!` vor dem Doppelpunkt oder ein Footer `BREAKING CHANGE: <beschreibung>`.
- **Body:** erklärt das Warum, nicht das Was oder Wie, denn das zeigt der Diff. Er beschreibt, was ohne
  die Änderung falsch ist (im Präsens), warum das Ergebnis besser ist und welche Alternativen verworfen
  wurden.
- **Footer:** `Refs: #N` in jedem Commit.
- **Ein Commit je logischer Änderung.** Jeder Commit besteht für sich alle Prüfungen, weil er einzeln
  auf `main` landet.
- **Signiert:** Das Ruleset für `main` nimmt nur signierte Commits an.

Beispiel:

```text
refactor: Rollennamen als Enum statt als Strings

Rollennamen stehen als Zeichenketten an mehreren Stellen im Code, ein Tippfehler fällt erst zur
Laufzeit auf. Das Enum legt die Rollen an einer einzigen Stelle fest.

Refs: #137
```

## Korrekturen aus dem Review

Korrekturen gehören in den Commit, den sie korrigieren, nicht als eigener Commit auf `main`:

```sh
git commit --fixup=<commit>
git rebase -i --autosquash origin/main
```

## Merge

Gemergt wird lokal. „Rebase and merge“ auf GitHub erzeugt neue Commits, die GitHub nicht signieren kann,
und das Ruleset für `main` lehnt sie ab. Ein Squash würde die einzelnen Commits zu einem zusammenfassen.

```sh
git fetch origin
git rebase origin/main
git push --force-with-lease
# warten, bis alle Prüfungen im Pull Request grün sind
git push origin <branch>:main
```

Der letzte Push ist ein Fast-Forward: Auf `main` landen genau die Commits, die die CI geprüft hat, und
GitHub markiert den Pull Request als gemergt. Ist `main` inzwischen weitergelaufen, lehnt Git den Push
ab; dann ab `git fetch` wiederholen.

Der direkte Push braucht die Rolle „Repository admin“ mit „Always allow“ in der Bypass-Liste des
Rulesets. Der Bypass gilt für alle Regeln des Rulesets, deshalb nur pushen, was im Pull Request grün
ist. Damit kein Button die Regeln umgeht, erlauben die Repo-Einstellungen nur Squash.

**Dependabot-PRs** werden per Squash-Button gemergt. GitHub signiert den Squash-Commit selbst; lokal
rebased stünde man selbst als Committer im fremden Commit.
