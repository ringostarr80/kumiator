<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ProvidersExtendServiceProviderTest
{
    #[TestRule]
    public function providersMustExtendIlluminateServiceProvider(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Providers'))
            ->should()
            ->extend()
            ->classes(Selector::classname('Illuminate\\Support\\ServiceProvider'))
            ->because('Andere Klassen gehören in den Namespace ihrer Schicht, Fachlogik etwa nach App\\Services.');
    }
}
