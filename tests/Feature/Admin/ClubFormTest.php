<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\DataTransferObjects\AddressData;
use App\DataTransferObjects\ClubData;
use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Livewire\Admin\ClubForm;
use App\Models\Activity;
use App\Models\User;
use App\Repositories\Contracts\ClubRepositoryContract;
use App\Services\Club\Contracts\ClubUpdaterContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\MessageBag;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubFormTest extends TestCase
{
    use RefreshDatabase;

    private const string CLUB_URL = '/admin/club';

    #[Test]
    public function guestsAreRedirectedToLogin(): void
    {
        $this->get(self::CLUB_URL)->assertRedirect('/login');
    }

    #[Test]
    public function userWithoutPermissionIsForbidden(): void
    {
        $this->actingAs($this->member())->get(self::CLUB_URL)->assertForbidden();
    }

    #[Test]
    public function userWithPermissionCanAccess(): void
    {
        $this->actingAs($this->admin())->get(self::CLUB_URL)->assertOk();
    }

    /**
     * Ohne Datensatz schreibt `Gate::after` nichts, die Komponente protokolliert selbst.
     */
    #[Test]
    public function denialIsLoggedExactlyOnce(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get(self::CLUB_URL)->assertForbidden();

        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($member->getKey(), $denials[0]->causer_id);
        $this->assertSame(
            ['ability' => PermissionName::CLUB_UPDATE->value, 'target_type' => null, 'target_id_hash' => null],
            $denials[0]->properties?->toArray(),
        );
    }

    #[Test]
    public function mountingComponentAsGuestIsForbidden(): void
    {
        Livewire::test(ClubForm::class)->assertForbidden();
    }

    /**
     * Folge-Requests laufen ohne `mount()`. Ohne Prüfung in `hydrate()` speicherte eine offene Seite weiter,
     * bis sie neu geladen wird.
     */
    #[Test]
    public function saveAfterRevocationIsForbiddenLoggedAndChangesNothing(): void
    {
        $admin = $this->admin();
        $component = Livewire::actingAs($admin)->test(ClubForm::class)->set('name', 'TSV Beispielstadt');
        $component->assertOk();

        $admin->removeRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        $component->call('save')->assertForbidden();

        $this->assertSame(Config::string('app.name'), $this->currentClub()->name);
        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($admin->getKey(), $denials[0]->causer_id);
        $this->assertSame(0, Activity::query()->where('log_name', ActivityChannel::CLUB->value)->count());
    }

    #[Test]
    public function navigationLinksAreVisibleForUsersWithPermission(): void
    {
        $response = $this->actingAs($this->admin())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(
            2,
            substr_count((string) $response->getContent(), 'href="' . route('admin.club') . '"'),
            'Der Eintrag gehört in die Navigation oben und in das Responsive-Menü.',
        );
    }

    /**
     * Die Navigation fragt auf jeder Seite. Ohne Recht darf sie den Eintrag nicht zeigen und nichts
     * ins Audit schreiben.
     */
    #[Test]
    public function navigationLinksAreHiddenAndUnloggedForUsersWithoutPermission(): void
    {
        $response = $this->actingAs($this->member())->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee(route('admin.club'));
        $this->assertSame(0, Activity::query()->count());
    }

    #[Test]
    public function formIsPrefilledWithTheCurrentValues(): void
    {
        $this->app->make(ClubUpdaterContract::class)->update($this->currentClub(), new ClubData(
            name: 'TSV Beispielstadt',
            address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
        ));

        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->assertSet('name', 'TSV Beispielstadt')
            ->assertSet('street', 'Hauptstraße 1')
            ->assertSet('postalCode', '12345')
            ->assertSet('city', 'Beispielstadt');
    }

    #[Test]
    public function formWithoutAddressLeavesTheAddressFieldsEmpty(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->assertSet('name', Config::string('app.name'))
            ->assertSet('street', '')
            ->assertSet('postalCode', '')
            ->assertSet('city', '');
    }

    #[Test]
    public function savingStoresTheValuesAndLogsTheAdminAsCauser(): void
    {
        $admin = $this->admin();

        $component = Livewire::actingAs($admin)
            ->test(ClubForm::class)
            ->set('name', 'TSV Beispielstadt')
            ->set('street', 'Hauptstraße 1')
            ->set('postalCode', '12345')
            ->set('city', 'Beispielstadt')
            ->call('save');

        $component->assertHasNoErrors();
        $component->assertDispatched('saved');

        $this->assertEquals(
            new ClubData(
                name: 'TSV Beispielstadt',
                address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
            ),
            $this->currentClub(),
        );
        $entries = Activity::query()->where('log_name', ActivityChannel::CLUB->value)->get()->all();
        $this->assertCount(1, $entries);
        $this->assertSame(ActivityEvent::CLUB_UPDATED->value, $entries[0]->event);
        $this->assertSame($admin->getMorphClass(), $entries[0]->causer_type);
        $this->assertSame($admin->getKey(), $entries[0]->causer_id);
    }

    #[Test]
    public function savingWithEmptyAddressFieldsRemovesTheAddress(): void
    {
        $this->app->make(ClubUpdaterContract::class)->update($this->currentClub(), new ClubData(
            name: 'TSV Beispielstadt',
            address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
        ));

        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->set('street', '')
            ->set('postalCode', '')
            ->set('city', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($this->currentClub()->address);
    }

    /**
     * Eine Seite, die vor einer fremden Änderung geladen wurde, setzt diese nicht zurück. Sie zeigt den neuen
     * Stand, auf dem das nächste Speichern dann beruht.
     */
    #[Test]
    public function savingOverAnotherChangeKeepsItAndShowsTheCurrentState(): void
    {
        $component = Livewire::actingAs($this->admin())->test(ClubForm::class);
        $changed = new ClubData(name: 'TSV Neu', address: null);
        $this->app->make(ClubUpdaterContract::class)->update($this->currentClub(), $changed);
        Activity::query()->delete();
        $address = new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt');

        $component
            ->set('street', $address->street)
            ->set('postalCode', $address->postalCode)
            ->set('city', $address->city)
            ->call('save');

        $component->assertHasErrors('outdated');
        $component->assertSee(__('app.club_outdated'));
        $component->assertNotDispatched('saved');
        $component
            ->assertSet('name', 'TSV Neu')
            ->assertSet('street', '')
            ->assertSet('postalCode', '')
            ->assertSet('city', '');
        $this->assertEquals($changed, $this->currentClub());
        $this->assertSame(0, Activity::query()->where('log_name', ActivityChannel::CLUB->value)->count());

        $component
            ->set('street', $address->street)
            ->set('postalCode', $address->postalCode)
            ->set('city', $address->city)
            ->call('save');

        $component->assertHasNoErrors();
        $component->assertDispatched('saved');
        $this->assertEquals(new ClubData(name: 'TSV Neu', address: $address), $this->currentClub());
    }

    /**
     * Nach dem Speichern beruht die Seite auf dem eigenen Stand. Sonst hielte das nächste Speichern ihn für
     * eine fremde Änderung.
     */
    #[Test]
    public function savingTwiceFromTheSamePageStoresBoth(): void
    {
        $component = Livewire::actingAs($this->admin())->test(ClubForm::class);
        $component->set('name', ' TSV Beispielstadt ')->call('save')->assertHasNoErrors();

        $component->set('name', 'TSV Neu')->call('save');

        $component->assertHasNoErrors();
        $component->assertDispatched('saved');
        $this->assertSame('TSV Neu', $this->currentClub()->name);
    }

    /**
     * Den Stand, auf dem die Eingaben beruhen, setzt nur der Server. Aus dem Browser gesetzt, prüfte der
     * Vergleich gegen beliebige Werte.
     */
    #[Test]
    public function loadedStateCannotBeSetFromTheBrowser(): void
    {
        $component = Livewire::actingAs($this->admin())->test(ClubForm::class);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $component->set('loaded.name', 'TSV Neu');
    }

    #[Test]
    public function inputIsTrimmedBeforeCheckingAndSaving(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->set('name', '  TSV Beispielstadt ')
            ->set('street', ' Hauptstraße 1  ')
            ->set('postalCode', ' 12345 ')
            ->set('city', '  Beispielstadt ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(
            new ClubData(
                name: 'TSV Beispielstadt',
                address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
            ),
            $this->currentClub(),
        );
    }

    /**
     * Eine Anschrift nur aus Leerzeichen gilt als keine, statt als halbe Anschrift gespeichert zu werden.
     */
    #[Test]
    public function addressOfOnlyBlanksCountsAsNone(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->set('street', '   ')
            ->set('postalCode', ' ')
            ->set('city', '  ')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($this->currentClub()->address);
    }

    #[Test]
    public function valuesUpToTheColumnLengthAreAccepted(): void
    {
        $longest = str_repeat('a', 255);

        Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->set('name', $longest)
            ->set('street', $longest)
            ->set('postalCode', '12345')
            ->set('city', $longest)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(
            new ClubData(
                name: $longest,
                address: new AddressData(street: $longest, postalCode: '12345', city: $longest),
            ),
            $this->currentClub(),
        );
    }

    /**
     * @param array<string, string> $input
     * @param array<string, string> $errors
     */
    #[Test]
    #[DataProvider('invalidInput')]
    public function invalidInputIsRejectedAndNothingIsSaved(array $input, array $errors): void
    {
        $component = Livewire::actingAs($this->admin())->test(ClubForm::class);

        foreach ($input as $property => $value) {
            $component->set($property, $value);
        }

        $component->call('save');

        $component->assertOnlyHasErrors($errors);
        $component->assertNotDispatched('saved');

        $this->assertEquals(new ClubData(name: Config::string('app.name'), address: null), $this->currentClub());
        $this->assertSame(0, Activity::query()->where('log_name', ActivityChannel::CLUB->value)->count());
    }

    /**
     * Ohne eigene Bezeichnungen nennte die Meldung den Namen der Property, etwa „postal code“.
     */
    #[Test]
    public function errorMessagesNameTheFieldsByTheirLabel(): void
    {
        $component = Livewire::actingAs($this->admin())
            ->test(ClubForm::class)
            ->set('name', '')
            ->set('street', str_repeat('a', 256))
            ->call('save');

        $errors = $component->errors();
        $this->assertInstanceOf(MessageBag::class, $errors);

        foreach (
            [
                'name' => 'app.club_name',
                'street' => 'app.club_street',
                'postalCode' => 'app.club_postal_code',
                'city' => 'app.club_city',
            ] as $field => $label
        ) {
            $this->assertStringContainsString(__($label), $errors->first($field));
        }
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function invalidInput(): iterable
    {
        $tooLong = str_repeat('a', 256);
        $address = ['street' => 'Hauptstraße 1', 'postalCode' => '12345', 'city' => 'Beispielstadt'];

        yield 'Name leer' => [['name' => ''], ['name' => 'required']];
        yield 'Name nur Leerzeichen' => [['name' => '   '], ['name' => 'required']];
        yield 'Name zu lang' => [['name' => $tooLong], ['name' => 'max']];
        yield 'Name mit Leerzeile' => [['name' => "TSV\n\n# Achtung"], ['name' => 'regex']];
        yield 'Name mit NUL' => [['name' => "TSV\0Beispielstadt"], ['name' => 'regex']];
        yield 'Name mit Bidi-Override' => [['name' => "TSV\u{202E}"], ['name' => 'regex']];
        yield 'nur Straße' => [
            ['street' => 'Hauptstraße 1'],
            ['postalCode' => 'required_with', 'city' => 'required_with'],
        ];
        yield 'nur Postleitzahl' => [
            ['postalCode' => '12345'],
            ['street' => 'required_with', 'city' => 'required_with'],
        ];
        yield 'nur Ort' => [
            ['city' => 'Beispielstadt'],
            ['street' => 'required_with', 'postalCode' => 'required_with'],
        ];
        yield 'Postleitzahl mit vier Ziffern' => [[...$address, 'postalCode' => '1234'], ['postalCode' => 'digits']];
        yield 'Postleitzahl mit sechs Ziffern' => [[...$address, 'postalCode' => '123456'], ['postalCode' => 'digits']];
        yield 'Postleitzahl mit Buchstabe' => [[...$address, 'postalCode' => '1234a'], ['postalCode' => 'digits']];
        yield 'Straße zu lang' => [[...$address, 'street' => $tooLong], ['street' => 'max']];
        yield 'Straße mit Leerzeile' => [[...$address, 'street' => "Hauptstraße\n\n# 1"], ['street' => 'regex']];
        yield 'Ort zu lang' => [[...$address, 'city' => $tooLong], ['city' => 'max']];
        yield 'Ort mit Leerzeile' => [[...$address, 'city' => "Beispiel\n\n# stadt"], ['city' => 'regex']];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Activity::query()->delete();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        return $user;
    }

    private function member(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::MEMBER->value);
        Activity::query()->delete();

        return $user;
    }

    private function currentClub(): ClubData
    {
        return $this->app->make(ClubRepositoryContract::class)->current();
    }

    /**
     * @return array<int, Activity>
     */
    private function authorizationDenials(): array
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::SECURITY->value)
            ->where('event', ActivityEvent::AUTHORIZATION_DENIED->value)
            ->get()
            ->all();
    }
}
