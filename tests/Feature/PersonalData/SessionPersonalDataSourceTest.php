<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\PersonalDataSection;
use App\Models\User;
use App\Services\PersonalData\SessionPersonalDataSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\InsertsSessions;
use Tests\TestCase;

final class SessionPersonalDataSourceTest extends TestCase
{
    use InsertsSessions;
    use RefreshDatabase;

    /**
     * Spalten der `sessions`-Tabelle, die nicht in der Auskunft stehen, mit Grund.
     */
    private const array COLUMNS_NOT_REPORTED = [
        'id' => 'Die Kennung steckt im Cookie der Sitzung. Dass es die Sitzung gibt, zeigt schon die Zeile.',
        'user_id' => 'Verweist auf das Konto, dessen Auskunft das ist.',
        'payload' => 'Die Nutzdaten enthalten unter anderem das CSRF-Token (ADR-0010).',
    ];

    #[Test]
    public function everyColumnOfTheSessionsTableIsReported(): void
    {
        $user = User::factory()->create();
        $this->insertSession('session-of-user', $user->id);

        $rows = $this->source()->collect($user)->rows;
        $this->assertCount(1, $rows);

        foreach (Schema::getColumnListing('sessions') as $column) {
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
    public function reportsTheSessionsOfTheAccountMostRecentFirst(): void
    {
        $user = User::factory()->create();
        $this->insertSession(
            'older',
            $user->id,
            ipAddress: '203.0.113.7',
            userAgent: 'Firefox',
            lastActivity: Carbon::parse('2026-12-01 09:30:00')->getTimestamp(),
        );
        $this->insertSession(
            'newer',
            $user->id,
            ipAddress: null,
            userAgent: null,
            lastActivity: Carbon::parse('2026-12-02 18:00:00')->getTimestamp(),
        );
        $this->insertSession(
            'foreign',
            User::factory()->create()->id,
            lastActivity: Carbon::parse('2026-12-03 08:00:00')->getTimestamp(),
        );

        $data = $this->source()->collect($user);

        $this->assertSame([
            ['ip_address' => null, 'user_agent' => null, 'last_activity' => '2026-12-02T18:00:00+00:00'],
            ['ip_address' => '203.0.113.7', 'user_agent' => 'Firefox', 'last_activity' => '2026-12-01T09:30:00+00:00'],
        ], $data->rows);
        $this->assertTrue($data->listable);
    }

    #[Test]
    public function withoutTheDatabaseDriverTheSessionsCannotBeListed(): void
    {
        Config::set('session.driver', 'file');
        $user = User::factory()->create();
        $this->insertSession('left-over-row', $user->id);

        $data = $this->source()->collect($user);

        $this->assertSame([], $data->rows);
        $this->assertFalse($data->listable);
        $this->assertSame(['minutes' => Config::integer('session.lifetime')], $data->retentionParameters);
    }

    #[Test]
    public function retentionFollowsTheSessionLifetime(): void
    {
        Config::set('session.lifetime', 45);

        $data = $this->source()->collect(User::factory()->create());

        $this->assertSame(['minutes' => 45], $data->retentionParameters);
    }

    #[Test]
    public function coversTheSessionsWithoutAModel(): void
    {
        $this->assertSame(PersonalDataSection::SESSIONS, $this->source()->section());
        $this->assertSame([], $this->source()->models());
    }

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('session.driver', 'database');
    }

    private function source(): SessionPersonalDataSource
    {
        return App::make(SessionPersonalDataSource::class);
    }
}
