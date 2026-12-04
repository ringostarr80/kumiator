<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Profile\TwoFactorAuthenticationForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ConfirmsPassword;
use Tests\TestCase;

final class TwoFactorAuthenticationSettingsTest extends TestCase
{
    use ConfirmsPassword;
    use RefreshDatabase;

    #[Test]
    public function twoFactorAuthenticationCanBeEnabled(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->confirmPassword();

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication');

        $user = $user->fresh();

        $this->assertNotNull($user);
        $this->assertNotNull($user->two_factor_secret);
        $this->assertCount(8, $user->recoveryCodes());
    }

    #[Test]
    public function recoveryCodesCanBeRegenerated(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->confirmPassword();

        $component = Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication')
            ->call('regenerateRecoveryCodes');

        $user = $user->fresh();
        $this->assertNotNull($user);

        $component->call('regenerateRecoveryCodes');

        $this->assertCount(8, $user->recoveryCodes());

        $refreshedUser = $user->fresh();
        $this->assertNotNull($refreshedUser);
        $this->assertCount(
            8,
            // @phpstan-ignore argument.type, argument.type
            array_diff($user->recoveryCodes(), $refreshedUser->recoveryCodes()),
        );
    }

    #[Test]
    public function twoFactorAuthenticationCanBeDisabled(): void
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two factor authentication is not enabled.');
        }

        $this->actingAs($user = User::factory()->create());

        $this->confirmPassword();

        $component = Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('enableTwoFactorAuthentication');

        $refreshedUser = $user->fresh();
        $this->assertNotNull($refreshedUser);
        $this->assertNotNull($refreshedUser->two_factor_secret);

        $component->call('disableTwoFactorAuthentication');

        $refreshedUser = $user->fresh();
        $this->assertNotNull($refreshedUser);
        $this->assertNull($refreshedUser->two_factor_secret);
    }
}
