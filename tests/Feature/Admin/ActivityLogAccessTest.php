<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ActivityEvent;
use App\Livewire\Admin\ActivityLogTable;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Activitylog\Facades\Activity as ActivityFacade;
use Tests\TestCase;

final class ActivityLogAccessTest extends TestCase
{
    use RefreshDatabase;

    private const string ACTIVITY_LOG_URL = '/admin/activity-log';
    private const string ACTOR_NAME = 'Acting Admin';
    private const string SUBJECT_RENAMED = 'Subject Renamed';
    private const string RENAMED_PREFIX = 'Renamed ';

    #[Test]
    public function guestsAreRedirectedToLogin(): void
    {
        $response = $this->get(self::ACTIVITY_LOG_URL);

        $response->assertRedirect('/login');
    }

    #[Test]
    public function authenticatedUserWithoutPermissionIsForbidden(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(self::ACTIVITY_LOG_URL);

        $response->assertForbidden();
    }

    #[Test]
    public function authenticatedUserWithPermissionCanAccess(): void
    {
        $user = $this->makeAuditor();

        $response = $this->actingAs($user)->get(self::ACTIVITY_LOG_URL);

        $response->assertOk();
    }

    /**
     * Vor der Konsolidierung brach die Route-`can:`-
     * Middleware den Request vor dem Mount ab — der abgelehnte Navigations-
     * Zugriff blieb un-auditiert. Jetzt loggt `mount()` den Denial, und zwar
     * genau einmal (mount läuft pro Seiten-Render einmal → kein Doppel-Log).
     */
    #[Test]
    public function routeLevelDenialIsLoggedExactlyOnce(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(self::ACTIVITY_LOG_URL)->assertForbidden();

        $this->assertSame(
            1,
            Activity::query()
                ->where('log_name', 'security')
                ->where('event', 'authorization_denied')
                ->count(),
            'Der abgelehnte Route-Zugriff muss genau einen authorization_denied-Eintrag schreiben.',
        );

        $entry = Activity::query()
            ->where('log_name', 'security')
            ->where('event', 'authorization_denied')
            ->firstOrFail();

        $this->assertSame($user->getKey(), $entry->causer_id);
        $properties = $entry->properties?->toArray() ?? [];
        $this->assertSame('activity-log.view', $properties['ability'] ?? null);
    }

    /**
     * Discoverability-Schutz: Der Activity-Log-Bereich ist nur sinnvoll
     * nutzbar, wenn Admins den Einsprung-Link in der Hauptnavigation sehen.
     * Fehlt der Link, wird das Feature still „versteckt" (URL nur per
     * Bookmark erreichbar).
     */
    #[Test]
    public function navigationLinkIsVisibleForUsersWithPermission(): void
    {
        $admin = $this->makeAuditor();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee(route('admin.activity-log'));
    }

    /**
     * Negativ-Komplement: User ohne `activity-log.view`-Permission dürfen
     * den Link nicht sehen — sonst landeten sie beim Klick auf einer 403.
     */
    #[Test]
    public function navigationLinkIsHiddenForUsersWithoutPermission(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee(route('admin.activity-log'));
    }

    /**
     * Defense-in-depth: Wird die Komponente direkt gemountet (z. B. weil sie
     * jemals außerhalb der `/admin/activity-log`-Route eingebettet wird), muss
     * der eigene `authorize()`-Aufruf in `mount()` greifen — auch dann, wenn
     * die umgebende Route die Permission nicht prüft.
     */
    #[Test]
    public function mountingComponentWithoutPermissionIsForbidden(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(ActivityLogTable::class)
            ->assertForbidden();
    }

    #[Test]
    public function mountingComponentAsGuestIsForbidden(): void
    {
        Livewire::test(ActivityLogTable::class)
            ->assertForbidden();
    }

    /**
     * Folge-Requests laufen ohne erneuten `mount()` — ohne Re-Check in
     * `hydrate()` überlebte eine bereits geöffnete Admin-Seite den
     * Permission-Entzug bis zum Page-Reload. Der Wire-Call muss abgelehnt
     * werden, bevor die Aktion Properties in den State lädt, und der Versuch
     * muss wie der abgelehnte Erst-Zugriff auditiert werden.
     */
    #[Test]
    public function actionAfterPermissionRevocationIsForbiddenAndAudited(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('with-props')
            ->withProperties(['key' => 'value'])
            ->event('demo')
            ->log('Eintrag mit Properties');

        $activity = Activity::query()
            ->where('log_name', 'with-props')
            ->latest('id')
            ->firstOrFail();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->assertOk();

        $admin->revokePermissionTo('activity-log.view');

        $component->call('showProperties', $activity->id);
        $component->assertForbidden();
        $component->assertSet('showPropertiesModal', false);
        $component->assertSet('selectedProperties', null);

        $entry = Activity::query()
            ->where('log_name', 'security')
            ->where('event', 'authorization_denied')
            ->firstOrFail();

        $this->assertSame($admin->getKey(), $entry->causer_id);
        $properties = $entry->properties?->toArray() ?? [];
        $this->assertSame('activity-log.view', $properties['ability'] ?? null);
    }

