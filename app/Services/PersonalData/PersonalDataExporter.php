<?php

declare(strict_types=1);

namespace App\Services\PersonalData;

use App\Models\User;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Die HTML-Datei macht die Auskunft verständlich, die JSON-Datei liefert dieselben Daten maschinenlesbar
 * (ADR-0010). Beide entstehen aus demselben Dokument, damit sie nicht auseinanderlaufen. Die JSON-Datei bringt
 * die Erklärungen mit, damit sie auch ohne die HTML-Datei verständlich ist.
 *
 * @phpstan-type Section array{
 *     title: string,
 *     purpose: string,
 *     origin: string,
 *     retention: string,
 *     listable: bool,
 *     fields: array<string, string>,
 *     rows: list<array<string, scalar|null>>,
 * }
 * @phpstan-type Document array{
 *     format_version: int,
 *     created_at: string,
 *     locale: string,
 *     profile_photo: string|null,
 *     sections: array<string, Section>,
 * }
 */
final readonly class PersonalDataExporter
{
    public const string JSON_FILE = 'personal-data.json';

    public const string HTML_FILE = 'personal-data.html';

    private const string PHOTO_FILE = 'profile-photo';

    /**
     * Steigt, sobald ein Programm, das die JSON-Datei liest, an einen geänderten Aufbau angepasst werden muss.
     */
    private const int FORMAT_VERSION = 1;

    public function __construct(private PersonalDataCollector $collector, private ViewFactory $views)
    {
    }

    /**
     * Der Aufrufer legt die Datei an und räumt sie weg: Im Web lebt sie nur für die Antwort, auf der Konsole
     * bekommt sie der Betreiber.
     */
    public function export(User $user, string $path): void
    {
        $photo = $this->profilePhoto($user);
        $document = $this->document($user, $photo['name'] ?? null);

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(self::JSON_FILE, self::json($document));
        $zip->addFromString(self::HTML_FILE, $this->views->make('personal-data.export', $document)->render());

        if ($photo !== null) {
            $zip->addFromString($photo['name'], $photo['contents']);
        }

        // Geschrieben wird erst hier. Schlägt es fehl, warnt ZipArchive, und Laravel macht daraus eine Exception.
        $zip->close();
    }

    /**
     * @return Document
     */
    private function document(User $user, ?string $photoFile): array
    {
        $sections = [];

        foreach ($this->collector->collect($user) as ['section' => $section, 'data' => $data]) {
            $fields = [];

            foreach ($data->rows as $row) {
                foreach (array_keys($row) as $field) {
                    $fields[$field] = $section->fieldLabel($field);
                }
            }

            $sections[$section->value] = [
                'title' => $section->title(),
                'purpose' => $section->purpose(),
                'origin' => $section->origin(),
                'retention' => $section->retention($data->retentionParameters),
                'listable' => $data->listable,
                'fields' => $fields,
                'rows' => $data->rows,
            ];
        }

        return [
            'format_version' => self::FORMAT_VERSION,
            'created_at' => now()->toIso8601String(),
            'locale' => App::getLocale(),
            'profile_photo' => $photoFile,
            'sections' => $sections,
        ];
    }

    /**
     * Fehlt die Datei, obwohl ein Pfad gespeichert ist, gibt es nichts beizulegen. Der Pfad steht trotzdem in den
     * Kontodaten.
     *
     * @return array{name: string, contents: string}|null
     */
    private function profilePhoto(User $user): ?array
    {
        $path = $user->profile_photo_path;

        if ($path === null) {
            return null;
        }

        $contents = Storage::disk($user->profilePhotoDiskName())->get($path);

        if ($contents === null) {
            return null;
        }

        return ['name' => self::PHOTO_FILE . '.' . pathinfo($path, PATHINFO_EXTENSION), 'contents' => $contents];
    }

    /**
     * Ein Bereich ohne Daten hat keine Felder. Als Array stünde dort `[]` statt `{}`, und ein Programm, das ein
     * Objekt erwartet, scheiterte daran.
     *
     * @param Document $document
     */
    private static function json(array $document): string
    {
        $document['sections'] = array_map(
            static fn (array $section): array => [...$section, 'fields' => (object) $section['fields']],
            $document['sections'],
        );

        return json_encode(
            $document,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }
}
