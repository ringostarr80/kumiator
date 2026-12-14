<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ConsoleCommandsAreIndependentTest
{
    private const string BASE_COMMAND = 'App\\Console\\Commands\\Command';
    private const string COMMANDS_NAMESPACE = 'App\\Console\\Commands';
    private const string OUTPUT_FORMATTER = 'Symfony\\Component\\Console\\Formatter\\OutputFormatter';

    #[TestRule]
    public function commandsMustExtendTheBaseCommand(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::COMMANDS_NAMESPACE))
            ->excluding(Selector::classname(self::BASE_COMMAND))
            ->should()
            ->extend()
            ->classes(Selector::classname(self::BASE_COMMAND))
            ->because(
                'Die Basisklasse hält Steuerzeichen und Formatter-Tags aus gespeicherten Namen und Adressen vom '
                . 'Terminal des Admins fern. Andere Klassen gehören in den Namespace ihrer Schicht.',
            );
    }

    #[TestRule]
    public function commandsDependOnlyOnAllowedNamespaces(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::COMMANDS_NAMESPACE))
            ->canOnly()
            ->dependOn()
            ->classes(
                Selector::inNamespace(self::COMMANDS_NAMESPACE),
                Selector::inNamespace('App\\Models'),
                Selector::inNamespace('App\\Enums'),
                Selector::inNamespace('App\\DataTransferObjects'),
                // Die Basisklasse entfernt mit derselben Zeichenklasse Steuerzeichen aus der Ausgabe.
                Selector::inNamespace('App\\Rules'),
                Selector::inNamespace('App\\Repositories\\Contracts'),
                Selector::inNamespace('/^App\\\\Services\\\\.*\\\\Contracts$/', true),
                Selector::inNamespace('BaconQrCode'),
                Selector::inNamespace('Illuminate'),
                Selector::inNamespace('Laravel'),
                Selector::inNamespace('Spatie\\Permission'),
                // Nur die Basisklasse maskiert damit Ausgaben; Laravel hat dafür keinen eigenen Weg.
                Selector::classname(self::OUTPUT_FORMATTER),
                Selector::classname(\Override::class),
                // Zum Maskieren von Tabellenzellen, die Symfony als Text ausgibt.
                Selector::classname(\Stringable::class),
                Selector::classname(\Throwable::class),
                Selector::isThrowable(),
            )
            ->because(
                'Console-Commands kennen Services und Repositories nur über deren Contracts. Geschäftslogik gehört '
                . 'in die Service-Schicht.',
            );
    }

    #[TestRule]
    public function onlyTheBaseCommandUsesTheOutputFormatter(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace(self::COMMANDS_NAMESPACE))
            ->excluding(Selector::classname(self::BASE_COMMAND))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::classname(self::OUTPUT_FORMATTER))
            ->because(
                'Escapen allein lässt Steuer- und Bidi-Zeichen durch. Ausgabe läuft über line(), table() und die '
                . 'Prompts der Basisklasse.',
            );
    }
}
