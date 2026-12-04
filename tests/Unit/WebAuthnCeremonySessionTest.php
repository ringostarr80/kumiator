<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config\WebauthnConfig;
use App\Services\WebAuthn\WebAuthnCeremonySession;
use Cose\Algorithm\Signature\ECDSA\ES256;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Serializer\SerializerInterface;
use Tests\TestCase;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

final class WebAuthnCeremonySessionTest extends TestCase
{
    private const SESSION_KEY = 'webauthn.test.options';
    private const string TEST_USER_EMAIL = 'user@test.com';

    private WebAuthnCeremonySession $ceremonySession;

    #[Test]
    public function storeOptionsWritesEnvelopeToSession(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);

        $this->assertTrue($request->session()->has(self::SESSION_KEY));
        $stored = $request->session()->get(self::SESSION_KEY);
        $this->assertIsArray($stored);
        $this->assertArrayHasKey('data', $stored);
        $this->assertArrayHasKey('expires_at', $stored);
        $this->assertIsString($stored['data']);
        $this->assertJson($stored['data']);
        $this->assertGreaterThan(now()->timestamp, $stored['expires_at']);
    }

    #[Test]
    public function storeOptionsReturnsArrayWithoutNullValues(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $result = $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);

        $this->assertArrayNotContainsNull($result);
    }

    #[Test]
    public function storeOptionsRemovesKeyFromSessionAfterPull(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);
        $this->ceremonySession->pullOptions(self::SESSION_KEY, PublicKeyCredentialRequestOptions::class, $request);

        $this->assertFalse($request->session()->has(self::SESSION_KEY));
    }

    #[Test]
    public function pullOptionsReturnsNullWhenSessionKeyMissing(): void
    {
        $request = $this->makeRequestWithSession();

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function pullOptionsDeserializesRequestOptions(): void
    {
        $original = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($original, self::SESSION_KEY, $request);
        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertInstanceOf(PublicKeyCredentialRequestOptions::class, $result);
    }

    #[Test]
    public function pullOptionsDeserializesCreationOptions(): void
    {
        $original = PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create('Test App', 'localhost'),
            user: PublicKeyCredentialUserEntity::create(self::TEST_USER_EMAIL, random_bytes(16), self::TEST_USER_EMAIL),
            challenge: random_bytes(32),
            pubKeyCredParams: [PublicKeyCredentialParameters::create('public-key', ES256::ID)],
        );
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($original, self::SESSION_KEY, $request);
        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialCreationOptions::class,
            $request,
        );

        $this->assertInstanceOf(PublicKeyCredentialCreationOptions::class, $result);
    }

    #[Test]
    public function pullOptionsReturnsNullWhenDataKeyIsMissing(): void
    {
        $request = $this->makeRequestWithSession();
        $request->session()->put(self::SESSION_KEY, [
            // 'data' key intentionally omitted
            'expires_at' => now()->addMinutes(2)->timestamp,
        ]);

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function pullOptionsReturnsNullWhenExpiresAtKeyIsMissing(): void
    {
        $request = $this->makeRequestWithSession();
        $request->session()->put(self::SESSION_KEY, [
            'data' => '{}',
            // 'expires_at' key intentionally omitted
        ]);

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function pullOptionsConsumesSessionEntryEvenWhenReturningNull(): void
    {
        // A failed pull (corrupted data) must still consume the session entry so
        // that stale or tampered challenges cannot be retried.
        $request = $this->makeRequestWithSession();
        $request->session()->put(self::SESSION_KEY, 'corrupted');

        $this->assertNotNull($request->session()->get(self::SESSION_KEY));

        $this->ceremonySession->pullOptions(self::SESSION_KEY, PublicKeyCredentialRequestOptions::class, $request);

        $this->assertNull($request->session()->get(self::SESSION_KEY));
    }

    #[Test]
    public function pullOptionsReturnsNullForMalformedEnvelope(): void
    {
        $request = $this->makeRequestWithSession();
        // Plain string instead of the expected ['data' => ..., 'expires_at' => ...] array
        $request->session()->put(self::SESSION_KEY, 'this-is-not-the-expected-envelope');

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function pullOptionsReturnsNullForCorruptedJson(): void
    {
        $request = $this->makeRequestWithSession();
        $request->session()->put(self::SESSION_KEY, [
            'data' => 'this-is-not-valid-json{{{',
            'expires_at' => now()->addSeconds(120)->timestamp,
        ]);

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    #[Test]
    public function pullOptionsReturnsNullWhenCeremonyExpired(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);

        // Overwrite expires_at with a timestamp in the past
        $stored = $request->session()->get(self::SESSION_KEY);

        if (!is_array($stored)) {
            $this->fail('Expected session to contain an array envelope.');
        }

        $stored['expires_at'] = now()->subSecond()->timestamp;
        $request->session()->put(self::SESSION_KEY, $stored);

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNull($result);
    }

    /**
     * Verfiele die Challenge vor dem Browser-Dialog, scheiterte eine rechtzeitig
     * bestätigte Geste am Server.
     */
    #[Test]
    public function challengeOutlastsTheBrowserTimeout(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);
        $this->travel(WebauthnConfig::timeoutMs())->milliseconds();

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNotNull($result);
    }

    #[Test]
    public function pullOptionsConsumesSessionEntry(): void
    {
        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);

        // First pull: should return the options
        $first = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );
        $this->assertNotNull($first);

        // Second pull: session entry has been consumed
        $second = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );
        $this->assertNull($second);
    }

    #[Test]
    public function storeOptionsRespectsConfiguredTtl(): void
    {
        config(['webauthn.ceremony_session_ttl' => 30]);

        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $lowerBound = now()->addSeconds(29)->timestamp;
        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);
        $upperBound = now()->addSeconds(31)->timestamp;

        $stored = $request->session()->get(self::SESSION_KEY);

        $this->assertIsArray($stored);
        $this->assertIsInt($stored['expires_at']);
        $this->assertGreaterThanOrEqual($lowerBound, $stored['expires_at']);
        $this->assertLessThanOrEqual($upperBound, $stored['expires_at']);
    }

    #[Test]
    public function storeOptionsFallsBackToDefaultTtlForNonIntegerConfig(): void
    {
        // The runtime guard (`is_int($ttlRaw) ? $ttlRaw : 360`) protects against
        // a misconfigured non-integer value being passed to addSeconds().
        config(['webauthn.ceremony_session_ttl' => 'not-an-integer']);
        $this->freezeTime();

        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);

        $stored = $request->session()->get(self::SESSION_KEY);

        $this->assertIsArray($stored);
        $this->assertSame(now()->addSeconds(360)->timestamp, $stored['expires_at']);
    }

    /**
     * Die TTL steht voll zur Verfügung: Auch in der Sekunde, die `expires_at`
     * nennt, gilt die Challenge noch.
     */
    #[Test]
    public function challengeIsStillValidInItsLastSecond(): void
    {
        config(['webauthn.ceremony_session_ttl' => 30]);
        $this->freezeTime();

        $options = PublicKeyCredentialRequestOptions::create(random_bytes(32));
        $request = $this->makeRequestWithSession();

        $this->ceremonySession->storeOptions($options, self::SESSION_KEY, $request);
        $this->travel(30)->seconds();

        $result = $this->ceremonySession->pullOptions(
            self::SESSION_KEY,
            PublicKeyCredentialRequestOptions::class,
            $request,
        );

        $this->assertNotNull($result);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->ceremonySession = new WebAuthnCeremonySession(app(SerializerInterface::class));
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────────

    private function makeRequestWithSession(): Request
    {
        $request = Request::create('/test', 'GET');
        $session = new Store('test', new ArraySessionHandler(120));
        $session->start();
        $request->setLaravelSession($session);

        return $request;
    }

    /**
     * Recursively assert that no value in the array is null.
     *
     * @param array<mixed> $array
     */
    private function assertArrayNotContainsNull(array $array): void
    {
        foreach ($array as $value) {
            $this->assertNotNull($value, 'Result array must not contain null values.');

            if (is_array($value)) {
                $this->assertArrayNotContainsNull($value);
            }
        }
    }
}
