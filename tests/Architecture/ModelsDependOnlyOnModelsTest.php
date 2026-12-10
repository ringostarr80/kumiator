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
                // App\Enums: zentrale Activity-Event-/Channel-Codes.
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Laravel'),
                Selector::inNamespace('Spatie\\Activitylog'),
                Selector::inNamespace('Spatie\\Permission'),
                // Laravel verschickt Reset- und Bestätigungsmail über Methoden am
                // Model; die eigenen Unterklassen laufen über die Queue und hängen
                // selbst nur von Illuminate ab. Einzeln freigegeben, nicht der
                // Namespace: Jede weitere Notification bleibt eine eigene Entscheidung.
                Selector::classname(ResetPasswordNotification::class),
                Selector::classname(VerifyEmailNotification::class),
                // Sprachprimitive im Root-Namespace sind keine Vendor-Abhängigkeiten,
                // sondern Bausteine von PHP selbst — analog zu den anderen Schicht-
                // Allowlists (Controllers/Services/Actions). Ohne diese Einträge
                // müssten Models defensives `try/catch` oder `Stringable`-Casts an
                // höhere Schichten delegieren, was die Domain unnötig anämisch macht.
                Selector::classname(\Throwable::class),
                // Die ganze Hierarchie, damit ein Model einen ungültigen Wert mit einer passenden Exception
                // ablehnen kann, statt ihn still umzudeuten.
                Selector::isThrowable(),
                Selector::classname(\Stringable::class),
                Selector::classname(\DateTimeInterface::class),
                Selector::classname(\JsonSerializable::class),
            )
            ->because(
                'Models bilden die unterste Schicht der Anwendung und dürfen nur von anderen Models, '
                . 'Illuminate, Laravel, explizit freigegebenen Vendor-Paketen (aktuell '
                . 'Spatie\\Activitylog und Spatie\\Permission), den Queue-Varianten von Laravels Reset- und '
                . 'Bestätigungsmail, der gesamten Throwable-Hierarchie sowie PHP-Sprachprimitiven (Stringable, '
                . 'DateTimeInterface, JsonSerializable) abhängen.',
                'Abhängigkeiten zu höheren Schichten (Http, Livewire, Console, Services, Repositories, '
                . 'Actions, ...) sind nicht erlaubt — wenn ein Model fachliche Logik braucht, gehört '
                . 'diese in einen Service oder ein Repository, das das Model nutzt (nicht umgekehrt).',
                'Neue externe Abhängigkeiten in der Domain-Schicht müssen bewusst entschieden und hier '
                . 'in der Allowlist eingetragen werden, um unkontrollierte Kopplung zu vermeiden.',
            );
    }
}
