<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class MiddlewareIsIndependentTest
{
    #[TestRule]
    public function middlewareDependsOnlyOnInfrastructure(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Http\\Middleware'))
            ->canOnly()
            ->dependOn()
            ->classes(
                // Über diese Contracts prüft Middleware den Kontostatus, etwa MustBeApproved.
                Selector::inNamespace('App\\Models\\Contracts'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Symfony'),
                Selector::classname(\Closure::class),
            )
            ->because(
                'Middleware bearbeitet nur Request und Response und enthält keine Fachlogik. Die gehört in '
                . 'Controller und Services.',
            );
    }
}
