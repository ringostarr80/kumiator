<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Schedule;

use App\Services\Schedule\HealthcheckPingPhase;
use App\Services\Schedule\ScheduleHealthcheckPinger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Verifiziert URL-Aufbau, Phasen-Suffixe und das Skip-Verhalten ohne
 * konfigurierten Ping-Key (relevant für `local`/`testing`, damit Tests
 * niemals echte Pings an Healthchecks.io senden).
 */
final class ScheduleHealthcheckPingerTest extends TestCase
{
    #[Test]
    public function skipsPingWhenPingKeyIsMissing(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        Config::set('healthchecks.ping_key', null);

        app(ScheduleHealthcheckPinger::class)->ping('any_slug', HealthcheckPingPhase::Success);

        Http::assertNothingSent();
    }

    #[Test]
    public function skipsPingWhenPingKeyIsEmptyString(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        Config::set('healthchecks.ping_key', '   ');

        app(ScheduleHealthcheckPinger::class)->ping('any_slug', HealthcheckPingPhase::Success);

        Http::assertNothingSent();
    }

    #[Test]
    #[DataProvider('phaseProvider')]
    public function pingsConfiguredUrlForPhase(HealthcheckPingPhase $phase, string $expectedSuffix): void
    {
        Http::fake();
        Config::set('healthchecks.base_url', 'https://hc-ping.example');
        Config::set('healthchecks.ping_key', 'project-key-123');

        app(ScheduleHealthcheckPinger::class)->ping('activitylog_clean', $phase);

        $expectedUrl = 'https://hc-ping.example/project-key-123/activitylog_clean' . $expectedSuffix . '?create=1';
        Http::assertSent(static fn (HttpRequest $request): bool => $request->url() === $expectedUrl);
    }

    #[Test]
    public function trailingSlashOnBaseUrlIsStripped(): void
    {
        Http::fake();
        Config::set('healthchecks.base_url', 'https://hc-ping.example/');
        Config::set('healthchecks.ping_key', 'key');

        app(ScheduleHealthcheckPinger::class)->ping('slug', HealthcheckPingPhase::Success);

        Http::assertSent(
            static fn (HttpRequest $request): bool => $request->url() === 'https://hc-ping.example/key/slug?create=1',
        );
    }

    #[Test]
    public function whitespaceAroundBaseUrlIsStripped(): void
    {
        Http::fake();
        Config::set('healthchecks.base_url', '  https://hc-ping.example/  ');
        Config::set('healthchecks.ping_key', 'key');

        app(ScheduleHealthcheckPinger::class)->ping('slug', HealthcheckPingPhase::Success);

        Http::assertSent(
            static fn (HttpRequest $request): bool => $request->url() === 'https://hc-ping.example/key/slug?create=1',
        );
    }

    #[Test]
    public function httpExceptionIsSwallowedSoCronJobNeverFails(): void
    {
        $log = Log::spy();
        Http::fake(static function (): void {
            throw new \RuntimeException('Healthchecks.io unreachable');
        });
        Config::set('healthchecks.ping_key', 'key');

        // Würde der Pinger die Exception durchreichen, würde dieser Aufruf
        // den ganzen Test killen. Stattdessen still loggen → kein Re-Throw.
        app(ScheduleHealthcheckPinger::class)->ping('slug', HealthcheckPingPhase::Success);

        $log->shouldHaveReceived('warning')
            ->once()
            ->with(
                'Healthcheck-Ping fehlgeschlagen',
                [
                    'slug' => 'slug',
                    'phase' => 'success',
                    'exception' => \RuntimeException::class,
                    'message' => 'Healthchecks.io unreachable',
                ],
            );
    }

    /**
     * Mit dem Ping-Key lässt sich jeder Check des Projekts pingen. Ein
     * Erfolgs-Ping von jemandem, der das Log liest, verdeckte einen
     * ausgefallenen Job.
     */
    #[Test]
    public function pingKeyIsRedactedFromLoggedExceptionMessage(): void
    {
        $log = Log::spy();
        Http::fake(static function (): void {
            throw new ConnectionException(
                'cURL error 28: Operation timed out for https://hc-ping.example/project-key-123/slug/start',
            );
        });
        Config::set('healthchecks.base_url', 'https://hc-ping.example');
        Config::set('healthchecks.ping_key', 'project-key-123');

        app(ScheduleHealthcheckPinger::class)->ping('slug', HealthcheckPingPhase::Start);

        $log->shouldHaveReceived('warning')
            ->once()
            ->with(
                'Healthcheck-Ping fehlgeschlagen',
                [
                    'slug' => 'slug',
                    'phase' => 'start',
                    'exception' => ConnectionException::class,
                    'message' => 'cURL error 28: Operation timed out for https://hc-ping.example/***/slug/start',
                ],
            );
    }

    #[Test]
    public function logsWarningWhenEndpointRespondsWithErrorStatus(): void
    {
        $log = Log::spy();
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('not found', 404)]);
        Config::set('healthchecks.ping_key', 'key');

        app(ScheduleHealthcheckPinger::class)->ping('slug', HealthcheckPingPhase::Success);

        $log->shouldHaveReceived('warning')
            ->once()
            ->with(
                'Healthcheck-Ping mit Fehler-Status beantwortet',
                ['slug' => 'slug', 'phase' => 'success', 'status' => 404],
            );
    }

    /**
     * @return array<string, array{HealthcheckPingPhase, string}>
     */
    public static function phaseProvider(): array
    {
        return [
            'start phase appends /start' => [HealthcheckPingPhase::Start, '/start'],
            'success phase has no suffix' => [HealthcheckPingPhase::Success, ''],
            'failure phase appends /fail' => [HealthcheckPingPhase::Failure, '/fail'],
        ];
    }
}
