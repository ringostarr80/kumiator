<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config\WebauthnConfig;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Repositories\PasskeyCredentialRepository;
use App\Services\WebAuthn\PasskeyRegistrationService;
use App\Services\WebAuthn\WebAuthnValidatorFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ParagonIE\ConstantTime\Base64UrlSafe;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Serializer\SerializerInterface;
use Tests\Support\VirtualAuthenticator;
use Tests\TestCase;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\Exception\AuthenticatorResponseVerificationException;
use Webauthn\PublicKeyCredentialCreationOptions;

final class PasskeyRegistrationServiceTest extends TestCase
{
    use RefreshDatabase;

    private PasskeyRegistrationService $service;

    #[Test]
    public function createOptionsReturnsCreationOptions(): void
    {
        $user = User::factory()->create();

        $options = $this->service->createOptions($user);

        $this->assertInstanceOf(PublicKeyCredentialCreationOptions::class, $options);
        $this->assertSame($user->webauthn_user_handle, $options->user->id);
    }

    #[Test]
    public function createOptionsRequiresADiscoverableCredential(): void
    {
        $user = User::factory()->create();

        $options = $this->service->createOptions($user);

        // Der Login sendet keine `allowCredentials`; ein Passkey ist deshalb nur
        // brauchbar, wenn der Authenticator ihn discoverable ablegt.
        $this->assertSame(
            AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED,
            $options->authenticatorSelection?->residentKey,
        );
    }

    #[Test]
    public function createOptionsRequiresUserVerification(): void
    {
        $user = User::factory()->create();

        $options = $this->service->createOptions($user);

        $this->assertSame(
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            $options->authenticatorSelection?->userVerification,
        );
    }

    #[Test]
    public function createOptionsDoesNotRequestAttestation(): void
    {
        $user = User::factory()->create();

        $options = $this->service->createOptions($user);

        $this->assertSame(
            PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            $options->attestation,
        );
    }

    #[Test]
    public function createOptionsExcludesAlreadyRegisteredCredentials(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->count(2)->create();

        $options = $this->service->createOptions($user);

        $this->assertCount(2, $options->excludeCredentials);
    }

    #[Test]
    public function createOptionsDoesNotExcludeOtherUsersCredentials(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        PasskeyCredential::factory()->for($other)->count(3)->create();

        $options = $this->service->createOptions($user);

        $this->assertEmpty($options->excludeCredentials);
    }

    #[Test]
    public function createOptionsGeneratesNonEmptyChallenge(): void
    {
        $user = User::factory()->create();

        $options = $this->service->createOptions($user);

        $this->assertNotEmpty($options->challenge);
        // Genau 32 statt der 16 Byte, die TR-03188 NRM-3 mindestens vorsieht: Die
        // Reserve darüber soll nicht unbemerkt schrumpfen.
        $this->assertSame(32, strlen($options->challenge));
    }

    #[Test]
    public function createOptionsGeneratesDifferentChallengesOnEachCall(): void
    {
        $user = User::factory()->create();

        $optionsA = $this->service->createOptions($user);
        $optionsB = $this->service->createOptions($user);

        $this->assertNotSame($optionsA->challenge, $optionsB->challenge);
    }

    #[Test]
    public function verifyAndSaveThrowsForInvalidResponseType(): void
    {
        $user = User::factory()->create();
        $options = $this->service->createOptions($user);
        $rawId = random_bytes(32);

        // An assertion response (webauthn.get) carries "authenticatorData" + "signature".
        // verifyAndSave() expects an AuthenticatorAttestationResponse and must reject this.
        $clientDataJson = Base64UrlSafe::encodeUnpadded(
            (string) json_encode([
                'type' => 'webauthn.get',
                'challenge' => Base64UrlSafe::encodeUnpadded(random_bytes(32)),
                'origin' => 'https://localhost',
            ]),
        );

        // authenticatorData has a fixed binary structure:
        // 32 bytes RP-ID hash | 1 byte flags (UP+UV = 0x05) | 4 bytes sign counter
        $authenticatorData = str_repeat("\x00", 32) . "\x05" . "\x00\x00\x00\x01";

        $rawResponse = (string) json_encode([
            'id' => Base64UrlSafe::encodeUnpadded($rawId),
            'rawId' => Base64UrlSafe::encodeUnpadded($rawId),
            'response' => [
                'clientDataJSON' => $clientDataJson,
                'authenticatorData' => Base64UrlSafe::encodeUnpadded($authenticatorData),
                'signature' => Base64UrlSafe::encodeUnpadded(random_bytes(64)),
            ],
            'type' => 'public-key',
        ]);

        $this->expectException(AuthenticatorResponseVerificationException::class);
        $this->expectExceptionMessageIs('invalid_response_type');

        $this->service->verifyAndSave($user, $rawResponse, $options, 'Test Key', 'localhost');
    }

    #[Test]
    public function verifyAndSaveRejectsAnAttestationWithoutUserVerification(): void
    {
        $user = User::factory()->create();
        $authenticator = VirtualAuthenticator::create();
        $options = $this->service->createOptions($user);

        // Die Attestation ist formal in Ordnung; abgewiesen wird sie allein, weil
        // der Authenticator den Nutzer nicht verifiziert hat.
        $this->expectException(AuthenticatorResponseVerificationException::class);
        $this->expectExceptionMessageIs('User authentication required.');

        $this->service->verifyAndSave(
            $user,
            $authenticator->signAttestation($options, userVerified: false),
            $options,
            'Test Key',
            WebauthnConfig::effectiveHost(),
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $serializer = app(SerializerInterface::class);

        $this->service = new PasskeyRegistrationService(
            new WebAuthnValidatorFactory(app(AttestationStatementSupportManager::class)),
            new PasskeyCredentialRepository(),
            $serializer,
        );
    }
}