    /**
     * Der Entzug muss auch die `render()`-Pfade schließen: Filter-Updates
     * (stellvertretend für Sortierung/Pagination) laden bei jedem Wire-Request
     * frische Zeilen — nicht nur das Properties-Modal.
     */
    #[Test]
    public function filterUpdateAfterPermissionRevocationIsForbidden(): void
    {
        $admin = $this->makeAuditor();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->assertOk();

        $admin->revokePermissionTo('activity-log.view');

        $component->set('filters.channel', 'auth');
        $component->assertForbidden();
    }

    #[Test]
    public function componentRendersExistingActivityEntries(): void
    {
        $user = $this->makeAuditor();

        ActivityFacade::useLog('test')
            ->event('demo')
            ->log('Ein Testeintrag');

        $activity = Activity::query()
            ->where('log_name', 'test')
            ->latest('id')
            ->firstOrFail();

        Livewire::actingAs($user)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee($activity->description);
    }

    /**
     * Die Beschreibung wird read-time aus dem `event`-Code aufgelöst: bei einem
     * bekannten Code zeigt das UI die (aktuelle, lokalisierte) Enum-Beschreibung.
     * Der an `log()` übergebene String wird nicht persistiert und nie gezeigt.
     */
    #[Test]
    public function renderedDescriptionIsResolvedFromEventCode(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('auth')
            ->event(ActivityEvent::LOGIN_FAILED->value)
            ->log('VERALTETE EINGEFRORENE BESCHREIBUNG');

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee(ActivityEvent::LOGIN_FAILED->description())
            ->assertDontSee('VERALTETE EINGEFRORENE BESCHREIBUNG');
    }

    /**
     * Gegenstück: für einen zurückgezogenen Event-Code ohne Enum-Case fällt die
     * Anzeige auf den rohen `event`-Code zurück — die `description`-Spalte gibt es
     * nicht mehr. Der `log()`-String wird nicht persistiert und nie gezeigt.
     */
    #[Test]
    public function renderedDescriptionFallsBackToRawEventCodeForUnknownEvent(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('auth')
            ->event('retired_event_code')
            ->log('Nicht gespeicherter Text');

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee('retired_event_code')
            ->assertDontSee('Nicht gespeicherter Text');
    }

    #[Test]
    public function renderedTableShowsCauserAndSubjectNamesInsteadOfFqcn(): void
    {
        $actor = User::factory()->create(['name' => self::ACTOR_NAME]);
        $subject = User::factory()->create(['name' => 'Subject User']);

        $this->actingAs($actor);
        $subject->updateOrFail(['name' => self::SUBJECT_RENAMED]);

        $admin = $this->makeAuditor();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee(self::ACTOR_NAME)
            ->assertSee(self::SUBJECT_RENAMED);
    }

    /**
     * Regression-Schutz für die Refaktorierung weg von rohen FQCN im UI:
     * Im gerenderten Table dürfen weder `App\Models\User` noch
     * `App\Models\PasskeyCredential` (oder andere App-Models) als sichtbare
     * Zeichenkette auftauchen — stattdessen wird der echte `name` des Subjects/
     * Causers oder das übersetzte Fallback-Label gezeigt.
     */
    #[Test]
    public function renderedTableContainsNoFqcn(): void
    {
        $actor = User::factory()->create(['name' => self::ACTOR_NAME]);
        $subject = User::factory()->create(['name' => 'Subject User']);

        $this->actingAs($actor);
        $subject->updateOrFail(['name' => self::SUBJECT_RENAMED]);

        $admin = $this->makeAuditor();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertDontSee('App\\Models\\User')
            ->assertDontSee('App\\Models\\PasskeyCredential');
    }

    /**
     * Wird der Subject-Datensatz nach Erstellung eines Activity-Eintrags
     * gelöscht (hier: soft-deleted, was die `morphTo`-Relation durch den
     * SoftDeletes-Scope auf `null` fallen lässt), zeigt das UI das übersetzte
     * Fallback-Label (`activity_log_deleted_record`) statt eines leeren oder
     * FQCN-haltigen Werts.
     */
    #[Test]
    public function renderedTableShowsTranslatedFallbackForDeletedSubject(): void
    {
        $actor = User::factory()->create(['name' => self::ACTOR_NAME]);
        $subject = User::factory()->create(['name' => 'Soon Deleted']);

        $this->actingAs($actor);
        $subject->updateOrFail(['name' => 'Final Name']);
        $subject->deleteOrFail();

        $admin = $this->makeAuditor();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee(__('app.activity_log_deleted_record', [
                'type' => __('app.morph_user'),
            ]));
    }

