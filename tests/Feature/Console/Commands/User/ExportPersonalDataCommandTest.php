<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\User;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\PersonalDataSection;
use App\Models\Activity;
use App\Models\User;
use App\Services\PersonalData\PersonalDataExporter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\FailsQueries;
use Tests\TestCase;
use ZipArchive;

final class ExportPersonalDataCommandTest extends TestCase
{
    use FailsQueries;
    use RefreshDatabase;

    private const string EMAIL = 'erika@example.org';
    private const string NAME = 'Erika Mustermann';

    private string $directory;

    private string $path;

    private string $workingDirectory;

    #[Test]
    public function anActiveAccountIsExported(): void
    {
        User::factory()->create(['name' => self::NAME, 'email' => self::EMAIL]);
        User::factory()->create(['email' => 'max@example.org']);

        $this->export()
            ->expectsOutputToContain(__('commands.export_personal_data.success', [
                'name' => self::NAME,
                'email' => self::EMAIL,
                'path' => $this->path,
            ]))
            ->expectsOutputToContain(__('commands.export_personal_data.delete_after_handover'))
            ->assertSuccessful()
            ->run();

        $files = $this->files($this->path);
        $this->assertSame([PersonalDataExporter::HTML_FILE, PersonalDataExporter::JSON_FILE], array_keys($files));
        $this->assertStringContainsString(self::EMAIL, $files[PersonalDataExporter::JSON_FILE]);
        $this->assertStringNotContainsString('max@example.org', $files[PersonalDataExporter::JSON_FILE]);
    }

    /**
     * Nach `user:delete` kann sich die Person nicht mehr anmelden. Die Konsole ist dann ihr einziger Weg zur
     * Auskunft.
     */
    #[Test]
    public function aDeletedAccountIsExported(): void
    {
        User::factory()->create(['email' => self::EMAIL])->deleteOrFail();

        $this->export()->assertSuccessful()->run();

        $this->assertStringContainsString(self::EMAIL, $this->files($this->path)[PersonalDataExporter::JSON_FILE]);
    }

    #[Test]
    public function onlyTheOwnerCanReadTheFile(): void
    {
        User::factory()->create(['email' => self::EMAIL]);

        $this->export()->assertSuccessful()->run();

        clearstatcache();
        $this->assertSame(0600, fileperms($this->path) & 0777);
    }

    #[Test]
    public function anUnknownAddressFails(): void
    {
        $this->export('unknown@example.org')
            ->expectsOutputToContain(__('commands.common.not_found', ['email' => 'unknown@example.org']))
            ->assertFailed()
            ->run();

        $this->assertFileDoesNotExist($this->path);
        $this->assertFalse($this->exportWasRecorded());
    }

    #[Test]
    public function anExistingFileIsNotOverwritten(): void
    {
        User::factory()->create(['email' => self::EMAIL]);
        File::put($this->path, 'existing');

        $this->export()
            ->expectsOutputToContain(__('commands.export_personal_data.output_exists', ['path' => $this->path]))
            ->assertFailed()
            ->run();

        $this->assertSame('existing', File::get($this->path));
        $this->assertFalse($this->exportWasRecorded());
    }

