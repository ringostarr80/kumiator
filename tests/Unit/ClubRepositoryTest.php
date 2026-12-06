<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DataTransferObjects\AddressData;
use App\DataTransferObjects\ClubData;
use App\Models\Club;
use App\Repositories\Contracts\ClubRepositoryContract;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\MultipleRecordsFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClubRepositoryTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function currentReturnsTheStoredClub(): void
    {
        Club::query()->sole()->updateOrFail([
            'name' => 'TSV Beispielstadt',
            'street' => 'Hauptstraße 1',
            'postal_code' => '12345',
            'city' => 'Beispielstadt',
        ]);

        $this->assertEquals(
            new ClubData(
                name: 'TSV Beispielstadt',
                address: new AddressData(street: 'Hauptstraße 1', postalCode: '12345', city: 'Beispielstadt'),
            ),
            $this->repository()->current(),
        );
    }

    /**
     * @param array<string, string|null> $address
     */
    #[Test]
    #[DataProvider('incompleteAddressProvider')]
    public function anIncompleteAddressReadsAsNone(array $address): void
    {
        Club::query()->sole()->updateOrFail($address);

        $this->assertNull($this->repository()->current()->address);
    }

    /**
     * Mit zwei Datensätzen wäre offen, welcher Name auf Seiten und in Mails steht.
     */
    #[Test]
    public function currentFailsWithMoreThanOneClub(): void
    {
        Club::query()->create(['name' => 'Zweiter Verein']);

        $this->expectException(MultipleRecordsFoundException::class);

        $this->repository()->current();
    }

    #[Test]
    public function currentFailsWithoutAClub(): void
    {
        Club::query()->delete();

        $this->expectException(ModelNotFoundException::class);

        $this->repository()->current();
    }

    /**
     * @return iterable<string, array{array<string, string|null>}>
     */
    public static function incompleteAddressProvider(): iterable
    {
        $complete = ['street' => 'Hauptstraße 1', 'postal_code' => '12345', 'city' => 'Beispielstadt'];

        yield 'ohne Anschrift' => [['street' => null, 'postal_code' => null, 'city' => null]];
        yield 'ohne Straße' => [[...$complete, 'street' => null]];
        yield 'ohne PLZ' => [[...$complete, 'postal_code' => null]];
        yield 'ohne Ort' => [[...$complete, 'city' => null]];
    }

    private function repository(): ClubRepositoryContract
    {
        return $this->app->make(ClubRepositoryContract::class);
    }
}
