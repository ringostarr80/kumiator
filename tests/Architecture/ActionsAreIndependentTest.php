<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ActionsAreIndependentTest
{
    #[TestRule]
    public function actionsDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Actions'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Actions'),
                Selector::inNamespace('App\\DataTransferObjects'),
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\Rules'),
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Laravel'),
                // Für Audit-Einträge zu Vorgängen, zu denen das Framework kein Event feuert.
                Selector::inNamespace('Spatie\\Activitylog\\Facades'),
            )
            ->because(
                'Actions sind die Einstiegspunkte von Fortify und Jetstream. Fachlogik gehört in einen Service, '
                . 'den sie über seinen Contract nutzen, damit keine Action an ihm vorbei auf die Persistenz greift.',
            );
    }
}
