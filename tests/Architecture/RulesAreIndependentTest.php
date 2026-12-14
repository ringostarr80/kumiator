<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class RulesAreIndependentTest
{
    #[TestRule]
    public function rulesDependOnlyOnIlluminate(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Rules'))
            ->canOnly()
            ->dependOn()
            ->classes(Selector::inNamespace('Illuminate'))
            ->because(
                'Mehrere Schichten nutzen die Eingaberegeln gemeinsam. Hinge eine Regel von Services oder '
                . 'Repositories ab, kämen Schichten über sie an Klassen, die sie selbst nicht nutzen dürfen.',
            );
    }
}
