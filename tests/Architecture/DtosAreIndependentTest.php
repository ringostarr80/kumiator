<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class DtosAreIndependentTest
{
    #[TestRule]
    public function dtosDependOnlyOnOtherDtos(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\DataTransferObjects'))
            ->canOnly()
            ->dependOn()
            ->classes(Selector::inNamespace('App\\DataTransferObjects'))
            ->because(
                'DTOs tragen Daten zwischen den Schichten und sind deshalb an keine davon gebunden. Die Umwandlung '
                . 'aus Models oder Vendor-Typen übernimmt der Service oder das Repository, das das DTO erzeugt.',
            );
    }

    #[TestRule]
    public function dtosMustBeReadonly(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\DataTransferObjects'))
            ->should()
            ->beReadonly()
            ->because(
                'Wer ein DTO erhält, muss sich darauf verlassen können, dass es sich nicht ändert. Andere Werte '
                . 'brauchen ein neues DTO.',
            );
    }

    #[TestRule]
    public function dtosMustBeFinal(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\DataTransferObjects'))
            ->should()
            ->beFinal()
            ->because('Eine Variante wird ein eigenes DTO, keine Unterklasse.');
    }
}
