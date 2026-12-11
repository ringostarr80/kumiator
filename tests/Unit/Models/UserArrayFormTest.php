<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserArrayFormTest extends TestCase
{
    /**
     * Über Jetstreams Profilkomponente landet die Array-Form im Livewire-Snapshot und damit im HTML der Seite.
     * Diese Spalten dürfen dort nicht auftauchen, auch wenn sie gesetzt sind.
     */
    #[Test]
    public function sensitiveColumnsStayOutOfTheArrayForm(): void
    {
        $sensitive = [
            'password' => 'password',
            'pending_email' => 'neu@example.org',
            'pending_email_cancel_token_hash' => 'cancel-token-hash',
            'pending_email_confirm_token_hash' => 'confirm-token-hash',
            'pending_email_sent_at' => now(),
            'remember_token' => 'remember-token',
            'two_factor_recovery_codes' => 'recovery-codes',
            'two_factor_secret' => 'two-factor-secret',
            'webauthn_user_handle' => 'webauthn-user-handle',
        ];

        $arrayForm = (new User())->forceFill(['name' => 'Erika Mustermann', ...$sensitive])->toArray();

        $this->assertSame([], array_keys(array_intersect_key($arrayForm, $sensitive)));
    }

    #[Test]
    public function theArrayFormCarriesTheProfilePhotoUrl(): void
    {
        $arrayForm = (new User())->forceFill(['name' => 'Erika Mustermann'])->toArray();

        $this->assertArrayHasKey('profile_photo_url', $arrayForm);
    }
}
