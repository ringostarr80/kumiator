<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Livewire\Admin\ClubForm;
use App\Models\Club;
use App\Providers\AppServiceProvider;
use App\Repositories\ClubRepository;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ClubMasterDataAccessIsRestrictedTest
{
    #[TestRule]
    public function clubModelAndUpdaterAreUsedOnlyByAllowlistedClasses(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App'))
            ->excluding(
                Selector::classname(Club::class),
                Selector::classname(ClubRepository::class),
                Selector::inNamespace('App\\Services\\Club'),
                Selector::classname(ClubForm::class),
                Selector::classname(AppServiceProvider::class),
            )
            ->shouldNot()
            ->dependOn()
            ->classes(
                Selector::classname(Club::class),
                // Der ganze Namespace statt nur des Contracts: Services und Listener dürfen sonst den konkreten
                // Updater injizieren.
                Selector::inNamespace('App\\Services\\Club'),
            )
            ->because(
                'Fachmodule lesen die Vereinsstammdaten über ClubRepositoryContract und bekommen ein '
                . 'unveränderliches ClubData (ADR-0008). Das Model kennen nur das Repository und der Service, '
                . 'der speichert.',
                'Geschrieben wird nur im Admin-Formular ClubForm, damit jede Änderung durch dessen '
                . 'Rechteprüfung läuft.',
                'Der AppServiceProvider braucht das Model für Morph-Map und Event-Umbenennung im '
                . 'Aktivitätslog und bindet den Updater an seinen Contract.',
            );
    }
}
