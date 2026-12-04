<?php

declare(strict_types=1);

namespace Tests\Feature\Services\User;

use App\Models\Activity;
use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use App\Services\User\Contracts\UserApproverContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Direkt-Test des Service-Vertrags. Der Command-Test (`ApproveCommandTest`)
 * und `ConsoleActivityLogTest` decken den End-to-End-Pfad inkl. `cli_actor`
 * zusätzlich ab — dieser Test isoliert den Service von der `artisan`-Schicht
 * und fixiert die Vertragszusage auch für den Admin-Bereich.
 *
 * Besonderheit gegenüber {@see UserEmailVerifierTest}: Der `user_approved`-
 * Eintrag wird NICHT explizit geschrieben, sondern entsteht über das
 * Auto-Logging (`approved_at` in `User::logOnly`) plus den `Activity::saving`-
 * Hook. Der Test prüft genau diese implizite Audit-Garantie.
 */
final class UserApproverTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function approveSetsApprovedAtAndWritesUserApprovedAuditEntry(): void
    {
        $user = User::factory()->unapproved()->create();
        Activity::query()->delete();

        $this->assertTrue(app(UserApproverContract::class)->approve($user));

        $this->assertNotNull($user->fresh()?->approved_at);

        $activity = Activity::query()
            ->where('log_name', 'user')
            ->where('event', 'user_approved')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame(__('app.activity_user_approved'), $activity->description);
        $this->assertSame($user->getMorphClass(), $activity->subject_type);
        $this->assertSame($user->getKey(), $activity->subject_id);
    }

    /**
     * Eine reine Freischaltung (nur `approved_at` ändert sich) darf NICHT als
     * `user_renamed` durchrutschen — die `mapUpdatedEventName()`-Heuristik muss
     * `approved_at` im Diff erkennen und `user_approved` schreiben.
     */
    #[Test]
    public function approveDoesNotProduceRenamedEvent(): void
    {
        $user = User::factory()->unapproved()->create();
        Activity::query()->delete();

        app(UserApproverContract::class)->approve($user);

        $this->assertSame(
            0,
            Activity::query()->where('log_name', 'user')->where('event', 'user_renamed')->count(),
        );
        $this->assertSame(
            1,
            Activity::query()->where('log_name', 'user')->where('event', 'user_approved')->count(),
        );
    }

    /**
     * Ohne Mail erführe das Mitglied erst bei einem eigenen Anmeldeversuch,
     * dass es freigeschaltet ist.
     */
    #[Test]
    public function approveTellsTheMemberByMail(): void
    {
        Notification::fake();
        $user = User::factory()->unapproved()->create();

        app(UserApproverContract::class)->approve($user);

        Notification::assertSentTo($user, AccountApprovedNotification::class);
    }

    /**
     * Die Sprache, die der Admin gewählt hat, sagt nichts über die des Mitglieds.
     */
    #[Test]
    public function approvalMailUsesTheAppLocaleInsteadOfTheAdminsLanguage(): void
    {
        config(['app.default_locale' => 'en']);
        Notification::fake();
        $user = User::factory()->unapproved()->create();
        // So hinterlässt `SetLocale` einen Request, dessen Session Deutsch gewählt hat.
        App::setLocale('de');
        Notification::locale('de');

        app(UserApproverContract::class)->approve($user);

        Notification::assertSentTo(
            $user,
            AccountApprovedNotification::class,
            static fn (AccountApprovedNotification $notification, array $channels, User $notifiable,
                ?string $locale,): bool => $locale === 'en',
        );
    }

    /**
     * Beim Deploy fehlt der Key, bis der Config-Cache neu gebaut ist. Wäre die Freischaltung dann schon
     * gespeichert, meldete jeder weitere Versuch „schon freigeschaltet“, und die Mail ginge nie raus.
     */
    #[Test]
    public function unresolvableLocaleLeavesTheAccountUnapproved(): void
    {
        config(['app.default_locale' => null]);
        Notification::fake();
        $user = User::factory()->unapproved()->create();

        try {
            app(UserApproverContract::class)->approve($user);
            $this->fail('Erwartete InvalidArgumentException aus Config::string().');
        } catch (\InvalidArgumentException) {
            // erwartet
        }

        $this->assertFalse($user->refresh()->isApproved());
    }

    /**
     * Eine zweite Freischaltung überschriebe den Zeitpunkt der ersten, stünde
     * ein zweites Mal im Audit-Log und schickte die Mail noch einmal.
     */
    #[Test]
    public function approveOfApprovedAccountChangesNothing(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $approvedAt = $user->approved_at;
        Activity::query()->delete();
        $this->travel(1)->days();

        $this->assertFalse(app(UserApproverContract::class)->approve($user));

        $this->assertEquals($approvedAt, $user->fresh()?->approved_at);
        $this->assertSame(0, Activity::query()->count());
        Notification::assertNothingSent();
    }

    /**
     * So sieht es aus, wenn zwei Admins gleichzeitig freischalten: Beide haben
     * das Konto geladen, bevor einer von ihnen fertig war.
     */
    #[Test]
    public function approveOnStaleStateChangesNothing(): void
    {
        Notification::fake();
        $user = User::factory()->unapproved()->create();
        Activity::query()->delete();
        app(UserApproverContract::class)->approve(User::findOrFail($user->id));

        $this->assertFalse(app(UserApproverContract::class)->approve($user));

        $this->assertSame(
            1,
            Activity::query()->where('log_name', 'user')->where('event', 'user_approved')->count(),
        );
        Notification::assertSentToTimes($user, AccountApprovedNotification::class, 1);
    }

    /**
     * Die Freischaltung soll nicht davon abhängen, ob der Mailserver gerade
     * antwortet.
     */
    #[Test]
    public function approvalMailIsQueued(): void
    {
        Queue::fake();
        $user = User::factory()->unapproved()->create();

        app(UserApproverContract::class)->approve($user);

        Queue::assertPushed(
            SendQueuedNotifications::class,
            static fn (SendQueuedNotifications $job): bool => $job->notification
                instanceof AccountApprovedNotification,
        );
    }
}
