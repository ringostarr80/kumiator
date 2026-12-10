<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use App\Enums\NotificationType;
use App\Models\DatabaseNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use UnexpectedValueException;

/**
 * Speicherbegrenzung nach Art. 5 Abs. 1 lit. e DSGVO: Benachrichtigungen bleiben nur für die konfigurierte Frist
 * im Postfach.
 */
final class InboxRetentionTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function pruneDeletesReadAndUnreadNotificationsOlderThanTheRetentionPeriod(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $this->notificationCreatedAt($user, now()->subDays(90)->subSecond());
        $this->notificationCreatedAt($user, now()->subDays(90)->subSecond(), readAt: now());
        $boundary = $this->notificationCreatedAt($user, now()->subDays(90));

        $this->prune();

        $this->assertSame([$boundary], $user->notifications()->pluck('id')->all());
    }

    #[Test]
    public function pruneFollowsTheConfiguredRetentionPeriod(): void
    {
        $this->freezeSecond();
        Config::set('notifications.prune_after_days', 1);
        $user = User::factory()->create();
        $this->notificationCreatedAt($user, now()->subDays(2));
        $kept = $this->notificationCreatedAt($user, now()->subHours(12));

        $this->prune();

        $this->assertSame([$kept], $user->notifications()->pluck('id')->all());
    }

    /** Ein leerer Wert in der `.env` ergibt die Frist 0, mit der jeder Hinweis älter wäre als die Frist. */
    #[Test]
    public function pruneFailsInsteadOfEmptyingTheInboxWhenTheRetentionPeriodIsZero(): void
    {
        Config::set('notifications.prune_after_days', 0);
        $user = User::factory()->create();
        $kept = $this->notificationCreatedAt($user, now()->subDay());

        $this->assertThrows(
            static fn () => Artisan::call('model:prune', ['--model' => [DatabaseNotification::class]]),
            UnexpectedValueException::class,
            'NOTIFICATIONS_PRUNE_AFTER_DAYS must be a positive integer: 0',
        );
        $this->assertSame([$kept], $user->notifications()->pluck('id')->all());
    }

    /** Vor dem Verkürzen der Frist lässt sich prüfen, wie viele Hinweise der nächste Lauf löschen würde. */
    #[Test]
    public function pretendCountsWithoutDeleting(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $old = $this->notificationCreatedAt($user, now()->subDays(91));

        Artisan::call('model:prune', ['--model' => [DatabaseNotification::class], '--pretend' => true]);

        $this->assertStringContainsString(
            '1 [' . DatabaseNotification::class . '] records will be pruned.',
            Artisan::output(),
        );
        $this->assertSame([$old], $user->notifications()->pluck('id')->all());
    }

    private function prune(): void
    {
        $this->assertSame(
            Command::SUCCESS,
            Artisan::call('model:prune', ['--model' => [DatabaseNotification::class]]),
        );
    }

    private function notificationCreatedAt(User $user, Carbon $createdAt, ?Carbon $readAt = null): string
    {
        $id = Str::uuid()->toString();
        $user->notifications()->create([
            'id' => $id,
            'type' => NotificationType::REGISTRATION_AWAITING_APPROVAL,
            'data' => [],
            'read_at' => $readAt,
            'created_at' => $createdAt,
        ]);

        return $id;
    }
}
