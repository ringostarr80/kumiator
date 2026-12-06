<?php

declare(strict_types=1);

namespace App\Services\Club;

use App\DataTransferObjects\ClubData;
use App\Models\Club;
use App\Services\Club\Contracts\ClubUpdaterContract;

final class ClubUpdater implements ClubUpdaterContract
{
    public function update(ClubData $data): void
    {
        Club::query()->sole()->updateOrFail([
            'name' => $data->name,
            'street' => $data->address?->street,
            'postal_code' => $data->address?->postalCode,
            'city' => $data->address?->city,
        ]);
    }
}
