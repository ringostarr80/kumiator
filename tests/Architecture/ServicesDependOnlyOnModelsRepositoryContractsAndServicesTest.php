<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ServicesDependOnlyOnModelsRepositoryContractsAndServicesTest
{
    #[TestRule]
    public function servicesDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Services'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Config'),
                Selector::inNamespace('App\\DataTransferObjects'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Notifications'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('App\\Services'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Webauthn'),
                Selector::inNamespace('Cose'),
                Selector::inNamespace('ParagonIE'),
                Selector::inNamespace('Symfony'),
                Selector::inNamespace('Spatie\\Activitylog'),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
                Selector::classname(\GdImage::class),
                Selector::classname(\ZipArchive::class),
                Selector::classname(\BackedEnum::class),
                Selector::classname(\UnitEnum::class),
            )
            ->because(
                'Services enthalten die Geschäftslogik und kennen die Präsentationsschicht nicht. Ein neues '
                . 'Vendor-Paket kommt nur nach bewusster Entscheidung hinzu.',
            );
    }

    #[TestRule]
    public function serviceContractsMustBeInterfaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true))
            ->should()
            ->beInterface()
            ->because('Konkrete Implementierungen gehören in den übergeordneten Service-Namespace.');
    }
}