    /**
     * Schützt die im PHPDoc von `ActivityLogTable::loadActivities()` festgehaltene
     * Performance-Charakteristik (1 Pagination + je 1 Query pro distinct Morph-Typ
     * für `subject` und `causer`, kein N+1).
     *
     * Setup: Eine volle Page mit gemischten Subject-Typen (User + Passkey) und
     * mindestens einem User-Causer. Erwarteter Query-Bedarf für das eigentliche
     * Laden: 1 Pagination-Count + 1 Pagination-Select + 1× User-Subjects +
     * 1× Passkey-Subjects + 1× User-Causer = 5. Plus Authentifizierungs-/
     * Permission-Lookups durch Livewire & Spatie.
     *
     * Die Schwelle (12) ist bewusst großzügig — kleinere Schwankungen durch
     * Framework-/Spatie-Updates sollen den Test nicht aufschrecken; ein echtes
     * N+1 (z. B. eine Query pro Row) würde die Schwelle dagegen weit reißen.
     */
    #[Test]
    public function renderingPageStaysWithinQueryBudget(): void
    {
        $admin = $this->makeAuditor();
        $actor = User::factory()->create();

        // Eine Mischung aus User- und Passkey-Subjects sowie einem Causer-User —
        // damit die Page wirklich mehrere distinct Morph-Typen enthält.
        $this->actingAs($actor);

        for ($i = 0; $i < 5; $i++) {
            $subject = User::factory()->create();
            $subject->updateOrFail(['name' => self::RENAMED_PREFIX . $i]);
        }

        for ($i = 0; $i < 5; $i++) {
            PasskeyCredential::factory()->create();
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(
            12,
            $queryCount,
            "Die Activity-Log-Page sollte ≤ 12 Queries auslösen, hat aber {$queryCount} ausgelöst. "
            . 'Das deutet auf ein N+1 (z. B. fehlendes Eager-Loading) oder eine '
            . 'lazy geladene Relation im Blade-Template hin.',
        );
    }

    /**
     * Properties-Spalte: Eine Activity **mit** und eine **ohne** Properties
     * stehen in der Tabelle. Der Klick-Handler `showProperties(<id>)` als
     * eindeutiger HTML-Marker darf nur für die Activity mit Properties
     * gerendert werden — die Activity ohne Properties bekommt stattdessen
     * das Dash-Fallback (also keinen `showProperties`-Wire-Call).
     */
    #[Test]
    public function propertiesColumnShowsIconOnlyForActivitiesWithProperties(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('with-props')
            ->withProperties(['key' => 'value'])
            ->event('demo')
            ->log('Eintrag mit Properties');

        $withProps = Activity::query()
            ->where('log_name', 'with-props')
            ->latest('id')
            ->firstOrFail();

        ActivityFacade::useLog('without-props')
            ->event('demo')
            ->log('Eintrag ohne Properties');

        $withoutProps = Activity::query()
            ->where('log_name', 'without-props')
            ->latest('id')
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk()
            ->assertSee(__('app.activity_log_properties'))
            ->assertSeeHtml('showProperties(' . $withProps->id . ')')
            ->assertDontSeeHtml('showProperties(' . $withoutProps->id . ')');
    }

    /**
     * Aktion `showProperties`: Setzt den Modal-Sichtbarkeits-Flag und liefert
     * die Properties als Pretty-JSON, sodass das Modal-Template sie als
     * `<pre>`-Block darstellen kann. Anschließend setzt `closeProperties`
     * den State sauber zurück.
     */
    #[Test]
    public function showPropertiesOpensModalAndClosePropertiesResetsIt(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('with-props')
            ->withProperties(['attributes' => ['name' => 'Neuer Name']])
            ->event('updated')
            ->log('Eintrag aktualisiert');

        $activity = Activity::query()
            ->where('log_name', 'with-props')
            ->latest('id')
            ->firstOrFail();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);

        $component->assertSet('showPropertiesModal', false);
        $component->assertSet('selectedProperties', null);

        $component->call('showProperties', $activity->id);
        $component->assertSet('showPropertiesModal', true);

        $selectedProperties = $component->get('selectedProperties');
        $this->assertIsString($selectedProperties);
        $this->assertStringContainsString('Neuer Name', $selectedProperties);
        $this->assertStringContainsString(
            "\n",
            $selectedProperties,
            'JSON sollte Pretty-printed sein (Zeilenumbrüche enthalten).',
        );

        $component->call('closeProperties');
        $component->assertSet('showPropertiesModal', false);
        $component->assertSet('selectedProperties', null);
    }

    /**
     * Defense-in-Depth: `showProperties` für eine Activity **ohne** Properties
     * ist ein No-Op — Modal bleibt zu, kein verwirrender leerer Dialog. Schützt
     * den Pfad, falls jemand den Wire-Call manipuliert oder das Icon
     * versehentlich für leere Properties gerendert würde.
     */
    #[Test]
    public function showPropertiesIsNoOpForActivityWithoutProperties(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('empty')
            ->event('demo')
            ->log('Eintrag ohne Properties');

        $activity = Activity::query()
            ->where('log_name', 'empty')
            ->latest('id')
            ->firstOrFail();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->call('showProperties', $activity->id);
        $component->assertSet('showPropertiesModal', false);
        $component->assertSet('selectedProperties', null);
    }

    /**
     * `showProperties` für eine **nicht-existierende** Activity ist ebenfalls
     * ein No-Op (kein 404, kein Fehler, Modal bleibt zu) — verhindert dass
     * eine manipulierte Wire-Call-ID die UI kaputt macht.
     */
    #[Test]
    public function showPropertiesIsNoOpForUnknownActivityId(): void
    {
        $admin = $this->makeAuditor();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->call('showProperties', 999_999);
        $component->assertSet('showPropertiesModal', false);
        $component->assertSet('selectedProperties', null);
    }

