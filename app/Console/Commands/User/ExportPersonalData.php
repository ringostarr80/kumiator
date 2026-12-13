<?php

declare(strict_types=1);

namespace App\Console\Commands\User;

use App\Console\Commands\Command;
use App\Enums\Locale;
use App\Models\User;
use App\Services\PersonalData\Contracts\UserPersonalDataExporterContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;

/**
 * Für Konten, die sich nicht mehr anmelden können, etwa nach `user:delete`. Gelöschte Konten werden deshalb
 * mit gesucht.
 */
#[Signature('user:export-personal-data
    {--output= : Pfad der ZIP-Datei, Vorgabe im aktuellen Verzeichnis}
    {--locale= : Sprache der Auskunft, Vorgabe APP_LOCALE}')]
#[Description('Erstellt die Auskunft über die gespeicherten Daten eines Benutzers')]
class ExportPersonalData extends Command
{
    public function __construct(private readonly UserPersonalDataExporterContract $exporter)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $title = __('commands.export_personal_data.title');
        $this->info($title);
        $this->line(str_repeat('-', mb_strlen($title)));

        $localeOption = $this->option('locale');
        $localeValue = is_string($localeOption)
            ? $localeOption
            : Config::string('app.default_locale');
        $locale = Locale::tryFrom($localeValue);

        if ($locale === null) {
            $this->error(__('commands.export_personal_data.unknown_locale', [
                'locale' => $localeValue,
                'supported' => implode(', ', array_column(Locale::cases(), 'value')),
            ]));

            return self::FAILURE;
        }

        /** @var string $email */
        $email = $this->ask(__('commands.common.ask_email')) ?? '';

        $user = User::queryByEmail($email)->withTrashed()->first();

        if ($user === null) {
            $this->error(__('commands.common.not_found', ['email' => $email]));

            return self::FAILURE;
        }

        $outputOption = $this->option('output');
        $path = is_string($outputOption)
            ? $outputOption
            : 'personal-data-' . $user->id . '-' . now()->toDateString() . '.zip';

        if (File::exists($path)) {
            $this->error(__('commands.export_personal_data.output_exists', ['path' => $path]));

            return self::FAILURE;
        }

        $this->exporter->export($user, $path, $locale);

        $this->info(__('commands.export_personal_data.success', [
            'name' => $user->name,
            'email' => $email,
            'path' => $path,
        ]));
        $this->warn(__('commands.export_personal_data.delete_after_handover'));

        return self::SUCCESS;
    }
}
