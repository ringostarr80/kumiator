<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ControllersAreIndependentTest
{
    private const string CONTROLLERS_NAMESPACE = 'App\\Http\\Controllers';

    #[TestRule]
    public function controllersMustExtendBaseController(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::CONTROLLERS_NAMESPACE))
            ->excluding(Selector::classname('App\\Http\\Controllers\\Controller'))
            ->should()
            ->extend()
            ->classes(Selector::classname('App\\Http\\Controllers\\Controller'))
            ->because('Andere Klassen gehören in den Namespace ihrer Schicht, Fachlogik etwa nach App\\Services.');
    }

    #[TestRule]
    public function controllersDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::CONTROLLERS_NAMESPACE))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace(self::CONTROLLERS_NAMESPACE),
                Selector::inNamespace('App\\Http\\Requests'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\DataTransferObjects'),
                Selector::inNamespace('App\\Config'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true),
                // Damit Controller die fachlichen Fehler eines Service in passende Antworten übersetzen.
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Exceptions$/', true),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Webauthn'),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
            )
            ->because(
                'Controller kennen Services und Repositories nur über deren Contracts. Geschäftslogik gehört in '
                . 'die Service-Schicht.',
            );
    }
}
