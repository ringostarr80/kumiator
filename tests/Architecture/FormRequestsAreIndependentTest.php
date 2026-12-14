<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class FormRequestsAreIndependentTest
{
    #[TestRule]
    public function formRequestsMustExtendBaseFormRequest(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Http\\Requests'))
            ->should()
            ->extend()
            ->classes(Selector::classname('Illuminate\\Foundation\\Http\\FormRequest'))
            ->because('Andere Klassen gehören in den Namespace ihrer Schicht, eigene Eingaberegeln nach App\\Rules.');
    }

    #[TestRule]
    public function formRequestsDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Http\\Requests'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Http\\Requests'),
                Selector::inNamespace('Illuminate'),
            )
            ->because(
                'FormRequests validieren und autorisieren nur. Fachlogik gehört in den Service, an den der '
                . 'Controller die validierten Daten übergibt.',
            );
    }
}
