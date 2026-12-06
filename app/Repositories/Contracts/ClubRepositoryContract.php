<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DataTransferObjects\ClubData;

interface ClubRepositoryContract
{
    public function current(): ClubData;
}
