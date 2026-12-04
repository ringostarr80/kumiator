<?php

declare(strict_types=1);

namespace Tests\Feature\Console\Commands\ActivityLog;

use App\Models\Activity;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class GrantCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'auditor@example.com';
    private const string TEST_NAME = 'Aud Itor';

    #[Test]
    public function grantGivesViewPermission(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        $command = $this->artisan('activity-log:grant');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(self::TEST_NAME)
            ->assertSuccessful()
            ->run();

        $this->assertTrue($user->fresh()?->hasDirectPermission('activity-log.view'));
    }

    #[Test]
    public function grantWritesPermissionAttachedAuditEntry(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        Activity::query()->delete();

        $command = $this->artisan('activity-log:grant');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->assertSuccessful()
            ->run();

        $activity = Activity::query()
            ->where('log_name', 'permission')
            ->where('event', 'permission_attached')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($user->getMorphClass(), $activity->subject_type);
        $this->assertSame($user->getKey(), $activity->subject_id);
        // Causer auf der CLI anonymisiert (siehe ConsoleActorContext).
        $this->assertNull($activity->causer_id);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertSame(['activity-log.view'], $properties['permissions'] ?? null);
    }

    #[Test]
    public function grantingAnAlreadyGrantedUserIsIdempotentAndDoesNotDuplicateAudit(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);
        $user->givePermissionTo('activity-log.view');

        Activity::query()->delete();

        $command = $this->artisan('activity-log:grant');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.activity_log_grant.already_granted', [
                'name' => self::TEST_NAME,
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertSame(
            0,
            Activity::query()->where('event', 'permission_attached')->count(),
            'Ein erneuter Grant darf keinen zweiten permission_attached-Eintrag erzeugen.',
        );
    }

    #[Test]
    public function grantForNonExistentUserFails(): void
    {
        $command = $this->artisan('activity-log:grant');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(
                __('commands.common.not_found', ['email' => 'unknown@example.com']),
            )
            ->assertFailed()
            ->run();
    }

    #[Test]
    public function titleIsUnderlined(): void
    {
        // Unter `de`, weil deutsche Titel Umlaute tragen können: An ihnen zählte
        // `strlen` Bytes statt Zeichen, und die Linie geriete zu lang.
        $this->app->setLocale('de');
        $title = __('commands.activity_log_grant.title');

        $command = $this->artisan('activity-log:grant');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsOutput($title)
            ->expectsOutput(str_repeat('-', mb_strlen($title)))
            // Die unbekannte E-Mail ist nur der kürzeste Weg bis zum Ende des Commands.
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->assertFailed()
            ->run();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Liefert die `activity-log.view`-Permission-Definition aus dem
        // produktiven Seeder, damit `givePermissionTo()` sie referenzieren kann.
        $this->seed(RoleSeeder::class);
    }
}
