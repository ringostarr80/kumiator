<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\DataTransferObjects\AddressData;
use App\DataTransferObjects\ClubData;
use App\Enums\ClubUpdateResult;
use App\Enums\PermissionName;
use App\Models\Club;
use App\Repositories\Contracts\ClubRepositoryContract;
use App\Rules\DisplayText;
use App\Services\Audit\Contracts\AuthorizationAuditorContract;
use App\Services\Club\Contracts\ClubUpdaterContract;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Prüft in der Komponente statt per `can:`-Middleware an der Route, damit die Ablehnung ins Audit kommt
 * (ADR-0007, „Audit“). Die Policy prüft ohne Datensatz (ADR-0008), deshalb schreibt die Komponente die
 * Ablehnung selbst.
 */
final class ClubForm extends Component
{
    /**
     * Laravels Standardlänge, mit der die Spalten angelegt sind.
     */
    private const int MAX_LENGTH = 255;

    public string $name = '';

    public string $street = '';

    public string $postalCode = '';

    public string $city = '';

    /**
     * Der Stand, auf dem die Eingaben beruhen. Der Updater speichert nur, solange er noch gilt.
     *
     * @var array{name: string, street: string, postalCode: string, city: string}
     */
    #[Locked]
    public array $loaded = ['name' => '', 'street' => '', 'postalCode' => '', 'city' => ''];

    private AuthorizationAuditorContract $authorizationAuditor;

    private ClubRepositoryContract $repository;

    private ClubUpdaterContract $updater;

    public function boot(
        AuthorizationAuditorContract $authorizationAuditor,
        ClubRepositoryContract $repository,
        ClubUpdaterContract $updater,
    ): void {
        $this->authorizationAuditor = $authorizationAuditor;
        $this->repository = $repository;
        $this->updater = $updater;
    }

    public function mount(): void
    {
        $this->denyUnlessAuthorized();

        $this->show($this->repository->current());
    }

    /**
     * Folge-Requests laufen ohne `mount()`. Ohne diese Prüfung speicherte eine offene Seite nach einem
     * Entzug des Rechts weiter.
     */
    public function hydrate(): void
    {
        $this->denyUnlessAuthorized();
    }

    /**
     * Livewire lässt die Eingaben ungetrimmt, anders als ein gewöhnliches Formular. Ohne Trimmen landeten
     * Leerzeichen im Namen, und eine Anschrift nur aus Leerzeichen gälte als angegeben.
     */
    public function save(): void
    {
        $this->name = trim($this->name);
        $this->street = trim($this->street);
        $this->postalCode = trim($this->postalCode);
        $this->city = trim($this->city);

        $this->validate(
            [
                'name' => ['required', 'max:' . self::MAX_LENGTH, DisplayText::RULE],
                // Ganz oder gar nicht, weil `AddressData` nur eine vollständige Anschrift kennt.
                'street' => ['required_with:postalCode,city', 'max:' . self::MAX_LENGTH, DisplayText::RULE],
                // Fünf Ziffern, solange nur Vereine in Deutschland vorgesehen sind (ADR-0008).
                'postalCode' => ['required_with:street,city', 'digits:5'],
                'city' => ['required_with:street,postalCode', 'max:' . self::MAX_LENGTH, DisplayText::RULE],
            ],
            attributes: [
                'name' => __('app.club_name'),
                'street' => __('app.club_street'),
                'postalCode' => __('app.club_postal_code'),
                'city' => __('app.club_city'),
            ],
        );

        $result = $this->updater->update(self::clubData($this->loaded), self::clubData($this->fields()));

        if ($result === ClubUpdateResult::OUTDATED) {
            $this->show($this->repository->current());
            $this->addError('outdated', __('app.club_outdated'));

            return;
        }

        $this->loaded = $this->fields();
        $this->dispatch('saved');
    }

    public function render(): View
    {
        return view('livewire.admin.club-form');
    }

    private function show(ClubData $club): void
    {
        $this->name = $club->name;
        $this->street = $club->address->street ?? '';
        $this->postalCode = $club->address->postalCode ?? '';
        $this->city = $club->address->city ?? '';
        $this->loaded = $this->fields();
    }

    /**
     * @return array{name: string, street: string, postalCode: string, city: string}
     */
    private function fields(): array
    {
        return [
            'name' => $this->name,
            'street' => $this->street,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
        ];
    }

    private function denyUnlessAuthorized(): void
    {
        if (Gate::denies('update', Club::class)) {
            // Das Recht statt `update`: Ohne Datensatz fehlt im Eintrag der Typ, `update` allein sagte nicht,
            // worauf die Prüfung lief.
            $this->authorizationAuditor->recordSubjectlessDenial(Auth::user(), PermissionName::CLUB_UPDATE->value);

            throw new AuthorizationException();
        }
    }

    /**
     * @param array{name: string, street: string, postalCode: string, city: string} $fields
     */
    private static function clubData(array $fields): ClubData
    {
        return new ClubData(
            name: $fields['name'],
            address: $fields['street'] === ''
                ? null
                : new AddressData(street: $fields['street'], postalCode: $fields['postalCode'], city: $fields['city']),
        );
    }
}
