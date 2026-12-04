# ADR-0007: Autorisierung

**Datum:** 2026-11-12

**Status:** Akzeptiert

## Kontext

Die Rechteverwaltung über spatie/laravel-permission ist bisher ein Gerüst. Die Rollen `member` und `admin` prüft nichts, und ein Konto hat genau eine Rolle. Das einzige Recht, `activity-log.view`, wird pro Person vergeben statt über `admin`. Jedes Fachmodul braucht aber Rechte. Ohne gemeinsame Konvention erfände jedes Modul seine eigene, und eine spätere Umstellung träfe in jedem Modul Policies, Seeder, Navigation und Tests. Die Konvention muss deshalb vor dem ersten Fachmodul feststehen.

## Betrachtete Alternativen

| Frage | Alternativen |
|---|---|
| Wer bindet Rechte an Rollen? | **im Code** (Enum und Seeder, bei jedem Deploy abgeglichen) · **zur Laufzeit** durch einen Admin · **Hybrid:** im Code, dazu sensible Einzelrechte pro Person |
| Rollen je Konto | **eine** · **mehrere** |
| Umfang von `admin` | **Superuser** über `Gate::before` · **technische Verwaltung** von Konten und Rollen, ohne Fachdaten |
| Rollen zum Start | **nur `admin` und `member`** · zusätzlich die **Vereinsämter**, etwa Kassenwart oder Übungsleiter |
| Namen der Rechte | **einer je Aktion** (`members.view`) · **Wildcards** (`members.*`) |

## Entscheidung

Ich habe mich für das **Hybrid-Modell** mit **mehreren Rollen je Konto** entschieden. `admin` ist **technische Verwaltung**. Vorerst gibt es **nur `admin` und `member`**, und jedes Recht hat **einen Namen je Aktion**.

### Gründe

- **Hybrid:** Bindungen im Code sind testbar und über Git nachvollziehbar, und ein Deploy stellt einen abweichenden Stand wieder her. Bindungen zur Laufzeit bräuchten eine eigene Oberfläche. Welche Kombinationen ein Verein dort zusammenstellt, deckte kein Test ab.
- **Mehrere Rollen:** In Vereinen häufen sich Ämter. Mit einer Rolle je Konto bräuchte jede Kombination eine eigene Rolle.
- **Kein Superuser:** `Gate::before` hebelte jede Policy aus. Außerdem öffnete es `admin` das Aktivitätslog, das bewusst nur einzelne Personen sehen.
- **Nur zwei Rollen:** Welche Rechte ein Amt braucht, zeigt erst das Modul, das sie prüft.
- **Ohne Wildcards:** Mit `members.*` bekäme eine Rolle jede neue Aktion des Moduls, ohne dass eine Bindung im Code sie nennt.

## Konvention für Fachmodule

- **Rollen** stehen im Enum `App\Enums\RoleName`. Der `RoleSeeder` legt sie bei jedem Deploy an und ignoriert Rollen, die nur in der Datenbank stehen. Ein Vereinsamt kommt mit dem Modul, das es als Erstes braucht. Jedes Konto hat mindestens eine Rolle, jede Registrierung bekommt `member`.
- **Rechte** stehen im Enum `App\Enums\PermissionName` und heißen `<modul>.<aktion>`, das Modul in Kebab-Case. Die Aktionen sind `view`, `create`, `update` und `delete`. Braucht ein Modul mehr, kommt ein eigenes Verb wie `export` dazu.
- **An eine Rolle** gehört ein Recht, das jede Person mit dieser Rolle für ihre Aufgabe braucht. Der Seeder bindet es.
- **Pro Person** wird ein Recht vergeben, das nur einzelne brauchen und das Einblick in personenbezogene Daten anderer gibt (Need-to-know, Art. 32 DSGVO). Der Seeder legt es an, bindet es aber an keine Rolle. Heute betrifft das nur `activity-log.view`.
- **Geprüft** wird in der Policy des Models. Sie prüft das Recht und, wo nötig, den Bezug zum Datensatz, etwa ob ein Übungsleiter nur die eigene Gruppe sieht. Livewire-Komponenten und Controller rufen `Gate::authorize()` auf, die Navigation fragt `@can('viewAny', Model::class)`. Ein `@can` blendet nur aus und ersetzt die Prüfung nicht.

### Audit

- Ist eine Ablehnung auf einem Model ein Sicherheitsereignis, implementiert es `AuthorizationAuditable`. Dann protokolliert der `Gate::after`-Hook jede Ablehnung auf so einem Datensatz. Das ist opt-in, weil sonst jedes ausblendende `@can` das Log füllte.
- Prüfungen ohne Datensatz, etwa `viewAny` oder `create`, erfasst der Hook nicht. Muss ihre Ablehnung ins Audit, schreibt die Komponente sie selbst. Deshalb prüft das Aktivitätslog in der Komponente und nicht über eine `can:`-Middleware an der Route: Die bräche den Request vorher ab.
- Spatie feuert die Events zum Zuweisen und Entziehen von Rollen und Rechten auch, wenn sich nichts ändert. Wer zuweist oder entzieht, prüft deshalb vorher selbst, sonst entstehen Audit-Einträge ohne Änderung.

## Konsequenzen

- `role:create` und `role:delete` entfallen. Fällt eine Rolle aus dem Enum, entfernt sie eine Migration. Konten, die sonst ohne Rolle blieben, bekommen vorher eine Ersatzrolle; welche, legt die Migration fest.
- `role:assign` fügt eine Rolle hinzu, statt zu ersetzen. Das neue `role:revoke` entzieht eine.
- Ein Verein kann die Rechte einer Rolle nicht selbst ändern, jede Änderung braucht ein Release.
- Der Seeder bindet Rechte an Rollen, zuerst die der Benutzerverwaltung an `admin`. Ein Deploy ohne Änderung an den Bindungen schreibt dabei nichts ins Audit.
- Die Trennung zwischen Verwaltung und Fachdaten beruht auf Konvention und Audit, nicht allein auf Technik: Im Admin-Bereich kann sich kein Admin selbst eine Rolle geben, wohl aber einem anderen Konto jede, auch `admin`. Auf der Kommandozeile gilt die Sperre nicht. Ob die Oberfläche auch Einzelrechte wie `activity-log.view` vergibt, ist noch offen.
- Policies prüfen Werte aus `App\Enums`. Die Architekturregel für Policies erlaubt das seit der ersten Policy, die ein Recht prüft.
