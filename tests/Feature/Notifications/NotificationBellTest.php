<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Livewire\NotificationBell;
use App\Models\DatabaseNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function navigationShowsTheBell(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['locale' => 'en'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Notifications"', false);
    }

    #[Test]
    public function counterCountsOnlyTheReadersUnreadNotifications(): void
    {
        $reader = User::factory()->create();
        $this->notification($reader);
        $this->notification($reader);
        $this->notification($reader, readAt: now());
        $this->notification(User::factory()->create());

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertViewHas('unreadCount', 2);
    }

    #[Test]
    public function listShowsTheTenNewestOfTheReaderNewestFirst(): void
    {
        $this->freezeSecond();
        $reader = User::factory()->create();
        $ids = [];

        for ($hoursAgo = 0; $hoursAgo <= 10; $hoursAgo++) {
            $ids[] = $this->notification($reader, createdAt: now()->subHours($hoursAgo));
        }

        $this->notification(User::factory()->create());

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertViewHas(
                'notifications',
                static fn (Collection $notifications): bool => $notifications->pluck('id')->all()
                    === array_slice($ids, 0, 10),
            );
    }

    /**
     * Ohne eigene Seite ist die Liste der einzige Weg zu einem Hinweis: Ein ungelesener hinter zehn neueren gelesenen
     * wäre sonst unerreichbar.
     */
    #[Test]
    public function listShowsUnreadBeforeReadNotifications(): void
    {
        $this->freezeSecond();
        $reader = User::factory()->create();
        $read = [];

        for ($hoursAgo = 10; $hoursAgo >= 1; $hoursAgo--) {
            $read[] = $this->notification($reader, createdAt: now()->subHours($hoursAgo), readAt: now());
        }

        $unread = $this->notification($reader, createdAt: now()->subDay());

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertViewHas(
                'notifications',
                static fn (Collection $notifications): bool => $notifications->pluck('id')->all()
                    === [$unread, ...array_slice(array_reverse($read), 0, 9)],
            );
    }

    #[Test]
    public function textAndTimeFollowTheReadersLanguage(): void
    {
        $this->freezeSecond();
        $reader = User::factory()->create();
        $this->notification($reader, createdAt: now()->subHour());

        App::setLocale('de');
        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertSee('Eine Registrierung wartet auf Freischaltung.')
            ->assertSee('vor 1 Stunde');

        App::setLocale('en');
        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertSee('A registration is awaiting approval.')
            ->assertSee('1 hour ago');
    }

    /**
     * Der Zähler an der Glocke ist nur zu sehen. Ein Screenreader liest die Zahl aus der Beschriftung.
     */
    #[Test]
    public function labelNamesTheUnreadCount(): void
    {
        App::setLocale('de');
        $reader = User::factory()->create();

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertSeeHtml('aria-label="Benachrichtigungen"');

        $this->notification($reader);
        $this->notification($reader);

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertSeeHtml('aria-label="Benachrichtigungen, 2 ungelesen"');
    }

    #[Test]
    public function onlyUnreadNotificationsAreMarkedAsUnread(): void
    {
        App::setLocale('de');
        $reader = User::factory()->create();
        $this->notification($reader);
        $this->notification($reader, readAt: now());

        $html = Livewire::actingAs($reader)->test(NotificationBell::class)->html();

        $this->assertSame(1, substr_count($html, 'Ungelesen:'));
    }

    #[Test]
    public function emptyInboxSaysSoAndOffersNothingToMark(): void
    {
        App::setLocale('de');

        Livewire::actingAs(User::factory()->create())
            ->test(NotificationBell::class)
            ->assertSee('Keine Benachrichtigungen.')
            ->assertDontSee('Alle als gelesen markieren');
    }

    /**
     * Die übrigen Tests rufen die Route direkt auf. Nur hier fiele auf, wenn der Eintrag nicht mehr dorthin führt.
     */
    #[Test]
    public function entryLinksToTheNotification(): void
    {
        $reader = User::factory()->create();
        $id = $this->notification($reader);

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->assertSeeHtml('href="' . route('notifications.open', $id) . '"');
    }

    #[Test]
    public function openingMarksAsReadAndLeadsToTheTarget(): void
    {
        $reader = User::factory()->create();
        $id = $this->notification($reader);

        $this->actingAs($reader)
            ->get(route('notifications.open', $id))
            ->assertRedirect(route('admin.users', ['pending' => 1]));

        $this->assertNotNull($this->find($id)->read_at);
    }

    #[Test]
    public function foreignNotificationCannotBeOpened(): void
    {
        $foreignId = $this->notification(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('notifications.open', $foreignId))
            ->assertNotFound();

        $this->assertNull($this->find($foreignId)->read_at);
    }

    /**
     * SQLite fände zur ungültigen ID nur nichts, PostgreSQL bräche die Abfrage ab. Sie darf deshalb gar nicht
     * erst in der Datenbank ankommen.
     */
    #[Test]
    public function invalidIdDoesNotReachTheDatabase(): void
    {
        $this->actingAs(User::factory()->create());
        $bindings = [];
        DB::listen(static function (QueryExecuted $query) use (&$bindings): void {
            array_push($bindings, ...$query->bindings);
        });

        $this->get(route('notifications.open', 'not-a-uuid'))->assertNotFound();

        $this->assertNotContains('not-a-uuid', $bindings);
    }

    #[Test]
    public function guestIsSentToLogin(): void
    {
        $id = $this->notification(User::factory()->create());

        $this->get(route('notifications.open', $id))->assertRedirect(route('login'));

        $this->assertNull($this->find($id)->read_at);
    }

    #[Test]
    public function markAllAsReadMarksOnlyTheReadersUnreadNotifications(): void
    {
        $this->freezeSecond();
        $reader = User::factory()->create();
        $unread = $this->notification($reader, createdAt: now()->subMinute());
        $readEarlier = now()->subDay();
        $read = $this->notification($reader, readAt: $readEarlier);
        $foreign = $this->notification(User::factory()->create());

        Livewire::actingAs($reader)
            ->test(NotificationBell::class)
            ->call('markAllAsRead')
            ->assertViewHas('unreadCount', 0);

        $this->assertNotNull($this->find($unread)->read_at);
        $this->assertEquals($readEarlier, $this->find($read)->read_at);
        $this->assertNull($this->find($foreign)->read_at);
    }

    /**
     * `created_at` kennt nur ganze Sekunden. Ein Hinweis aus der Sekunde des Renderns kann danach eingetroffen sein.
     */
    #[Test]
    public function markAllAsReadSparesNotificationsThatArrivedAfterRendering(): void
    {
        $this->freezeSecond();
        $reader = User::factory()->create();
        $shown = $this->notification($reader, createdAt: now()->subMinute());
        $component = Livewire::actingAs($reader)->test(NotificationBell::class);
        $arrivedLater = $this->notification($reader);

        $component->call('markAllAsRead')->assertViewHas('unreadCount', 1);

        $this->assertNotNull($this->find($shown)->read_at);
        $this->assertNull($this->find($arrivedLater)->read_at);
    }

    /**
     * Aus dem Browser vorgestellt, erfasste „Alle als gelesen“ wieder Hinweise, die nie angezeigt wurden.
     */
    #[Test]
    public function renderTimeCannotBeSetFromTheBrowser(): void
    {
        $component = Livewire::actingAs(User::factory()->create())->test(NotificationBell::class);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $component->set('renderedAt', now()->addDay());
    }

    private function notification(User $user, ?Carbon $createdAt = null, ?Carbon $readAt = null): string
    {
        $id = Str::uuid()->toString();
        $user->notifications()->create([
            'id' => $id,
            'type' => NotificationType::REGISTRATION_AWAITING_APPROVAL,
            'data' => [],
            'read_at' => $readAt,
            'created_at' => $createdAt ?? now(),
        ]);

        return $id;
    }

    private function find(string $id): DatabaseNotification
    {
        return DatabaseNotification::query()->findOrFail($id);
    }
}
