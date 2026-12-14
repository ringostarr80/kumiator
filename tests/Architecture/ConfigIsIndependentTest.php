<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ConfigIsIndependentTest
{
    #[TestRule]
    public function nonVendorConfigClassesCanOnlyDependOnIlluminateAndThrowables(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Config'))
            ->excluding(Selector::inNamespace('App\\Config\\Vendor'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('Illuminate'),
                Selector::isThrowable(),
            )
            ->because(
                'Config-Klassen lesen Konfigurationswerte typsicher aus und werden von vielen Schichten genutzt. '
                . 'Braucht eine davon ein Vendor-Paket, gehört sie unter App\\Config\\Vendor\\{VendorName}\\ mit '
                . 'eigener Regel.',
            );
    }
}
