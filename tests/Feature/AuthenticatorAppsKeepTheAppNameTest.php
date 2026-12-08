<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Authenticator-Apps übernehmen den Namen nur beim Einrichten. Hieße der Eintrag nach dem Verein,
 * stünden nach einer Umbenennung alte und neue Einträge unter verschiedenen Namen.
 */
final class AuthenticatorAppsKeepTheAppNameTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function qrCodeNamesTheAppInsteadOfTheClub(): void
    {
        Club::query()->sole()->updateOrFail(['name' => 'TSV Beispielstadt']);
        $user = User::factory()->create(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP')]);

        $this->assertStringContainsString(
            'issuer=' . rawurlencode(Config::string('app.name')),
            $user->twoFactorQrCodeUrl(),
        );
    }
}