    /**
     * Erfolgreicher Lese-Zugriff aufs Activity-Log ist selbst dokumentations-
     * pflichtig (DSGVO Art. 5(2)/32): das Log bündelt personenbezogene Daten
     * aller Mitglieder. Der Eintrag landet im `security`-Channel mit
     * benanntem Causer (anders als `authorization_denied` ist der Akteur hier
     * zwingend zu identifizieren).
     */
    #[Test]
    public function successfulAccessIsLogged(): void
    {
        $admin = $this->makeAuditor();

        Livewire::actingAs($admin)
            ->test(ActivityLogTable::class)
            ->assertOk();

        $entry = $this->latestActivityLogViewed();

        $this->assertNotNull($entry, 'Erlaubter Zugriff muss einen activity_log_viewed-Eintrag schreiben.');
        $this->assertSame($admin->getKey(), $entry->causer_id);
        $this->assertSame($admin->getMorphClass(), $entry->causer_type);
        $this->assertSame(__('app.activity_activity_log_viewed'), $entry->description);
    }

    /**
     * Sichert die „1 Eintrag pro Mount"-Entscheidung ab: `mount()` läuft pro
     * Livewire-Lebenszyklus genau einmal — Pagination/Re-Render dürfen keinen
     * zusätzlichen Zugriffs-Eintrag erzeugen, sonst flutete jedes Blättern das Log.
     */
    #[Test]
    public function paginationDoesNotMultiplyAccessLog(): void
    {
        $admin = $this->makeAuditor();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->assertOk();
        $component->call('gotoPage', 2);
        $component->call('gotoPage', 1);

        $this->assertSame(
            1,
            Activity::query()
                ->where('log_name', 'security')
                ->where('event', 'activity_log_viewed')
                ->count(),
            'Pagination/Re-Render darf keinen zusätzlichen Eintrag erzeugen — mount() läuft nur einmal.',
        );
    }

    /**
     * Das Pagination-Control steht jetzt sowohl oberhalb als auch unterhalb der
     * Tabelle. Jede Instanz bringt Livewires eingebaute Treffer-Info
     * ("Showing X to Y of Z results") mit.
     */
    #[Test]
    public function paginationControlAppearsAboveAndBelowTheTable(): void
    {
        $admin = $this->makeAuditor();
        $this->seedMoreThanOnePage();

        $component = Livewire::actingAs($admin)
            ->test(ActivityLogTable::class);
        $component->assertOk();

        $html = $component->html();

        $this->assertSame(
            2,
            substr_count($html, 'aria-label="Pagination Navigation"'),
            'Das Pagination-Control muss oberhalb UND unterhalb der Tabelle stehen.',
        );
        $this->assertSame(
            2,
            substr_count($html, 'Showing'),
            'Die eingebaute Treffer-Info muss bei beiden Pagination-Instanzen erscheinen.',
        );
    }

    /**
     * Die Paginationsansicht liegt publiziert unter `resources/views/vendor/livewire` und zeichnet
     * den Fokus über die geteilte Utility. Löst Livewire wieder auf seine mitgelieferte Fassung auf,
     * steht hier die ausgeschriebene Klassenliste — die Guards unter `tests/Unit/Views` lesen nur
     * Dateien und würden den Wechsel nicht bemerken.
     */
    #[Test]
    public function paginationRendersThePublishedView(): void
    {
        $admin = $this->makeAuditor();
        $this->seedMoreThanOnePage();

        $component = Livewire::actingAs($admin)
            ->test(ActivityLogTable::class);
        $component->assertOk();

        $this->assertMatchesRegularExpression(
            '/dusk="nextPage\.after"[^>]*focus-ring/',
            $component->html(),
            'Der Blätter-Button muss den Fokus über die geteilte Utility zeichnen.',
        );
    }

    /**
     * Die Zeitpunkt-Spalte ist sortierbar: `sortByCreatedAt` toggelt zwischen
     * `desc` (Default, neueste zuerst) und `asc` und dreht damit die Reihenfolge
     * der Rows im DOM. Der Richtungswechsel springt zudem zurück auf Seite 1.
     *
     * Die beiden Marker werden über `travelTo()` auf distinkte Zeitpunkte gesetzt,
     * damit die erwartete Reihenfolge nicht von Sekunden-genauer Insert-Reihenfolge
     * abhängt.
     */
    #[Test]
    public function createdAtColumnIsSortableAndTogglesDirection(): void
    {
        $admin = $this->makeAuditor();

        $this->travelTo(Carbon::parse('2026-01-01 10:00:00'), function (): void {
            ActivityFacade::useLog('sort')->event('sort_alt')->log('');
        });
        $this->travelTo(Carbon::parse('2026-01-02 10:00:00'), function (): void {
            ActivityFacade::useLog('sort')->event('sort_neu')->log('');
        });

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->assertOk();
        $component->assertSee('sort_alt');
        $component->assertSee('sort_neu');

        // Default desc: neuester Eintrag steht im DOM vor dem ältesten.
        $component->assertSet('sortDirection', 'desc');
        $descHtml = $component->html();
        $this->assertLessThan(
            strpos($descHtml, 'sort_alt'),
            strpos($descHtml, 'sort_neu'),
            'Bei desc muss der neueste Eintrag oberhalb des ältesten stehen.',
        );

        // Toggle → asc: Reihenfolge dreht sich um.
        $component->call('sortByCreatedAt');
        $component->assertSet('sortDirection', 'asc');
        $ascHtml = $component->html();
        $this->assertLessThan(
            strpos($ascHtml, 'sort_neu'),
            strpos($ascHtml, 'sort_alt'),
            'Bei asc muss der älteste Eintrag oberhalb des neuesten stehen.',
        );

        // Richtungswechsel springt zurück auf Seite 1.
        $component->call('gotoPage', 2);
        $component->assertSet('paginators.page', 2);
        $component->call('sortByCreatedAt');
        $component->assertSet('paginators.page', 1);
    }

