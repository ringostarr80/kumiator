<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config\WebauthnConfig;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WebAuthnConfigTest extends TestCase
{
    #[Test]
    public function rpIdReturnsNullWhenNotConfigured(): void
    {
        config(['webauthn.relying_party.id' => null]);

        $this->assertNull(WebauthnConfig::rpId());
    }

    #[Test]
    public function rpIdReturnsStringWhenConfigured(): void
    {
        config(['webauthn.relying_party.id' => 'example.com']);

        $this->assertSame('example.com', WebauthnConfig::rpId());
    }

    #[Test]
    public function rpIdReturnsNullForNonStringValue(): void
    {
        config(['webauthn.relying_party.id' => 42]);

        $this->assertNull(WebauthnConfig::rpId());
    }

    /**
     * Ein Tippfehler in `WEBAUTHN_TIMEOUT` wird durch den Cast zu 0 und soll dem
     * Nutzer nicht die Zeit für PIN oder Biometrie nehmen. Jeder positive Wert
     * bleibt dagegen stehen, auch der kleinste.
     */
    #[Test]
    public function timeoutFallsBackToTheDefaultBelowOneMillisecond(): void
    {
        config(['webauthn.timeout' => 1]);

        $this->assertSame(1, WebauthnConfig::timeoutMs());

        config(['webauthn.timeout' => 0]);

        $this->assertSame(300_000, WebauthnConfig::timeoutMs());
    }

    #[Test]
    public function appUrlReturnsConfiguredString(): void
    {
        config(['app.url' => 'https://example.com']);

        $this->assertSame('https://example.com', WebauthnConfig::appUrl());
    }

    #[Test]
    public function appUrlReturnsFallbackForNonStringValue(): void
    {
        config(['app.url' => null]);

        $this->assertSame('', WebauthnConfig::appUrl());
    }

    #[Test]
    public function effectiveHostPrefersRpId(): void
    {
        config(['webauthn.relying_party.id' => 'example.com', 'app.url' => 'https://other.com']);

        $this->assertSame('example.com', WebauthnConfig::effectiveHost());
    }

    #[Test]
    public function effectiveHostFallsBackToAppUrlHost(): void
    {
        config(['webauthn.relying_party.id' => null, 'app.url' => 'https://app.example.com']);

        $this->assertSame('app.example.com', WebauthnConfig::effectiveHost());
    }

    #[Test]
    public function effectiveHostReturnsEmptyStringWhenNeitherIsSet(): void
    {
        config(['webauthn.relying_party.id' => null, 'app.url' => '']);

        $this->assertSame('', WebauthnConfig::effectiveHost());
    }

    #[Test]
    public function effectiveHostReturnsEmptyStringForMalformedUrl(): void
    {
        config(['webauthn.relying_party.id' => null, 'app.url' => 'not-a-url']);

        $this->assertSame('', WebauthnConfig::effectiveHost());
    }
}
