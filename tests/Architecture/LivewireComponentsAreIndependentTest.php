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
            ->because('Andere Klassen gehören in den Namespace ihrer Schicht, Fachlogik etwa nach App\\Services.');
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
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\DataTransferObjects'),
                Selector::inNamespace('App\\Rules'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Livewire'),
                // Um Jetstreams Profilformulare zu erweitern, statt sie neu zu schreiben.
                Selector::inNamespace('Laravel\\Jetstream\\Http\\Livewire'),
                // Jetstreams Gegenstück zur Middleware `password.confirm` für Livewire.
                Selector::classname('Laravel\\Jetstream\\ConfirmsPasswords'),
                // Der Contract, den `Jetstream::deleteUsersUsing()` auf die Lösch-Action abbildet.
                Selector::classname('Laravel\\Jetstream\\Contracts\\DeletesUsers'),
                // Überschriebene Jetstream-Methoden tragen Fortify-Contracts in ihrer Signatur.
                Selector::inNamespace('Laravel\\Fortify\\Contracts'),
                // Für Audit-Einträge zu Vorgängen, zu denen das Framework kein Event feuert.
                Selector::inNamespace('Spatie\\Activitylog\\Facades'),
                Selector::classname('Throwable'),
            )
            ->because(
                'Livewire-Komponenten kennen Services und Repositories nur über deren Contracts. Geschäftslogik '
                . 'gehört in die Service-Schicht.',
            );
    }
}
