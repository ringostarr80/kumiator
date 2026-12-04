<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use Illuminate\Validation\Rules\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class CreateCommandTest extends TestCase
{
    use RefreshDatabase;

    private const array VALID_ANSWERS = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'email_confirmation' => 'john@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    #[Test]
    public function userCanBeCreatedWithRole(): void
    {
        Role::findOrCreate(RoleName::MEMBER->value);
        Role::findOrCreate(RoleName::ADMIN->value);

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.create_user.ask_name'), 'John Doe')
            ->expectsQuestion(__('commands.common.ask_email'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_email_confirm'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_password'), 'password123')
            ->expectsQuestion(__('commands.create_user.ask_password_confirm'), 'password123')
            ->expectsChoice(
                __('commands.create_user.ask_role'),
                RoleName::ADMIN->value,
                [RoleName::ADMIN->value, RoleName::MEMBER->value],
            )
            ->expectsOutputToContain('John Doe')
            ->assertSuccessful()
            ->run();

        $user = User::where('email', 'john@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(RoleName::ADMIN->value));
    }

    /**
     * Die Adresse bleibt unbestätigt: Eingetippt ist sie noch nicht belegt.
     */
    #[Test]
    public function createdUserCanLogInWithoutSeparateApproval(): void
    {
        Role::findOrCreate(RoleName::ADMIN->value);

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.create_user.ask_name'), 'John Doe')
            ->expectsQuestion(__('commands.common.ask_email'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_email_confirm'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_password'), 'password123')
            ->expectsQuestion(__('commands.create_user.ask_password_confirm'), 'password123')
            ->expectsChoice(__('commands.create_user.ask_role'), RoleName::ADMIN->value, [RoleName::ADMIN->value])
            ->assertSuccessful()
            ->run();

        $this->post('/login', ['email' => 'john@example.com', 'password' => 'password123']);

        $this->assertAuthenticated();
        $this->assertFalse(User::where('email', 'john@example.com')->firstOrFail()->hasVerifiedEmail());
    }

    #[Test]
    public function userCannotBeCreatedWithoutRoles(): void
    {
        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutputToContain(__('commands.create_user.no_roles'))
            ->assertFailed()
            ->run();
    }

    /**
     * Regression: Leere Eingabe am E-Mail-Prompt lässt `ask()` `null` liefern.
     * Ungeguardet lief das in `User::normalizeEmail(string)` und brach mit einem
     * `TypeError` ab, statt die E-Mail als `required` abzuweisen.
     */
    #[Test]
    public function userCreationFailsWhenEmailPromptIsEmpty(): void
    {
        Role::findOrCreate(RoleName::MEMBER->value);

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.create_user.ask_name'), 'Jane Roe')
            // Leere Terminal-Eingabe liefert null (Symfony-Default); der Mock reicht
            // den Wert verbatim an ask() durch, der Vendor-Docblock ist mit string|bool
            // zu eng.
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.common.ask_email'), null)
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.create_user.ask_email_confirm'), null)
            ->expectsQuestion(__('commands.create_user.ask_password'), 'password123')
            ->expectsQuestion(__('commands.create_user.ask_password_confirm'), 'password123')
            ->expectsChoice(__('commands.create_user.ask_role'), RoleName::MEMBER->value, [RoleName::MEMBER->value])
            ->assertFailed()
            ->run();
    }

    /**
     * Je Fall ist nur eine Antwort ungültig, sonst fiele eine fehlende Regel
     * nicht auf: Der Command scheiterte an den anderen trotzdem. Erwartet wird
     * die Meldung, weil eine leere Antwort ohne `required` noch an `string`
     * scheitert, nur mit einer Meldung, die nicht sagt, was fehlt.
     *
     * @param array<string, string|null> $invalidAnswers
     */
    #[Test]
    #[DataProvider('invalidAnswerProvider')]
    public function invalidAnswerIsRejected(array $invalidAnswers, string $field, string $rule): void
    {
        Role::findOrCreate(RoleName::MEMBER->value);
        $answers = [...self::VALID_ANSWERS, ...$invalidAnswers];

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            // Eine leere Antwort ist `null`, der Vendor-Docblock ist mit
            // string|bool zu eng.
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.create_user.ask_name'), $answers['name'])
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.common.ask_email'), $answers['email'])
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.create_user.ask_email_confirm'), $answers['email_confirmation'])
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.create_user.ask_password'), $answers['password'])
            // @phpstan-ignore argument.type
            ->expectsQuestion(__('commands.create_user.ask_password_confirm'), $answers['password_confirmation'])
            ->expectsChoice(__('commands.create_user.ask_role'), RoleName::MEMBER->value, [RoleName::MEMBER->value])
            ->expectsOutput(__('validation.' . $rule, ['attribute' => $field, 'min' => 8, 'max' => 255]))
            ->assertFailed()
            ->run();

        $this->assertDatabaseEmpty('users');
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.create_user.title');

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Ohne Rollen bricht der Command direkt nach der Überschrift ab, der kürzeste
            // Weg bis zu seinem Ende.
            ->assertFailed()
            ->run();
    }

    /**
     * Die Konsole vergibt Passwörter für andere und darf nicht schwächer prüfen
     * als die Registrierung. Elf Zeichen genügen Laravels Vorgabe, nicht aber
     * der hier gesetzten.
     */
    #[Test]
    public function passwordFollowsTheDefaultPasswordRule(): void
    {
        Password::defaults(static fn (): Password => Password::min(12));
        Role::findOrCreate(RoleName::MEMBER->value);

        $command = $this->artisan('user:create');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.create_user.ask_name'), 'John Doe')
            ->expectsQuestion(__('commands.common.ask_email'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_email_confirm'), 'john@example.com')
            ->expectsQuestion(__('commands.create_user.ask_password'), 'password123')
            ->expectsQuestion(__('commands.create_user.ask_password_confirm'), 'password123')
            ->expectsChoice(__('commands.create_user.ask_role'), RoleName::MEMBER->value, [RoleName::MEMBER->value])
            ->expectsOutput(__('validation.min.string', ['attribute' => 'password', 'min' => 12]))
            ->assertFailed()
            ->run();

        $this->assertDatabaseEmpty('users');
    }

    /**
     * @return iterable<string, array{array<string, string|null>, string, string}>
     */
    public static function invalidAnswerProvider(): iterable
    {
        yield 'Name leer' => [['name' => null], 'name', 'required'];
        yield 'Name zu lang' => [['name' => str_repeat('a', 256)], 'name', 'max.string'];
        yield 'Name mit Steuerzeichen' => [['name' => "John\tDoe"], 'name', 'regex'];
        yield 'Name mit Bidi-Override' => [['name' => "Mallory\u{202E}"], 'name', 'regex'];
        yield 'Name mit Bidi-Isolate' => [['name' => "Mallory\u{2066}"], 'name', 'regex'];
        // An ungültigem UTF-8 bricht PCRE ab. Ein Ausschluss per `not_regex`
        // wertete das als „kein Treffer“ und ließe das Steuerzeichen durch.
        yield 'Name mit ungültigem UTF-8' => [['name' => "John\xFF\tDoe"], 'name', 'regex'];
        yield 'E-Mail ungültig' => [
            ['email' => 'keine-adresse', 'email_confirmation' => 'keine-adresse'],
            'email',
            'email',
        ];
        // Das Postfach der Adresse kann das Konto samt Rolle per Reset übernehmen,
        // ein Tippfehler darf also nicht durchgehen.
        yield 'E-Mail-Bestätigung abweichend' => [['email_confirmation' => 'john@exmaple.com'], 'email', 'confirmed'];
        yield 'Passwort leer' => [['password' => null, 'password_confirmation' => null], 'password', 'required'];
        yield 'Passwort zu kurz' => [
            ['password' => 'kurz', 'password_confirmation' => 'kurz'],
            'password',
            'min.string',
        ];
        yield 'Bestätigung abweichend' => [['password_confirmation' => 'anderes-passwort'], 'password', 'confirmed'];
    }

    protected function tearDown(): void
    {
        // Laravel setzt die Vorgabe zwischen den Tests nicht zurück.
        Password::$defaultCallback = null;

        parent::tearDown();
    }
}
