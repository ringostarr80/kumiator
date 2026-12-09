<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\NotificationType;
use App\Models\DatabaseNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use ValueError;

final class DatabaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function textFollowsTheLocaleOfTheReaderNotOfTheSender(): void
    {
        $user = User::factory()->create();

        $this->app->setLocale('en');
        $this->createNotification($user, NotificationType::REGISTRATION_AWAITING_APPROVAL);

        $this->app->setLocale('de');
        $this->assertSame('Eine Registrierung wartet auf Freischaltung.', $this->soleNotificationOf($user)->text());

        $this->app->setLocale('en');
        $this->assertSame('A registration is awaiting approval.', $this->soleNotificationOf($user)->text());
    }

    #[Test]
    public function urlLeadsToThePendingAccounts(): void
    {
        $user = User::factory()->create();
        $this->createNotification($user, NotificationType::REGISTRATION_AWAITING_APPROVAL);

        $this->assertSame(
            Config::string('app.url') . '/admin/users?pending=1',
            $this->soleNotificationOf($user)->url(),
        );
    }

    /**
     * Laravels Datenbank-Kanal speichert den Klassennamen, wenn eine Benachrichtigung keinen eigenen Typ nennt.
     */
    #[Test]
    public function rowWithUnknownTypeCannotBeSaved(): void
    {
        $user = User::factory()->create();

        $this->expectException(ValueError::class);

        $this->createNotification($user, 'App\\Notifications\\SomeNotification');
    }

    private function createNotification(User $user, NotificationType|string $type): void
    {
        $user->notifications()->create([
            'id' => Str::uuid()->toString(),
            'type' => $type,
            'data' => [],
        ]);
    }

    private function soleNotificationOf(User $user): DatabaseNotification
    {
        return $user->notifications()->sole();
    }
}
