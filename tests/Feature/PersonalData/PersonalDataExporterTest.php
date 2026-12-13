<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\PersonalDataSection;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\PersonalData\PersonalDataCollector;
use App\Services\PersonalData\PersonalDataExporter;
use ErrorException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use stdClass;
use Tests\Feature\PersonalData\Concerns\CreatesFullyPopulatedAccount;
use Tests\TestCase;
use ZipArchive;

/**
 * @phpstan-import-type Document from PersonalDataExporter
 */
final class PersonalDataExporterTest extends TestCase
{
    use CreatesFullyPopulatedAccount;
    use RefreshDatabase;

    private const string PHOTO_PATH = 'profile-photos/portrait.jpg';

    private string $directory = '';

    #[Test]
    public function writesTheJsonTheHtmlAndTheProfilePhoto(): void
    {
        $user = $this->fullyPopulatedAccount();
        Storage::disk(Config::string('jetstream.profile_photo_disk'))->put(self::PHOTO_PATH, 'jpeg-bytes');

        $files = $this->export($user);

        $this->assertSame(
            [PersonalDataExporter::HTML_FILE, PersonalDataExporter::JSON_FILE, 'profile-photo.jpg'],
            $this->names($files),
        );
        $this->assertSame('jpeg-bytes', $files['profile-photo.jpg']);
        $this->assertSame('profile-photo.jpg', $this->document($files)['profile_photo']);
        $this->assertStringContainsString(
            e(__('app.personal_data_export_photo', ['file' => 'profile-photo.jpg'])),
            $files[PersonalDataExporter::HTML_FILE],
        );
    }

    /**
     * Der Pfad bleibt in den Kontodaten stehen, eine Datei gibt es aber nicht beizulegen.
     */
    #[Test]
    public function leavesOutAProfilePhotoWhoseFileIsMissing(): void
    {
        $files = $this->export($this->fullyPopulatedAccount());

        $this->assertSame([PersonalDataExporter::HTML_FILE, PersonalDataExporter::JSON_FILE], $this->names($files));
        $this->assertNull($this->document($files)['profile_photo']);
        $this->assertSame(
            self::PHOTO_PATH,
            $this->document($files)['sections']['account']['rows'][0]['profile_photo_path'],
        );
        $this->assertStringNotContainsString(
            e(__('app.personal_data_export_photo', ['file' => 'profile-photo.jpg'])),
            $files[PersonalDataExporter::HTML_FILE],
        );
    }

    #[Test]
    public function writesEverySectionWithItsExplanationsAndDataToTheJson(): void
    {
        $this->freezeSecond();
        $user = $this->fullyPopulatedAccount();

        $json = $this->document($this->export($user));

        $expected = [];

        foreach (App::make(PersonalDataCollector::class)->collect($user) as ['section' => $section, 'data' => $data]) {
            $fields = [];

            foreach ($data->rows as $row) {
                foreach (array_keys($row) as $field) {
                    $fields[$field] = $section->fieldLabel($field);
                }
            }

            $expected[$section->value] = [
                'title' => $section->title(),
                'purpose' => $section->purpose(),
                'origin' => $section->origin(),
                'retention' => $section->retention($data->retentionParameters),
                'listable' => true,
                'fields' => $fields,
                'rows' => $data->rows,
            ];
        }

        $this->assertSame(1, $json['format_version']);
        $this->assertSame(now()->toIso8601String(), $json['created_at']);
        $this->assertSame('de', $json['locale']);
        $this->assertSame('E-Mail-Adresse', $json['sections']['account']['fields']['email']);
        $this->assertSame($expected, $json['sections']);
    }

    /**
     * Wer die JSON-Datei in einem Editor öffnet, soll sie lesen können: eingerückt, mit Umlauten und Schrägstrichen
     * statt Escape-Folgen.
     */
    #[Test]
    public function writesTheJsonReadablyForPeople(): void
    {
        $json = $this->export($this->fullyPopulatedAccount())[PersonalDataExporter::JSON_FILE];

        $this->assertStringStartsWith("{\n    \"format_version\": 1,\n", $json);
        $this->assertStringContainsString('"title": "Aktivitätsprotokoll"', $json);
        $this->assertStringContainsString('"profile_photo_path": "' . self::PHOTO_PATH . '"', $json);
    }

