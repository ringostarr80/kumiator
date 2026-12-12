<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\PersonalDataSection;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\PersonalData\PasskeyPersonalDataSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PasskeyPersonalDataSourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Spalten der `passkey_credentials`-Tabelle, die nicht in der Auskunft stehen, mit Grund.
     */
    private const array COLUMNS_NOT_REPORTED = [
        'user_id' => 'Verweist auf das Konto, dessen Auskunft das ist.',
    ];

    #[Test]
    public function everyColumnOfThePasskeyTableIsReported(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->create();

        $rows = (new PasskeyPersonalDataSource())->collect($user)->rows;
        $this->assertCount(1, $rows);

        foreach (Schema::getColumnListing('passkey_credentials') as $column) {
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
    public function reportsThePasskeysOfTheAccount(): void
    {
        $user = User::factory()->create();
        Carbon::setTestNow('2026-12-01 09:30:00');
        $first = PasskeyCredential::factory()->for($user)->create([
            'name' => 'Laptop',
            'counter' => 7,
            'transports' => ['usb', 'nfc'],
            'backup_eligible' => true,
            'backup_state' => true,
            'aaguid' => 'cb69481e-8ff7-4039-93ec-0a2729a154a8',
            'last_used_at' => now(),
        ]);
        Carbon::setTestNow();
        $second = PasskeyCredential::factory()->for($user)->create([
            'transports' => null,
            'last_used_at' => null,
        ]);
        PasskeyCredential::factory()->create();

        $rows = (new PasskeyPersonalDataSource())->collect($user)->rows;

        $this->assertSame([
            'id' => $first->id,
            'uuid' => $first->uuid,
            'name' => 'Laptop',
            'credential_id' => $first->credential_id,
            'credential_public_key' => $first->credential_public_key,
            'counter' => 7,
            'transports' => 'usb, nfc',
            'backup_eligible' => true,
            'backup_state' => true,
            'aaguid' => 'cb69481e-8ff7-4039-93ec-0a2729a154a8',
            'last_used_at' => '2026-12-01T09:30:00+00:00',
            'created_at' => '2026-12-01T09:30:00+00:00',
            'updated_at' => '2026-12-01T09:30:00+00:00',
        ], $rows[0]);
        $this->assertSame($second->id, $rows[1]['id']);
        $this->assertNull($rows[1]['transports']);
        $this->assertNull($rows[1]['last_used_at']);
        $this->assertCount(2, $rows);
    }

    #[Test]
    public function coversThePasskeys(): void
    {
        $source = new PasskeyPersonalDataSource();

        $this->assertSame(PersonalDataSection::PASSKEYS, $source->section());
        $this->assertSame([PasskeyCredential::class], $source->models());
        $this->assertSame([], $source->collect(User::factory()->create())->retentionParameters);
    }
}
