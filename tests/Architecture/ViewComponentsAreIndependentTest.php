<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ViewComponentsAreIndependentTest
{
    #[TestRule]
    public function viewComponentsDependOnlyOnIlluminate(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\View'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\View'),
                Selector::inNamespace('Illuminate'),
            )
            ->because(
                'View Components sind reine Präsentation. Daten und Fachlogik kommen aus dem Controller oder der '
                . 'Livewire-Komponente, die sie rendert.',
            );
    }
}
