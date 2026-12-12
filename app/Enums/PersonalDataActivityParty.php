<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Andere Beteiligte eines Eintrags im Aktivitätslog erscheinen in der Auskunft nur mit ihrer Rolle, ohne Name und
 * ID (ADR-0010). Der Wert steht in der JSON-Datei und darf sich nicht ändern.
 */
enum PersonalDataActivityParty: string
{
    case SELF = 'self';
    case ADMIN = 'admin';
    case OTHER_ACCOUNT = 'other_account';
}
