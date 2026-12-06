<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class LivewireComponentsAreIndependentTest
{
    #[TestRule]
    public function livewireComponentsMustExtendBaseComponent(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Livewire'))
            ->should()
            ->extend()
            ->classes(Selector::classname('Livewire\\Component'))
            ->because(
                'Alle Klassen in App\\Livewire müssen von '
                . 'Livewire\\Component erben.',
                'Andere Klassen gehören nicht in diesen Namespace — nur echte '
                . 'Livewire-Komponenten dürfen hier liegen.',
            );
    }

    #[TestRule]
    public function livewireComponentsDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Livewire'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Livewire'),
                Selector::inNamespace('App\\Models'),
                // App\Enums: zentrale Activity-Event-/Channel-Codes (Magic-String-Ersatz).
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\DataTransferObjects'),
                // App\Rules: Eingaberegeln, die sich mehrere Schichten teilen.
                Selector::inNamespace('App\\Rules'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Livewire'),
                // Erweiterung von Jetstream-Profilkomponenten ist erlaubt, damit
                // wir Standard-Forms (z. B. LogoutOtherBrowserSessionsForm) um
                // projekt-spezifisches Verhalten ergänzen können, ohne sie
                // komplett neu zu implementieren.
                Selector::inNamespace('Laravel\\Jetstream\\Http\\Livewire'),
                // Jetstreams Livewire-Gegenstück zur `password.confirm`-Middleware:
                // derselbe Framework-Stack, in dem die Komponente ohnehin lebt, und
                // kein Projekt-Service.
                Selector::classname('Laravel\\Jetstream\\ConfirmsPasswords'),
                // Der Lösch-Contract, den `Jetstream::deleteUsersUsing()` auf die
                // Projekt-Action abbildet. Ein Contract wie die Fortify- und
                // Service-Contracts darunter, keine konkrete Klasse.
                Selector::classname('Laravel\\Jetstream\\Contracts\\DeletesUsers'),
                // Folge der Jetstream-Erweiterung: deren Methoden type-hinten
                // Fortify-Contracts (z. B. UpdatesUserProfileInformation) —
                // Overrides müssen dieselbe Signatur tragen. Nur die Contracts,
                // keine konkreten Fortify-Klassen.
                Selector::inNamespace('Laravel\\Fortify\\Contracts'),
                // Activity-Logging direkt aus Komponenten für Sicherheits-Events
                // ohne Framework-Hook (z. B. Jetstreams Form feuert kein Event).
                Selector::inNamespace('Spatie\\Activitylog\\Facades'),
                // PHP-Sprach-Builtins (z. B. `\Throwable` in defensiven Catch-
                // Klauseln rund um Audit-Log-Aufrufe) sind keine Service-Dependency
                // und stehen daher ausserhalb dieser Whitelist-Logik.
                Selector::classname('Throwable'),
            )
            ->because(
                'Livewire-Komponenten dürfen nur von Models, DTOs, Eingaberegeln aus App\\Rules, Repository- '
                . 'und Service-Contracts, Illuminate, Livewire, Jetstream-Profil-'
                . 'komponenten (zur Erweiterung) samt deren Fortify- und Jetstream-Contract-'
                . 'Signaturen, Jetstreams ConfirmsPasswords-Trait, der '
                . 'Activity-Facade und PHP-Sprach-Builtins '
                . '(\\Throwable) abhängen.',
                'Sie sind eine Präsentationsschicht und dürfen keine konkreten '
                . 'Services oder Repositories kennen — DI erfolgt über Contracts. '
                . 'Geschäftslogik gehört in die Service-Schicht.',
            );
    }
}
