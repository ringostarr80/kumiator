<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class NamingConventionsTest
{
    #[TestRule]
    public function controllersMustEndWithControllerSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Http\\Controllers'))
            ->should()
            ->beNamed('/Controller$/', true);
    }

    #[TestRule]
    public function formRequestsMustEndWithRequestSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Http\\Requests'))
            ->should()
            ->beNamed('/Request$/', true);
    }

    #[TestRule]
    public function concreteRepositoriesMustEndWithRepositorySuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Repositories'))
            ->excluding(Selector::inNamespace('App\\Repositories\\Contracts'))
            ->should()
            ->beNamed('/Repository$/', true);
    }

    #[TestRule]
    public function repositoryContractsMustEndWithContractSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Repositories\\Contracts'))
            ->should()
            ->beNamed('/Contract$/', true);
    }

    #[TestRule]
    public function serviceContractsMustEndWithContractSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true))
            ->should()
            ->beNamed('/Contract$/', true);
    }

    #[TestRule]
    public function policiesMustEndWithPolicySuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Policies'))
            ->should()
            ->beNamed('/Policy$/', true);
    }

    #[TestRule]
    public function providersMustEndWithProviderSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Providers'))
            ->should()
            ->beNamed('/Provider$/', true);
    }

    #[TestRule]
    public function configClassesMustEndWithConfigSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Config'))
            ->should()
            ->beNamed('/Config$/', true);
    }

    #[TestRule]
    public function dtosMustEndWithDataSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\DataTransferObjects'))
            ->should()
            ->beNamed('/Data$/', true);
    }

    #[TestRule]
    public function listenersMustEndWithListenerSuffix(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Listeners'))
            ->should()
            ->beNamed('/Listener$/', true);
    }
}
