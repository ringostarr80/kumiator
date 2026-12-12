<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\NotificationType;
use App\Enums\PersonalDataSection;
use App\Models\DatabaseNotification;
use App\Models\User;
use App\Services\PersonalData\NotificationPersonalDataSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class NotificationPersonalDataSourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Spalten der `notifications`-Tabelle, die nicht in der Auskunft stehen, mit Grund.
     */
    private const array COLUMNS_NOT_REPORTED = [
        'notifiable_type' => 'Verweist auf das Konto, dessen Auskunft das ist.',
        'notifiable_id' => 'Verweist auf das Konto, dessen Auskunft das ist.',
        'data' => 'Steht als Text und Link in der Auskunft.',
    ];

    #[Test]
    public function everyColumnOfTheNotificationsTableIsReported(): void
    {
        $user = User::factory()->create();
        $this->notify($user);

        $rows = (new NotificationPersonalDataSource())->collect($user)->rows;
        $this->assertCount(1, $rows);

        foreach (Schema::getColumnListing('notifications') as $column) {
            if (array_key_exists($column, self::COLUMNS_NOT_REPORTED)) {
                continue;
            }

            $this->assertArrayHasKey(
                $column,
                $rows[0],
                sprintf("Die Spalte '%s' fehlt in der Auskunft.", $column),
            );
        }
    }

    #[Test]
    public function reportsTheNotificationsOfTheAccountInTheLocaleOfTheExport(): void
    {
        $user = User::factory()->create();
        Carbon::setTestNow('2026-12-01 09:30:00');
        $notification = $this->notify($user);
        $notification->markAsRead();
        Carbon::setTestNow();
        $this->notify(User::factory()->create());

        App::setLocale('en');
        $rows = (new NotificationPersonalDataSource())->collect($user)->rows;

        $this->assertSame([[
            'id' => $notification->id,
            'type' => NotificationType::REGISTRATION_AWAITING_APPROVAL->value,
            'text' => __('app.notification_registration_awaiting_approval', [], 'en'),
            'url' => route('admin.users', ['pending' => 1]),
            'read_at' => '2026-12-01T09:30:00+00:00',
            'created_at' => '2026-12-01T09:30:00+00:00',
            'updated_at' => '2026-12-01T09:30:00+00:00',
        ]], $rows);
    }

    #[Test]
    public function anUnreadNotificationHasNoReadTime(): void
    {
        $user = User::factory()->create();
        $this->notify($user);

        $rows = (new NotificationPersonalDataSource())->collect($user)->rows;

        $this->assertNull($rows[0]['read_at']);
    }

    #[Test]
    public function retentionFollowsThePruneSetting(): void
    {
        Config::set('notifications.prune_after_days', 30);

        $data = (new NotificationPersonalDataSource())->collect(User::factory()->create());

        $this->assertSame(['days' => 30], $data->retentionParameters);
    }

    #[Test]
    public function coversTheNotifications(): void
    {
        $source = new NotificationPersonalDataSource();

        $this->assertSame(PersonalDataSection::NOTIFICATIONS, $source->section());
        $this->assertSame([DatabaseNotification::class], $source->models());
    }

    private function notify(User $user): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => NotificationType::REGISTRATION_AWAITING_APPROVAL,
            'data' => [],
        ]);
    }
}
