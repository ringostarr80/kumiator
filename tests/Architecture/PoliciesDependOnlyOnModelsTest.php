<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class PoliciesDependOnlyOnModelsTest
{
    #[TestRule]
    public function policiesDependOnlyOnModels(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Policies'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('Illuminate\\Auth\\Access'),
                Selector::inNamespace('Illuminate\\Contracts\\Auth'),
            )
            ->because(
                'Eine Policy entscheidet anhand des Kontos, des Models und der Rechte aus PermissionName '
                . '(ADR-0007). Was sie über den Datensatz wissen muss, stellt das Model bereit.',
            );
    }
}
