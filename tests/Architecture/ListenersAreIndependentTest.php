<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ListenersAreIndependentTest
{
    #[TestRule]
    public function listenersDependOnlyOnAllowlistedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Listeners'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\Services'),
                Selector::inNamespace('App\\Listeners'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Laravel'),
                Selector::inNamespace('Spatie\\Activitylog'),
                Selector::inNamespace('Spatie\\Permission'),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
            )
            ->because(
                'Listener übersetzen Events in Audit-Einträge und Benachrichtigungen. Fachlogik gehört in einen '
                . 'Service, den der Listener aufruft.',
            );
    }
}
