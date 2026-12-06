<?php

declare(strict_types=1);

namespace App\Services\Club;

use App\DataTransferObjects\ClubData;
use App\Enums\ClubUpdateResult;
use App\Models\Club;
use App\Repositories\Contracts\ClubRepositoryContract;
use App\Services\Club\Contracts\ClubUpdaterContract;
use Illuminate\Support\Facades\DB;

final class ClubUpdater implements ClubUpdaterContract
{
    public function __construct(private readonly ClubRepositoryContract $repository)
    {
    }

    public function update(ClubData $expected, ClubData $data): ClubUpdateResult
    {
        return DB::transaction(function () use ($expected, $data): ClubUpdateResult {
            $club = Club::query()->lockForUpdate()->sole();

            // Der Stand kommt aus dem Repository, weil auch der Aufrufer ihn von dort hat: Eine halbe Anschrift
            // gilt hier wie dort als keine. Gelesen wird erst nach der Sperre, sonst könnte er schon überholt sein.
            if ($this->attributes($this->repository->current()) !== $this->attributes($expected)) {
                return ClubUpdateResult::OUTDATED;
            }

            $club->updateOrFail($this->attributes($data));

            return ClubUpdateResult::UPDATED;
        });
    }

    /**
     * @return array{name: string, street: ?string, postal_code: ?string, city: ?string}
     */
    private function attributes(ClubData $data): array
    {
        return [
            'name' => $data->name,
            'street' => $data->address?->street,
            'postal_code' => $data->address?->postalCode,
            'city' => $data->address?->city,
        ];
    }
}
