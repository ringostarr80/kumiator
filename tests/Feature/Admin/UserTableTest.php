<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\AppTimezone;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Livewire\Admin\UserTable;
use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserTableTest extends TestCase
{
    use RefreshDatabase;

    private const string USERS_URL = '/admin/users';

    #[Test]
    public function guestsAreRedirectedToLogin(): void
    {
        $this->get(self::USERS_URL)->assertRedirect('/login');
    }

    #[Test]
    public function userWithoutPermissionIsForbidden(): void
    {
        $this->actingAs($this->member())->get(self::USERS_URL)->assertForbidden();
    }

    #[Test]
    public function userWithPermissionCanAccess(): void
    {
        $this->actingAs($this->admin())->get(self::USERS_URL)->assertOk();
    }

    /**
     * Ohne Datensatz schreibt `Gate::after` nichts, die Komponente protokolliert selbst.
     */
    #[Test]
    public function denialIsLoggedExactlyOnce(): void
    {
        $member = $this->member();

        $this->actingAs($member)->get(self::USERS_URL)->assertForbidden();

        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($member->getKey(), $denials[0]->causer_id);
        $this->assertSame(
            ['ability' => PermissionName::USERS_VIEW->value, 'target_type' => null, 'target_id_hash' => null],
            $denials[0]->properties?->toArray(),
        );
    }

    #[Test]
    public function mountingComponentWithoutPermissionIsForbidden(): void
    {
        Livewire::actingAs($this->member())
            ->test(UserTable::class)
            ->assertForbidden();
    }

    #[Test]
    public function mountingComponentAsGuestIsForbidden(): void
    {
        Livewire::test(UserTable::class)->assertForbidden();
    }

    /**
     * Folge-Requests laufen ohne `mount()`. Ohne Prüfung in `hydrate()` zeigte eine offene Seite die
     * Konten weiter, bis sie neu geladen wird.
     */
    #[Test]
    public function requestAfterRevocationIsForbiddenAndLogged(): void
    {
        $admin = $this->admin();

        $component = Livewire::actingAs($admin)->test(UserTable::class);
        $component->assertOk();

        $admin->removeRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        $component->set('pending', true);
        $component->assertForbidden();

        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($admin->getKey(), $denials[0]->causer_id);
    }

    /**
     * Die Liste gehört zur Aufgabe von `admin`, anders als das Aktivitätslog wird ihr Ansehen nicht
     * protokolliert (D7).
     */
    #[Test]
    public function viewingTheListWritesNoActivity(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(self::USERS_URL)->assertOk();

        $this->assertSame(0, Activity::query()->count());
    }

    #[Test]
    public function navigationLinksAreVisibleForUsersWithPermission(): void
    {
        $response = $this->actingAs($this->admin())->get(route('dashboard'));

        $response->assertOk();
        $this->assertSame(
            2,
            substr_count((string) $response->getContent(), 'href="' . route('admin.users') . '"'),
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
        $response->assertDontSee(route('admin.users'));
        $this->assertSame(0, Activity::query()->count());
    }

    #[Test]
    public function listShowsAccountDetails(): void
    {
        $admin = $this->admin();
        $account = User::factory()->unapproved()->create([
            'name' => 'Bertha Beispiel',
            'email' => 'bertha@example.com',
            'created_at' => Carbon::parse('2026-03-15 10:00:00', 'UTC'),
        ]);
        $account->assignRole(RoleName::MEMBER->value, RoleName::ADMIN->value);
        $unverified = User::factory()->unverified()->create();

        $html = Livewire::actingAs($admin)->test(UserTable::class)->html();

        $row = $this->rowOf($html, $account);
        $this->assertStringContainsString('Bertha Beispiel', $row);
        $this->assertStringContainsString('bertha@example.com', $row);
        $this->assertStringContainsString(RoleName::ADMIN->value . ', ' . RoleName::MEMBER->value, $row);
        $this->assertStringContainsString(
            Carbon::parse('2026-03-15 10:00:00', 'UTC')->timezone(AppTimezone::DISPLAY->value)->isoFormat('L'),
            $row,
        );
        $this->assertSame(
            ['yes', 'no'],
            $this->statesOf($row),
            'Bestätigt, aber nicht freigeschaltet.',
        );
        $this->assertSame(['no', 'yes'], $this->statesOf($this->rowOf($html, $unverified)));
    }

    #[Test]
    public function accountWithoutRoleShowsDash(): void
    {
        $admin = $this->admin();
        $account = User::factory()->create();

        $html = Livewire::actingAs($admin)->test(UserTable::class)->html();

        $this->assertMatchesRegularExpression('/>\s*—\s*</', $this->rowOf($html, $account));
    }

    #[Test]
    public function softDeletedAccountsAreNotListed(): void
    {
        $admin = $this->admin();
        $deleted = User::factory()->create(['name' => 'Gelöschtes Konto']);
        $deleted->deleteOrFail();

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->assertDontSee('Gelöschtes Konto');
    }

    #[Test]
    public function pendingFilterShowsOnlyUnapprovedAccounts(): void
    {
        $admin = $this->admin();
        User::factory()->unapproved()->create(['name' => 'Wartendes Konto']);
        User::factory()->create(['name' => 'Freigeschaltetes Konto']);

        $component = Livewire::actingAs($admin)->test(UserTable::class);
        $component->assertSee('Wartendes Konto');
        $component->assertSee('Freigeschaltetes Konto');

        $component->set('pending', true);

        $component->assertSee('Wartendes Konto');
        $component->assertDontSee('Freigeschaltetes Konto');
    }

    /**
     * Der Link aus der Mail an die Freischaltenden setzt den Filter über die URL.
     */
    #[Test]
    public function pendingFilterCanBeSetViaUrl(): void
    {
        $admin = $this->admin();
        User::factory()->unapproved()->create(['name' => 'Wartendes Konto']);
        User::factory()->create(['name' => 'Freigeschaltetes Konto']);

        $response = $this->actingAs($admin)->get(route('admin.users', ['pending' => 1]));

        $response->assertOk();
        $response->assertSee('Wartendes Konto');
        $response->assertDontSee('Freigeschaltetes Konto');
    }

    #[Test]
    public function pendingFilterWithoutMatchesShowsMessage(): void
    {
        $component = Livewire::actingAs($this->admin())->test(UserTable::class);
        $component->assertDontSee(__('app.users_none_pending'));

        $component->set('pending', true);

        $component->assertSee(__('app.users_none_pending'));
    }

    #[Test]
    public function listIsPaginatedInNameOrder(): void
    {
        $admin = $this->admin(['name' => 'Admin']);

        for ($i = 30; $i >= 1; $i--) {
            User::factory()->create(['name' => sprintf('Konto %02d', $i)]);
        }

        $component = Livewire::actingAs($admin)->test(UserTable::class);
        $component->assertSeeInOrder(['Admin', 'Konto 01', 'Konto 24']);
        $component->assertDontSee('Konto 25');

        $component->call('gotoPage', 2);
        $component->assertSeeInOrder(['Konto 25', 'Konto 30']);
        $component->assertDontSee('Konto 24');
    }

    /**
     * Die gefilterte Liste hat auch eine zweite Seite. Ohne Rücksprung bliebe man auf ihr.
     */
    #[Test]
    public function changingFilterResetsToFirstPage(): void
    {
        $admin = $this->admin();
        User::factory()->unapproved()->count(30)->create();

        $component = Livewire::actingAs($admin)->test(UserTable::class);
        $component->call('gotoPage', 2);
        $component->assertSet('paginators.page', 2);

        $component->set('pending', true);

        $component->assertSet('paginators.page', 1);
    }

    /**
     * Etwa über einen alten Link. Sonst stünde auf der leeren Seite, dass kein Konto wartet.
     */
    #[Test]
    public function pageBeyondTheLastShowsTheLastPage(): void
    {
        $admin = $this->admin(['name' => 'Admin']);

        for ($i = 30; $i >= 1; $i--) {
            User::factory()->create(['name' => sprintf('Konto %02d', $i)]);
        }

        Livewire::withQueryParams(['page' => 99]);
        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->assertSet('paginators.page', 2)
            ->assertSeeInOrder(['Konto 25', 'Konto 30'])
            ->assertDontSee(__('app.users_none_pending'));
    }

    /**
     * Nachgeladen wird nur hinter der letzten Seite, nicht schon auf ihr.
     */
    #[Test]
    public function lastPageIsLoadedOnce(): void
    {
        $admin = $this->admin();
        User::factory()->count(30)->create();
        // Der erste Durchlauf füllt den Rechte-Cache und lädt die Rollen des Admins.
        $this->queriesForRendering($admin);

        $this->assertSame($this->queriesForRendering($admin), $this->queriesForRendering($admin, 2));
    }

    /**
     * Rollen kommen per Eager Loading. Ein Zugriff je Zeile zeigte sich als wachsende Zahl an Queries.
     */
    #[Test]
    public function queryCountDoesNotGrowWithRows(): void
    {
        $admin = $this->admin();
        // Der erste Durchlauf füllt den Rechte-Cache und lädt die Rollen des Admins.
        $this->queriesForRendering($admin);

        $few = $this->queriesForRendering($admin);

        foreach (User::factory()->count(10)->create() as $account) {
            $account->assignRole(RoleName::MEMBER->value);
        }

        $this->assertSame($few, $this->queriesForRendering($admin));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Activity::query()->delete();
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function admin(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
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

    private function rowOf(string $html, User $user): string
    {
        $matched = preg_match('/wire:key="user-' . $user->id . '".*?<\/tr>/s', $html, $matches);
        $this->assertSame(1, $matched, 'Keine Zeile für das Konto gefunden.');

        return $matches[0];
    }

    /**
     * Bestätigt und freigeschaltet, in der Reihenfolge der Spalten.
     *
     * @return list<string>
     */
    private function statesOf(string $row): array
    {
        $yes = preg_quote(__('app.users_yes'), '/');
        $no = preg_quote(__('app.users_no'), '/');
        preg_match_all('/>(' . $yes . '|' . $no . ')</', $row, $matches);

        return array_map(
            static fn (string $state): string => $state === __('app.users_yes') ? 'yes' : 'no',
            $matches[1],
        );
    }

    private function queriesForRendering(User $admin, int $page = 1): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::withQueryParams(['page' => $page]);
        Livewire::actingAs($admin)->test(UserTable::class)->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