    #[Test]
    public function writesTheExplanationsInTheLanguageOfThePerson(): void
    {
        App::setLocale('en');

        $files = $this->export($this->fullyPopulatedAccount());

        $this->assertSame('en', $this->document($files)['locale']);
        $this->assertSame('Email address', $this->document($files)['sections']['account']['fields']['email']);
        $this->assertStringContainsString('<html lang="en">', $files[PersonalDataExporter::HTML_FILE]);
        $this->assertStringContainsString(
            e(__('app.personal_data_export_rights')),
            $files[PersonalDataExporter::HTML_FILE],
        );
    }

    /**
     * Ein Programm, das die JSON-Datei liest, erwartet für die Felder jedes Bereichs ein Objekt.
     */
    #[Test]
    public function keepsTheFieldsOfAnEmptySectionAnObject(): void
    {
        $files = $this->export(User::factory()->create());

        /** @var object{sections: object{passkeys: object{fields: object, rows: list<mixed>}}} $json */
        $json = json_decode($files[PersonalDataExporter::JSON_FILE], false, flags: JSON_THROW_ON_ERROR);

        $this->assertInstanceOf(stdClass::class, $json->sections->passkeys->fields);
        $this->assertSame([], $json->sections->passkeys->rows);
        $this->assertStringContainsString(
            e(__('app.personal_data_export_empty')),
            $this->section($files[PersonalDataExporter::HTML_FILE], PersonalDataSection::PASSKEYS),
        );
    }

    #[Test]
    public function leavesOutTheProfilePhotoWithoutAPath(): void
    {
        $files = $this->export(User::factory()->create());

        $this->assertSame([PersonalDataExporter::HTML_FILE, PersonalDataExporter::JSON_FILE], $this->names($files));
        $this->assertNull($this->document($files)['profile_photo']);
    }

    #[Test]
    public function writesTheInformationOfArticle15ToTheHtml(): void
    {
        $this->freezeSecond();
        $user = $this->fullyPopulatedAccount();

        $files = $this->export($user);
        $html = $files[PersonalDataExporter::HTML_FILE];

        $this->assertStringContainsString(
            e(__('app.personal_data_export_intro', [
                'created_at' => now()->toIso8601String(),
                'json' => PersonalDataExporter::JSON_FILE,
            ])),
            $html,
        );

        foreach (['timestamps', 'secrets', 'recipients', 'rights', 'complaint', 'automated_decision'] as $text) {
            $this->assertStringContainsString(e(__('app.personal_data_export_' . $text)), $html);
        }

        foreach ($this->document($files)['sections'] as $key => $section) {
            $part = $this->section($html, PersonalDataSection::from($key));

            foreach (['title', 'purpose', 'origin', 'retention'] as $explanation) {
                $this->assertStringContainsString(e($section[$explanation]), $part);
            }
        }

        $this->assertCell($html, PersonalDataSection::ACCOUNT->fieldLabel('email'), $user->email);
    }

    #[Test]
    public function showsTrueFalseAndMissingValuesReadably(): void
    {
        $user = User::factory()->create();

        $account = $this->section($this->export($user)[PersonalDataExporter::HTML_FILE], PersonalDataSection::ACCOUNT);

        $this->assertCell($account, PersonalDataSection::ACCOUNT->fieldLabel('password'), 'ja');
        $this->assertCell($account, PersonalDataSection::ACCOUNT->fieldLabel('two_factor_secret'), 'nein');
        $this->assertCell($account, PersonalDataSection::ACCOUNT->fieldLabel('deleted_at'), '–');
        $this->assertCell($account, PersonalDataSection::ACCOUNT->fieldLabel('id'), (string) $user->id);
    }

    #[Test]
    public function escapesWhatThePersonEntered(): void
    {
        $name = '<script>alert("name")</script>';
        $passkeyName = '<b onmouseover="alert(1)">Laptop</b>';
        $user = User::factory()->create(['name' => $name]);
        PasskeyCredential::factory()->for($user)->create(['name' => $passkeyName]);

        $html = $this->export($user)[PersonalDataExporter::HTML_FILE];

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b ', $html);
        $this->assertCell($html, PersonalDataSection::ACCOUNT->fieldLabel('name'), $name);
        $this->assertCell($html, PersonalDataSection::PASSKEYS->fieldLabel('name'), $passkeyName);
    }