    #[Test]
    public function filterByChannelLimitsResults(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('auth')->event('marker_auth')->log('');
        ActivityFacade::useLog('user')->event('marker_user')->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.channel', 'auth');

        $component->assertSee('marker_auth');
        $component->assertDontSee('marker_user');
    }

    #[Test]
    public function filterByEventLimitsResults(): void
    {
        $admin = $this->makeAuditor();

        // Bewusst Nicht-Enum-Codes: die Beschreibung wird read-time aus dem
        // event-Code abgeleitet und fällt für unbekannte Codes auf den rohen
        // Code zurück — so bleibt der Marker eindeutig der Zeile zuordenbar
        // (Enum-Codes zeigten die Beschreibung, die zugleich im Event-Filter-
        // Dropdown steht).
        ActivityFacade::useLog('auth')->event('marker_event_a')->log('');
        ActivityFacade::useLog('auth')->event('marker_event_b')->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.event', 'marker_event_a');

        $component->assertSee('marker_event_a');
        $component->assertDontSee('marker_event_b');
    }

    /**
     * Zeitpunkt-Range: `von`/`bis` sind beide tag-inklusiv. Drei Einträge in
     * unterschiedlichen Monaten (via `travelTo`), das Fenster Februar–April
     * lässt nur den März-Eintrag durch.
     */
    #[Test]
    public function filterByDateRangeLimitsResults(): void
    {
        $admin = $this->makeAuditor();

        $this->travelTo(Carbon::parse('2026-01-15 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('range_jan')->log('');
        });
        $this->travelTo(Carbon::parse('2026-03-15 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('range_mar')->log('');
        });
        $this->travelTo(Carbon::parse('2026-05-15 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('range_mai')->log('');
        });

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', '2026-02-01');
        $component->set('filters.dateTo', '2026-04-01');

        $component->assertSee('range_mar');
        $component->assertDontSee('range_jan');
        $component->assertDontSee('range_mai');
    }

    /**
     * Off-by-one-Regression: `created_at` liegt in UTC vor, gefiltert wird aber
     * nach Kalendertagen der Anzeige-Zeitzone. Die Datasets decken beide
     * Zonen-Offsets (Sommer +2, Winter +1) und die inklusiven Tagesgrenzen ab;
     * der alte `whereDate` auf dem UTC-Datumsteil verhielt sich an der lokalen
     * Mitternacht jeweils umgekehrt.
     */
    #[Test]
    #[DataProvider('displayTimezoneBoundaryProvider')]
    public function dateFilterUsesDisplayTimezoneBoundaries(
        string $createdAtUtc,
        string $filterField,
        string $filterValue,
        bool $shouldSee,
    ): void {
        $admin = $this->makeAuditor();

        $this->travelTo(Carbon::parse($createdAtUtc, 'UTC'), function (): void {
            ActivityFacade::useLog('test')->event('grenzfall')->log('');
        });

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set($filterField, $filterValue);

        if ($shouldSee) {
            $component->assertSee('grenzfall');
        } else {
            $component->assertDontSee('grenzfall');
        }
    }

    /**
     * Causer-Namenssuche über die polymorphe `causer`-Relation
     * (`whereHasMorph`): findet Einträge anhand des Verursacher-Namens, nicht
     * über einen FQCN-/ID-Vergleich.
     */
    #[Test]
    public function filterByCauserNameSearchesAcrossMorph(): void
    {
        $admin = $this->makeAuditor();

        $causer = User::factory()->create(['name' => 'Gesuchter Verursacher']);
        $other = User::factory()->create(['name' => 'Irrelevanter Verursacher']);

        ActivityFacade::useLog('test')->event('demo')->causedBy($causer)->log('Tat des Gesuchten');
        ActivityFacade::useLog('test')->event('demo')->causedBy($other)->log('Tat des Anderen');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', 'Gesuchter');

        $component->assertSee('Gesuchter Verursacher');
        $component->assertDontSee('Irrelevanter Verursacher');
    }

    /**
     * Subject-Namenssuche über die polymorphe `subject`-Relation
     * (`whereHasMorph`) — Gegenstück zum Causer-Filter.
     */
    #[Test]
    public function filterBySubjectNameSearchesAcrossMorph(): void
    {
        $admin = $this->makeAuditor();

        $subject = User::factory()->create(['name' => 'Gesuchtes Subjekt']);
        $other = User::factory()->create(['name' => 'Irrelevantes Subjekt']);

        ActivityFacade::useLog('test')->event('demo')->performedOn($subject)->log('Vorgang am Gesuchten');
        ActivityFacade::useLog('test')->event('demo')->performedOn($other)->log('Vorgang am Anderen');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.subject', 'Gesuchtes');

        $component->assertSee('Gesuchtes Subjekt');
        $component->assertDontSee('Irrelevantes Subjekt');
    }

