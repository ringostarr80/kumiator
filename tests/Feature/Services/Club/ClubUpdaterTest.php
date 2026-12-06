<?php

declare(strict_types=1);

namespace Tests\Feature\Services\Club;

use App\DataTransferObjects\AddressData;
use App\DataTransferObjects\ClubData;
use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\ClubUpdateResult;
use App\Models\Activity;
use App\Models\Club;
use App\Models\User;
use App\Repositories\Contracts\ClubRepositoryContract;
use App\Services\Club\Contracts\ClubUpdaterContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubUpdaterTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function updateStoresNameAndAddress(): void
    {
        $data = new ClubData(
            name: 'TSV Beispielstadt',
            address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
        );

        $this->assertSame(ClubUpdateResult::UPDATED, $this->updater()->update($this->current(), $data));
        $this->assertEquals($data, $this->current());
    }

    #[Test]
    public function updateWithoutAddressClearsIt(): void
    {
        Club::query()->sole()->updateOrFail([
            'street' => 'Hauptstraße 1',
            'postal_code' => '12345',
            'city' => 'Beispielstadt',
        ]);

        $this->updater()->update($this->current(), new ClubData(name: 'TSV Beispielstadt', address: null));

        $club = Club::query()->sole();
        $this->assertNull($club->street);
        $this->assertNull($club->postal_code);
        $this->assertNull($club->city);
    }

    /**
     * Ohne Scheineinträge: Jeder Eintrag nennt nur die Felder, die sich geändert haben.
     */
    #[Test]
    public function updateLogsOnlyChangedFieldsWithTheActorAsCauser(): void
    {
        $actor = User::factory()->create();
        $this->actingAs($actor);
        Activity::query()->delete();
        $name = Config::string('app.name');
        $address = new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt');

        $this->updater()->update($this->current(), new ClubData(name: $name, address: $address));
        $this->updater()->update($this->current(), new ClubData(name: 'TSV Beispielstadt', address: $address));

        $club = Club::query()->sole();
        $entry = static fn (array $attributes, array $old): array => [
            'log_name' => ActivityChannel::CLUB->value,
            'event' => ActivityEvent::CLUB_UPDATED->value,
            'subject_type' => $club->getMorphClass(),
            'subject_id' => $club->getKey(),
            'causer_type' => $actor->getMorphClass(),
            'causer_id' => $actor->getKey(),
            'attribute_changes' => ['attributes' => $attributes, 'old' => $old],
        ];

        $this->assertSame(
            [
                $entry(
                    ['street' => 'Hauptstraße 1', 'postal_code' => '12345', 'city' => 'Beispielstadt'],
                    ['street' => null, 'postal_code' => null, 'city' => null],
                ),
                $entry(['name' => 'TSV Beispielstadt'], ['name' => $name]),
            ],
            $this->loggedChanges(),
        );
    }

    #[Test]
    public function updateWithoutChangeLogsNothing(): void
    {
        Activity::query()->delete();

        $this->updater()->update($this->current(), new ClubData(name: Config::string('app.name'), address: null));

        $this->assertSame([], $this->loggedChanges());
    }

    #[Test]
    public function updateBasedOnAnOutdatedStateChangesNothing(): void
    {
        $loaded = $this->current();
        $changed = new ClubData(name: 'TSV Neu', address: null);
        $this->updater()->update($loaded, $changed);
        Activity::query()->delete();

        $result = $this->updater()->update($loaded, new ClubData(
            name: $loaded->name,
            address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
        ));

        $this->assertSame(ClubUpdateResult::OUTDATED, $result);
        $this->assertEquals($changed, $this->current());
        $this->assertSame([], $this->loggedChanges());
    }

    /**
     * Eine halbe Anschrift liest das Repository als keine. Hielte der Vergleich sie für eine, ließe sie sich
     * über das Formular nie mehr ändern.
     */
    #[Test]
    public function updateComparesAHalfAddressAsNone(): void
    {
        Club::query()->sole()->updateOrFail(['street' => 'Hauptstraße 1']);

        $result = $this->updater()->update($this->current(), new ClubData(name: 'TSV Beispielstadt', address: null));

        $this->assertSame(ClubUpdateResult::UPDATED, $result);
        $this->assertNull(Club::query()->sole()->street);
    }

    private function updater(): ClubUpdaterContract
    {
        return $this->app->make(ClubUpdaterContract::class);
    }

    private function current(): ClubData
    {
        return $this->app->make(ClubRepositoryContract::class)->current();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loggedChanges(): array
    {
        return Activity::query()->orderBy('id')->get()->map(static fn (Activity $activity): array => [
            'log_name' => $activity->log_name,
            'event' => $activity->event,
            'subject_type' => $activity->subject_type,
            'subject_id' => $activity->subject_id,
            'causer_type' => $activity->causer_type,
            'causer_id' => $activity->causer_id,
            'attribute_changes' => $activity->attribute_changes?->toArray(),
        ])->all();
    }
}
