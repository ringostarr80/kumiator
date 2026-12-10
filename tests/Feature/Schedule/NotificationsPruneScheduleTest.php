<?php

declare(strict_types=1);

namespace Tests\Feature\Schedule;

use App\Models\DatabaseNotification;
use App\Services\Schedule\HealthcheckPingPhase;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ProcessUtils;
use PHPUnit\Framework\Attributes\Test;
use ReflectionClass;
use Tests\TestCase;

/**
 * `model:prune` meldet Erfolg, auch wenn es kein Model findet. Ein falsch geschriebener Klassenname ließe die
 * Aufbewahrungsfrist des Postfachs still wirkungslos werden, und der Healthcheck bliebe grün.
 */
final class NotificationsPruneScheduleTest extends TestCase
{
    #[Test]
    public function pruneTargetsTheInboxModelAsAShellSafeArgument(): void
    {
        $this->assertStringEndsWith(
            'model:prune --model=' . ProcessUtils::escapeArgument(DatabaseNotification::class),
            (string) $this->pruneEvent()->command,
        );
    }

    #[Test]
    public function prunePingsItsOwnHealthcheck(): void
    {
        Http::fake();
        Config::set('healthchecks.base_url', 'https://hc-ping.example');
        Config::set('healthchecks.ping_key', 'pk');

        $this->invokeBeforeCallbacks($this->pruneEvent());

        $expectedUrl = 'https://hc-ping.example/pk/notifications_prune'
            . HealthcheckPingPhase::Start->urlSuffix() . '?create=1';
        Http::assertSent(static fn (HttpRequest $request): bool => $request->url() === $expectedUrl);
    }

    private function pruneEvent(): Event
    {
        $events = array_values(array_filter(
            app(Schedule::class)->events(),
            static fn (Event $event): bool => str_contains((string) $event->command, 'model:prune'),
        ));
        $this->assertCount(1, $events);

        return $events[0];
    }

    /**
     * Die Before-Callbacks liegen in einer protected Property. Ein öffentlicher Auslöser fehlt ohne echten Lauf
     * des Jobs.
     */
    private function invokeBeforeCallbacks(Event $event): void
    {
        $property = (new ReflectionClass($event))->getProperty('beforeCallbacks');
        /** @var array<int, \Closure> $callbacks */
        $callbacks = $property->getValue($event);

        foreach ($callbacks as $callback) {
            $callback();
        }
    }
}
