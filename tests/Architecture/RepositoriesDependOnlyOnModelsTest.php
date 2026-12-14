<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class RepositoriesDependOnlyOnModelsTest
{
    #[TestRule]
    public function repositoriesDependOnlyOnModelsAndContracts(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Repositories'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\DataTransferObjects'),
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('Illuminate'),
            )
            ->because(
                'Repositories kapseln die Persistenz und kennen ihre Aufrufer nicht. Logik, die mehrere '
                . 'Repositories verbindet oder Vendor-Typen braucht, gehört in einen Service.',
            );
    }

    #[TestRule]
    public function repositoryContractsMustBeInterfaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Repositories\\Contracts'))
            ->should()
            ->beInterface()
            ->because('Konkrete Implementierungen gehören direkt nach App\\Repositories.');
    }
}
