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

final class RevokeCommandTest extends TestCase
{
    use RefreshDatabase;

    private const string TEST_EMAIL = 'auditor@example.com';
    private const string TEST_NAME = 'Aud Itor';

    #[Test]
    public function revokeRemovesViewPermission(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);
        $user->givePermissionTo('activity-log.view');

        $command = $this->artisan('activity-log:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(self::TEST_NAME)
            ->assertSuccessful()
            ->run();

        $this->assertFalse($user->fresh()?->hasDirectPermission('activity-log.view'));
    }

    #[Test]
    public function revokeWritesPermissionDetachedAuditEntry(): void
    {
        $user = User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);
        $user->givePermissionTo('activity-log.view');

        Activity::query()->delete();

        $command = $this->artisan('activity-log:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->assertSuccessful()
            ->run();

        $activity = Activity::query()
            ->where('log_name', 'permission')
            ->where('event', 'permission_detached')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($user->getMorphClass(), $activity->subject_type);
        $this->assertSame($user->getKey(), $activity->subject_id);
        $this->assertNull($activity->causer_id);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertSame(['activity-log.view'], $properties['permissions'] ?? null);
    }

    #[Test]
    public function revokingFromUserWithoutGrantIsANoOpWithHint(): void
    {
        User::factory()->create([
            'name' => self::TEST_NAME,
            'email' => self::TEST_EMAIL,
        ]);

        Activity::query()->delete();

        $command = $this->artisan('activity-log:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), self::TEST_EMAIL)
            ->expectsOutputToContain(__('commands.activity_log_revoke.not_granted', [
                'name' => self::TEST_NAME,
                'email' => self::TEST_EMAIL,
            ]))
            ->assertSuccessful()
            ->run();

        $this->assertSame(
            0,
            Activity::query()->where('event', 'permission_detached')->count(),
            'Ein Revoke ohne bestehenden Grant darf keinen permission_detached-Eintrag erzeugen.',
        );
    }

    #[Test]
    public function revokeForNonExistentUserFails(): void
    {
        $command = $this->artisan('activity-log:revoke');
        $this->assertInstanceOf(PendingCommand::class, $command);

        $command
            ->expectsQuestion(__('commands.common.ask_email'), 'unknown@example.com')
            ->expectsOutputToContain(
                __('commands.common.not_found', ['email' => 'unknown@example.com']),
            )
            ->assertFailed()
            ->run();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }
}
