<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ModelsDependOnlyOnModelsTest
{
    #[TestRule]
    public function modelsDependOnlyOnAllowlistedClasses(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\\Models'))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Laravel'),
                Selector::inNamespace('Spatie\\Activitylog'),
                Selector::inNamespace('Spatie\\Permission'),
                // Laravel verschickt Reset- und Bestätigungsmail über Methoden am Model.
                Selector::classname(ResetPasswordNotification::class),
                Selector::classname(VerifyEmailNotification::class),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
                Selector::classname(\Stringable::class),
                Selector::classname(\DateTimeInterface::class),
                Selector::classname(\JsonSerializable::class),
            )
            ->because(
                'Models sind die unterste Schicht und kennen weder höhere Schichten noch ungeprüfte Vendor-Pakete. '
                . 'Fachlogik, die mehr als das Model braucht, gehört in einen Service, der das Model nutzt.',
            );
    }
}
