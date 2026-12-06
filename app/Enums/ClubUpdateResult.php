<?php

declare(strict_types=1);

namespace App\Enums;

enum ClubUpdateResult: string
{
    case UPDATED = 'updated';

    /** Die Stammdaten entsprechen nicht mehr dem Stand, auf dem die Änderung beruht. */
    case OUTDATED = 'outdated';
}