    #[Test]
    public function theFileLandsInTheCurrentDirectoryByDefault(): void
    {
        $this->freezeTime();
        $user = User::factory()->create(['email' => self::EMAIL]);
        $name = 'personal-data-' . $user->id . '-' . now()->toDateString() . '.zip';

        $command = $this->artisan('user:export-personal-data');
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::EMAIL)
            ->expectsOutputToContain(__('commands.export_personal_data.success', [
                'name' => $user->name,
                'email' => self::EMAIL,
                'path' => $name,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertFileExists($this->directory . '/' . $name);
    }

    /**
     * Mails an Personen, deren Sprache die App nicht kennt, gehen in `app.default_locale`. Die Auskunft folgt
     * derselben Vorgabe und nicht der Sprache, in der die Konsole gerade läuft.
     */
    #[Test]
    public function theLanguageDefaultsToTheConfiguredOne(): void
    {
        config(['app.default_locale' => 'de']);
        App::setLocale('en');
        User::factory()->create(['email' => self::EMAIL]);

        $this->export()->assertSuccessful()->run();

        $this->assertSame('de', $this->document()['locale']);
    }

    /**
     * Die Ausgabe des Befehls bleibt in der Sprache der Konsole, nur die Auskunft wechselt.
     */
    #[Test]
    public function theLanguageCanBeChosen(): void
    {
        config(['app.default_locale' => 'en']);
        App::setLocale('en');
        User::factory()->create(['name' => self::NAME, 'email' => self::EMAIL]);

        $this->export(options: ['--locale' => 'de'])
            ->expectsOutputToContain(__('commands.export_personal_data.success', [
                'name' => self::NAME,
                'email' => self::EMAIL,
                'path' => $this->path,
            ], 'en'))
            ->assertSuccessful()
            ->run();

        $document = $this->document();
        $this->assertSame('de', $document['locale']);
        $this->assertSame(
            __('app.personal_data_account_title', [], 'de'),
            $document['sections'][PersonalDataSection::ACCOUNT->value]['title'],
        );
        $this->assertSame('en', App::getLocale());
    }

    #[Test]
    public function anUnknownLanguageFails(): void
    {
        $command = $this->artisan('user:export-personal-data', ['--output' => $this->path, '--locale' => 'fr']);
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutputToContain(__('commands.export_personal_data.unknown_locale', [
                'locale' => 'fr',
                'supported' => 'de, en',
            ]))
            ->assertFailed()
            ->run();

        $this->assertFileDoesNotExist($this->path);
    }

    /**
     * Der Betreiber handelt nicht als Konto. Auch wer in derselben Laufzeit angemeldet ist, steht nicht als
     * Verursacher da.
     */
    #[Test]
    public function theExportIsRecordedWithoutACauser(): void
    {
        $user = User::factory()->create(['email' => self::EMAIL]);
        $this->actingAs(User::factory()->create());

        $this->export()->assertSuccessful()->run();

        $activity = Activity::query()->where('event', ActivityEvent::PERSONAL_DATA_EXPORTED->value)->sole();
        $this->assertSame(ActivityChannel::SECURITY->value, $activity->log_name);
        $this->assertNull($activity->causer_id);
        $this->assertSame($user->getMorphClass(), $activity->subject_type);
        $this->assertSame($user->id, $activity->subject_id);
        $this->assertSame([], $activity->properties?->all());
    }

    /**
     * Die Sicherheitsmail soll einen Download aus einer gekaperten Sitzung auffallen lassen. Hier übergibt der
     * Betreiber die Datei selbst.
     */
    #[Test]
    public function noMailIsSent(): void
    {
        Notification::fake();
        User::factory()->create(['email' => self::EMAIL]);

        $this->export()->assertSuccessful()->run();

        Notification::assertNothingSent();
    }

    #[Test]
    public function aFailedExportLeavesNoFile(): void
    {
        User::factory()->create(['email' => self::EMAIL]);
        $this->failQueriesOn('passkey_credentials');

        try {
            $this->export()->run();
            $this->fail('The export should have failed.');
        } catch (QueryException) {
            // erwartet
        }

        $this->assertFileDoesNotExist($this->path);
        $this->assertFalse($this->exportWasRecorded());
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        $title = __('commands.export_personal_data.title');

        $this->export('unknown@example.org')
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            ->run();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/export-personal-data-test-' . bin2hex(random_bytes(4));
        File::makeDirectory($this->directory);
        $this->path = $this->directory . '/export.zip';

        // Ohne `--output` schreibt der Befehl ins aktuelle Verzeichnis. Auch eine Datei, die dort landet, ohne
        // dass der Test es erwartet, soll mit dem Testverzeichnis verschwinden und nicht im Projekt liegen.
        $this->workingDirectory = getcwd() ?: throw new \RuntimeException('Unknown working directory.');
        chdir($this->directory);
    }

    protected function tearDown(): void
    {
        chdir($this->workingDirectory);
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    /**
     * @param array<string, string> $options
     */
    private function export(string $email = self::EMAIL, array $options = []): PendingCommand
    {
        $command = $this->artisan('user:export-personal-data', ['--output' => $this->path, ...$options]);
        $this->assertInstanceOf(PendingCommand::class, $command);

        return $command->expectsQuestion(__('commands.common.ask_email'), $email);
    }

    /**
     * @return array<string, string>
     */
    private function files(string $path): array
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $files = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            $contents = $zip->getFromIndex($index);
            $this->assertIsString($name);
            $this->assertIsString($contents);
            $files[$name] = $contents;
        }

        $zip->close();
        ksort($files);

        return $files;
    }

    /**
     * @return array{locale: string, sections: array<string, array{title: string}>}
     */
    private function document(): array
    {
        /** @var array{locale: string, sections: array<string, array{title: string}>} $document */
        $document = json_decode(
            $this->files($this->path)[PersonalDataExporter::JSON_FILE],
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        return $document;
    }

    private function exportWasRecorded(): bool
    {
        return Activity::query()->where('event', ActivityEvent::PERSONAL_DATA_EXPORTED->value)->exists();
    }
}