    /**
     * Wer sucht, tippt selten die Schreibweise des Namens nach, und Namen tragen
     * Umlaute. Von sich aus vergleicht PostgreSQL bei `like` exakt, SQLite
     * ignoriert die Schreibweise nur bei ASCII.
     */
    #[Test]
    #[DataProvider('nameInOtherCaseProvider')]
    public function nameFilterIgnoresCase(string $name, string $term): void
    {
        $admin = $this->makeAuditor();

        $causer = User::factory()->create(['name' => $name]);
        ActivityFacade::useLog('test')->event('treffer_schreibweise')->causedBy($causer)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', $term);

        $component->assertSee('treffer_schreibweise');
    }

    /**
     * Regression: `%`/`_` im Suchbegriff sind LIKE-Wildcards und müssen als
     * Literale behandelt werden — sonst träfe `?causer=%` jede Zeile. SQLite
     * hat kein Default-Escape-Zeichen, daher die explizite ESCAPE-Klausel.
     */
    #[Test]
    public function nameFilterTreatsLikeWildcardsAsLiterals(): void
    {
        $admin = $this->makeAuditor();

        $match = User::factory()->create(['name' => '100%']);
        $miss = User::factory()->create(['name' => 'Alice']);

        ActivityFacade::useLog('test')->event('treffer_percent')->causedBy($match)->log('');
        ActivityFacade::useLog('test')->event('treffer_alice')->causedBy($miss)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', '%');

        $component->assertSee('treffer_percent');
        $component->assertDontSee('treffer_alice');
    }

    /**
     * Ergänzung zu `%`: Auch `_` (genau ein Zeichen) muss als Literal gelten —
     * sonst träfe die Suche nach `a_b` auch `axb`.
     */
    #[Test]
    public function nameFilterTreatsUnderscoreAsLiteral(): void
    {
        $admin = $this->makeAuditor();

        $match = User::factory()->create(['name' => 'a_b']);
        $miss = User::factory()->create(['name' => 'axb']);

        ActivityFacade::useLog('test')->event('treffer_underscore')->causedBy($match)->log('');
        ActivityFacade::useLog('test')->event('treffer_axb')->causedBy($miss)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', 'a_b');

        $component->assertSee('treffer_underscore');
        $component->assertDontSee('treffer_axb');
    }

    /**
     * Das Escape-Zeichen selbst muss escapt werden: Ein `\` im Suchbegriff darf
     * weder die ESCAPE-Klausel kapern noch (mangels Folge-Wildcard) eine
     * ungültige Escape-Sequenz erzeugen. `a\b` trifft nur `a\b`, nicht `axb`.
     */
    #[Test]
    public function nameFilterTreatsBackslashAsLiteral(): void
    {
        $admin = $this->makeAuditor();

        $match = User::factory()->create(['name' => 'a\\b']);
        $miss = User::factory()->create(['name' => 'axb']);

        ActivityFacade::useLog('test')->event('treffer_backslash')->causedBy($match)->log('');
        ActivityFacade::useLog('test')->event('treffer_axb_bs')->causedBy($miss)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', 'a\\b');

        $component->assertSee('treffer_backslash');
        $component->assertDontSee('treffer_axb_bs');
    }

    /**
     * Leere Datumsfelder sind der Normalzustand. Gälten sie als ungültig, stünde
     * bei jedem Aufruf unter beiden Feldern eine Fehlermeldung.
     */
    #[Test]
    public function emptyDateFiltersAreNotRejected(): void
    {
        $component = Livewire::actingAs($this->makeAuditor())->test(ActivityLogTable::class);

        $component->assertHasNoErrors();
    }

    /**
     * Regression: Datumsfilter kommen via `#[Url]` auch als roher Query-String
     * (`?from=garbage`) und umgehen den `type="date"`-Constraint. Ein ungültiger
     * Wert wird als Fehler gemeldet und der Filter übersprungen — die Zeile
     * bleibt sichtbar, statt dass ein Unsinns-`whereDate` alles ausblendet.
     */
    #[Test]
    public function invalidDateFromIsRejectedAndFilterSkipped(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_from_invalid')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', 'garbage');