    /**
     * Die Datei wird offline geöffnet. Was sie nachlädt, verriete dem Server, wann und wo sie gelesen wird.
     */
    #[Test]
    public function loadsNothingFromOutside(): void
    {
        $html = $this->export($this->fullyPopulatedAccount())[PersonalDataExporter::HTML_FILE];

        $loaders = ['<script', '<link', '<img', '<iframe', '<object', '<embed', 'src=', 'href=', 'url(', '@import'];

        foreach ($loaders as $loader) {
            $this->assertStringNotContainsStringIgnoringCase($loader, $html);
        }

        $matched = preg_match('#<style>(.*?)</style>#s', $html, $style);
        $this->assertSame(1, $matched);
        $hash = base64_encode(hash('sha256', $style[1], true));

        $this->assertStringContainsString(
            '<meta http-equiv="Content-Security-Policy"'
                . ' content="default-src \'none\'; style-src \'sha256-' . $hash . '\'">',
            $html,
        );
    }

    /**
     * Ohne den Hinweis hieße eine leere Liste, es gebe keine Sitzungen.
     */
    #[Test]
    public function saysSoWhenASectionCannotBeListed(): void
    {
        Config::set('session.driver', 'file');

        $files = $this->export(User::factory()->create());
        $sessions = $this->section($files[PersonalDataExporter::HTML_FILE], PersonalDataSection::SESSIONS);

        $this->assertFalse($this->document($files)['sections']['sessions']['listable']);
        $this->assertStringContainsString(e(__('app.personal_data_export_not_listable')), $sessions);
        $this->assertStringNotContainsString(e(__('app.personal_data_export_empty')), $sessions);
    }

    /**
     * Im Web legt `tempnam()` die Datei vorher leer an.
     */
    #[Test]
    public function replacesAnExistingFile(): void
    {
        $path = $this->directory . '/existing.zip';
        file_put_contents($path, 'kein ZIP');

        App::make(PersonalDataExporter::class)->export(User::factory()->create(), $path);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $this->assertSame(2, $zip->numFiles);
        $zip->close();
    }

    /**
     * Eine unvollständige Datei darf nicht als Auskunft hinausgehen.
     */
    #[Test]
    public function failsIfTheArchiveCannotBeWritten(): void
    {
        $this->expectException(ErrorException::class);
        $this->expectExceptionMessageMatches('/^ZipArchive::close\(\): /');

        App::make(PersonalDataExporter::class)->export(User::factory()->create(), $this->directory . '/missing/a.zip');
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Nicht mit `personal-data-` beginnen: Der Download-Test sucht parallel nach liegengebliebenen Dateien.
        $this->directory = sys_get_temp_dir() . '/exporter-test-' . bin2hex(random_bytes(8));
        mkdir($this->directory);
        Storage::fake(Config::string('jetstream.profile_photo_disk'));
        App::setLocale('de');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    /**
     * @return array<string, string> Inhalt je Dateiname
     */
    private function export(User $user): array
    {
        $path = $this->directory . '/export.zip';
        App::make(PersonalDataExporter::class)->export($user, $path);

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

        return $files;
    }

    /**
     * @param array<string, string> $files
     * @return list<string>
     */
    private function names(array $files): array
    {
        $names = array_keys($files);
        sort($names);

        return $names;
    }

    /**
     * @param array<string, string> $files
     * @return Document
     */
    private function document(array $files): array
    {
        /** @var Document $json */
        $json = json_decode($files[PersonalDataExporter::JSON_FILE], true, flags: JSON_THROW_ON_ERROR);

        return $json;
    }

    private function section(string $html, PersonalDataSection $section): string
    {
        $pattern = '~<section id="' . preg_quote($section->value, '~') . '">(.*?)</section>~s';

        if (preg_match($pattern, $html, $match) !== 1) {
            $this->fail(sprintf("Der Bereich '%s' fehlt in der HTML-Datei.", $section->value));
        }

        return $match[1];
    }

    private function assertCell(string $html, string $label, string $value): void
    {
        $this->assertMatchesRegularExpression(
            '~<th scope="row">' . preg_quote(e($label), '~') . '</th>\s*<td>' . preg_quote(e($value), '~') . '</td>~',
            $html,
        );
    }
}
