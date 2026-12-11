<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WebAuthnUserHandleExposureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Jetstreams Profilkomponente baut ihren Livewire-State aus `toArray()`.
     * Fehlt der Handle in `#[Hidden]`, steht er im Snapshot jedes gerenderten
     * Profilseiten-HTML — und damit in Browser-Cache, Screenshots und allem,
     * was DOM-Inhalte einsammelt.
     */
    #[Test]
    public function theProfilePageDoesNotCarryTheHandle(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/user/profile')
            ->assertOk()
            ->assertDontSee($user->getWebAuthnUserHandle());
    }
}