        $component->assertHasErrors(['filters.dateFrom' => __('app.activity_log_filter_date_invalid')]);
        $component->assertSee('treffer_from_invalid');
    }

    /**
     * Wie der Von-Fall, aber für die Bis-Grenze — fängt eine Implementierung ab,
     * die nur `filters.dateFrom` prüft.
     */
    #[Test]
    public function invalidDateToIsRejectedAndFilterSkipped(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_to_invalid')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateTo', '2026-13-40');

        $component->assertHasErrors(['filters.dateTo' => __('app.activity_log_filter_date_invalid')]);
        $component->assertSee('treffer_to_invalid');
    }

    /**
     * Regression: Der String `'0'` ist in PHP falsy und rutscht — anders als
     * `'garbage'` — als scheinbar leerer Wert durch die `nullable`-Prüfung,
     * wird danach aber wie ein echter Datumswert behandelt. Er muss regulär am
     * Format scheitern und den Filter überspringen, statt `Carbon::parse('0')`
     * im Render-Pfad eine ungefangene Exception (HTTP 500) werfen zu lassen.
     */
    #[Test]
    public function falsyZeroDateFromIsRejectedAndFilterSkipped(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_from_zero')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', '0');

        $component->assertHasErrors(['filters.dateFrom' => __('app.activity_log_filter_date_invalid')]);
        $component->assertSee('treffer_from_zero');
    }

    /**
     * Wie der Von-Fall, aber für die Bis-Grenze — sie hat ihre eigene
     * Falsy-Prüfung, die ein Fix nur an der Von-Grenze nicht mit abdeckt.
     */
    #[Test]
    public function falsyZeroDateToIsRejectedAndFilterSkipped(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_to_zero')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateTo', '0');

        $component->assertHasErrors(['filters.dateTo' => __('app.activity_log_filter_date_invalid')]);
        $component->assertSee('treffer_to_zero');
    }

    /**
     * Ein Bis-Datum vor dem Von-Datum ist widersprüchlich: Der Fehler hängt an
     * `Bis`, nur diese Grenze wird übersprungen; das gültige `Von` greift weiter.
     */
    #[Test]
    public function dateRangeRejectsToBeforeFrom(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_range')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', '2000-01-02');
        $component->set('filters.dateTo', '2000-01-01');

        $component->assertHasErrors('filters.dateTo');
        $component->assertHasNoErrors('filters.dateFrom');
        $component->assertSee('treffer_range');
    }

    /**
     * Jede Grenze wird für sich geprüft und angewandt. Ein ungültiges Von darf
     * kein „Bis vor Von“ auslösen und das gültige Bis nicht aushebeln.
     */
    #[Test]
    public function invalidDateFromLeavesValidDateToApplied(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_to_only')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', 'garbage');
        $component->set('filters.dateTo', '2000-01-01');

        $component->assertHasErrors('filters.dateFrom');
        $component->assertHasNoErrors('filters.dateTo');
        $component->assertDontSee('treffer_to_only');
    }

    /**
     * Von = Bis ist der Weg, einen einzelnen Tag anzusehen, und kein
     * widersprüchlicher Bereich.
     */
    #[Test]
    public function sameDayRangeShowsExactlyThatDay(): void
    {
        $admin = $this->makeAuditor();

        $this->travelTo(Carbon::parse('2026-03-14 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('tag_davor')->log('');
        });
        $this->travelTo(Carbon::parse('2026-03-15 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('tag_selbst')->log('');
        });
        $this->travelTo(Carbon::parse('2026-03-16 09:00:00'), function (): void {
            ActivityFacade::useLog('test')->event('tag_danach')->log('');
        });

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', '2026-03-15');
        $component->set('filters.dateTo', '2026-03-15');

        $component->assertHasNoErrors();
        $component->assertSee('tag_selbst');
        $component->assertDontSee('tag_davor');
        $component->assertDontSee('tag_danach');
    }

    /**
     * Gegenprobe: Ein gültiges Datum wird angewandt. Eine in der Zukunft liegende
     * Von-Grenze filtert die heutigen Einträge fehlerfrei heraus.
     */
    #[Test]
    public function validDateFromIsApplied(): void
    {
        $admin = $this->makeAuditor();

        $user = User::factory()->create();
        ActivityFacade::useLog('test')->event('treffer_valid')->causedBy($user)->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.dateFrom', '2999-01-01');

        $component->assertHasNoErrors('filters.dateFrom');
        $component->assertDontSee('treffer_valid');
    }

    /**
     * Analog zum Sortier-Toggle muss jede Filter-Änderung (`updated`-Hook)
     * zurück auf Seite 1 springen, sonst bliebe der Cursor auf einer in der
     * gefilterten Treffermenge nicht mehr existierenden Seite stehen.
     */
    #[Test]
    public function changingFilterResetsToFirstPage(): void
    {
        $admin = $this->makeAuditor();
        $actor = User::factory()->create();
        $this->actingAs($actor);

        for ($i = 0; $i < 30; $i++) {
            $subject = User::factory()->create();
            $subject->updateOrFail(['name' => self::RENAMED_PREFIX . $i]);
        }

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->call('gotoPage', 2);
        $component->assertSet('paginators.page', 2);

        $component->set('filters.channel', 'user');
        $component->assertSet('paginators.page', 1);
    }

    #[Test]
    public function resetFiltersClearsAllFilters(): void
    {
        $admin = $this->makeAuditor();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.channel', 'auth');
        $component->set('filters.event', 'logout');
        $component->set('filters.causer', 'irgendwer');
        $component->set('filters.subject', 'irgendwas');
        $component->set('filters.dateFrom', '2026-01-01');
        $component->set('filters.dateTo', '2026-12-31');
        $component->call('gotoPage', 2);
        $component->assertSet('paginators.page', 2);

        $component->call('resetFilters');

        $component->assertSet('filters.channel', '');
        $component->assertSet('filters.event', '');
        $component->assertSet('filters.causer', '');
        $component->assertSet('filters.subject', '');
        $component->assertSet('filters.dateFrom', '');
        $component->assertSet('filters.dateTo', '');
        $component->assertSet('paginators.page', 1);
    }

    /**
     * Empty-State-Unterscheidung: Liefert ein aktiver Filter keine Treffer,
     * erscheint die „keine Treffer"-Meldung statt der „Log ist leer"-Meldung —
     * sonst wirkte ein zu eng gesetzter Filter wie ein leeres Log.
     */
    #[Test]
    public function emptyResultDueToFilterShowsNoMatchesMessage(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('test')->event('demo')->log('Irgendein Eintrag');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', 'Garantiert Kein Treffer XYZ');

        $component->assertSee(__('app.activity_log_no_matches'));
        $component->assertDontSee(__('app.activity_log_empty'));
    }

    /**
     * Über `#[Url]`/Client kann ein Filter-Key statt eines Strings ein
     * verschachteltes Array tragen (`?filters[causer][]=x`). Ohne Normalisierung
     * liefe das in `applyNameSearch(string $term)`/`where()` und bräche die
     * — ohnehin nur Admins zugängliche — Seite mit 500. Der Safeguard klemmt
     * Nicht-Strings auf '' und behandelt den Filter damit als inaktiv.
     */
    #[Test]
    public function nonStringFilterValueIsCoercedToInactive(): void
    {
        $admin = $this->makeAuditor();
        ActivityFacade::useLog('test')->event('safeguard_marker')->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters.causer', ['x']);

        $component->assertSee('safeguard_marker');
    }

    /**
     * Regression: Ein Wire-Update kann das ganze `filters`-Property durch ein
     * Array mit fehlenden Keys ersetzen (`{"filters": {"channel": "auth"}}`).
     * Ohne Wiederherstellung des Key-Sets brach `validateDateFilters()` beim
     * Zugriff auf `filters['dateFrom']` mit „Undefined array key" (HTTP 500).
     * `normalizeFilters()` ergänzt die fehlenden Keys jetzt als inaktiv; der
     * mitgelieferte Kanal-Filter greift dabei regulär.
     */
    #[Test]
    public function filtersReplacedWholesaleWithMissingKeysStillRenders(): void
    {
        $admin = $this->makeAuditor();

        ActivityFacade::useLog('auth')->event('marker_auth')->log('');
        ActivityFacade::useLog('user')->event('marker_user')->log('');

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->set('filters', ['channel' => 'auth']);

        $component->assertOk();
        $component->assertSee('marker_auth');
        $component->assertDontSee('marker_user');
    }

    /**
     * Die Filterleiste ist standardmäßig eingeklappt und startet nur dann
     * aufgeklappt, wenn bereits gefiltert wird — sonst zeigte ein geteilter oder
     * gebookmarkter #[Url]-Filter eine gefilterte Liste ohne sichtbaren Grund.
     * Geprüft wird der serverseitig gerenderte Alpine-Initialzustand (`x-data`);
     * das Ein-/Ausklappen selbst ist rein clientseitiges Alpine-Verhalten.
     */
    #[Test]
    public function filterPanelStartsCollapsedUnlessFiltersAreActive(): void
    {
        $admin = $this->makeAuditor();

        $component = Livewire::actingAs($admin)->test(ActivityLogTable::class);
        $component->assertSeeHtml('{ open: false }');

        $component->set('filters.channel', 'auth');
        $component->assertSeeHtml('{ open: true }');
    }

    /**
     * @return array<string, array{string, string, string, bool}>
     */
    public static function displayTimezoneBoundaryProvider(): array
    {
        return [
            'Sommer (+2), from=Folgetag: sichtbar' => ['2026-06-20 23:00:00', 'filters.dateFrom', '2026-06-21', true],
            'Sommer (+2), to=Vortag: ausgeblendet' => ['2026-06-20 23:00:00', 'filters.dateTo', '2026-06-20', false],
            'Winter (+1), from=Folgetag: sichtbar' => ['2026-12-20 23:30:00', 'filters.dateFrom', '2026-12-21', true],
            'Winter (+1), to=Vortag: ausgeblendet' => ['2026-12-20 23:30:00', 'filters.dateTo', '2026-12-20', false],
            'untere Grenze exakt: sichtbar' => ['2026-06-19 22:00:00', 'filters.dateFrom', '2026-06-20', true],
            'kurz vor unterer Grenze: ausgeblendet' => ['2026-06-19 21:59:59', 'filters.dateFrom', '2026-06-20', false],
            'obere Grenze exakt: sichtbar' => ['2026-06-20 21:59:59', 'filters.dateTo', '2026-06-20', true],
            'kurz nach oberer Grenze: ausgeblendet' => ['2026-06-20 22:00:00', 'filters.dateTo', '2026-06-20', false],
        ];
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function nameInOtherCaseProvider(): iterable
    {
        yield 'klein gesucht' => ['Gesuchter Verursacher', 'gesuchter'];
        yield 'groß gesucht' => ['gesuchter verursacher', 'GESUCHTER'];
        yield 'Umlaut klein gesucht' => ['Jürgen Özdemir', 'özdemir'];
        yield 'Umlaut groß gesucht' => ['jürgen özdemir', 'JÜRGEN'];
    }

    /**
     * Speist Rollen + Permissions aus dem produktiven `RoleSeeder` statt sie
     * inline anzulegen — wenn der Seeder später um eine Permission ergänzt
     * wird, sehen die Tests sie automatisch. Sonst entstünde Drift zwischen
     * Test-Setup und Production-State.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    private function makeAuditor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('activity-log.view');

        return $user;
    }

    /**
     * Livewire blendet das Pagination-Control bei nur einer Seite komplett aus; erst jenseits von
     * PER_PAGE (25) rendert es überhaupt.
     */
    private function seedMoreThanOnePage(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);

        for ($i = 0; $i < 30; $i++) {
            $subject = User::factory()->create();
            $subject->updateOrFail(['name' => self::RENAMED_PREFIX . $i]);
        }
    }

    private function latestActivityLogViewed(): ?Activity
    {
        return Activity::query()
            ->where('log_name', 'security')
            ->where('event', 'activity_log_viewed')
            ->latest('id')
            ->first();
    }
}
