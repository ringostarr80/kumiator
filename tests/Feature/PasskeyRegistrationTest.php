<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Config\WebauthnConfig;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Notifications\PasskeyChangedNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use ParagonIE\ConstantTime\Base64UrlSafe;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Serializer\SerializerInterface;
use Tests\Support\ConfirmsPassword;
use Tests\Support\FailsQueries;
use Tests\Support\FakeAttestationStatementSupport;
use Tests\Support\VirtualAuthenticator;
use Tests\TestCase;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;

final class PasskeyRegistrationTest extends TestCase
{
    use ConfirmsPassword;
    use FailsQueries;
    use RefreshDatabase;

    private const string REGISTER_OPTIONS_URL = '/user/passkeys/register/options';
    private const string REGISTER_URL = '/user/passkeys/register';
    private const string CONTENT_TYPE_JSON = 'application/json';
    private const string SESSION_KEY = 'webauthn.registration.options';

    /** Wortlaut aus CheckUserVerification der webauthn-lib. */
    private const string LIBRARY_UV_REJECTION = 'User authentication required.';

    /** Wortlaut aus PublicKeyCredentialDenormalizer der webauthn-lib. */
    private const string LIBRARY_ID_MISMATCH = 'Invalid ID';

    private const string FOREIGN_PORT = '9443';

    /**
     * Zugesagt sind fünf Registrierungsversuche. Im Browser besteht jeder davon
     * aus zwei Aufrufen — erst die Optionen, dann die Attestation. Zählen beide
     * auf denselben Zähler, bleiben davon zwei.
     */
    #[Test]
    public function fiveFailedAttemptsFitIntoTheLimitAlthoughEachFetchesOptions(): void
    {
        $user = User::factory()->create();

        // Eine Attestation ohne Nutzerverifikation ist der verpatzte Versuch: Der
        // Authenticator antwortet, der Server weist ab, und beide Aufrufe zählen.
        for ($i = 0; $i < 5; $i++) {
            $this->actingAsConfirmed($user)->postJson(
                self::REGISTER_URL,
                VirtualAuthenticator::create()->attestation($this->startCeremony($user), userVerified: false),
                ['Content-Type' => self::CONTENT_TYPE_JSON],
            )->assertUnprocessable();
        }

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($this->startCeremony($user)),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertTooManyRequests();
    }

    /**
     * Der Zähler des Options-Aufrufs liegt höher als der des Registrierens, damit
     * er nicht vorher ausgeht: Ein abgebrochener Authenticator-Dialog holt
     * Optionen, ohne je zu posten.
     */
    #[Test]
    public function registrationOptionsEndpointIsRateLimited(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 20; $i++) {
            $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL)->assertOk();
        }

        $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL)->assertTooManyRequests();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Options endpoint
    // ──────────────────────────────────────────────────────────────────────────

    #[Test]
    public function optionsEndpointRequiresAuthentication(): void
    {
        $response = $this->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertUnauthorized();
    }

    #[Test]
    public function optionsEndpointRequiresConfirmedPassword(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertStatus(Response::HTTP_LOCKED);
    }

    /** Ohne die Challenge aus den Optionen gelingt keine Registrierung. */
    #[Test]
    public function optionsEndpointRejectsAnAgedConfirmation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->confirmPassword(600)->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertStatus(Response::HTTP_LOCKED);
    }

    #[Test]
    public function optionsEndpointAbortsWhenNobodyIsAuthenticated(): void
    {
        // withoutMiddleware() lets the request reach the controller, so its own
        // null guard answers instead of the auth middleware returning 401 first.
        $response = $this->withoutMiddleware()->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertUnauthorized();
    }

    #[Test]
    public function optionsEndpointReturnsCreationOptions(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertOk();
        $response->assertJsonStructure(['challenge', 'rp', 'user', 'pubKeyCredParams']);

        // Erst die Antwort bestimmt, was der Browser verlangt. Ohne dieses
        // Argument setzte `AuthenticatorSelectionCriteria` stillschweigend
        // `preferred`, und die Nutzerverifikation wäre nur noch erwünscht.
        $response->assertJsonPath(
            'authenticatorSelection.userVerification',
            AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
        );
    }

    /**
     * WebAuthn empfiehlt fünf Minuten, wenn die Nutzerverifikation verlangt ist.
     */
    #[Test]
    public function optionsEndpointGivesTheBrowserFiveMinutes(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertOk();
        $response->assertJsonPath('timeout', 300_000);
    }

    #[Test]
    public function optionsEndpointStoresChallengeInSession(): void
    {
        $user = User::factory()->create();

        $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL);

        $this->assertNotNull(session(self::SESSION_KEY));
    }

    #[Test]
    public function optionsEndpointExcludesAlreadyRegisteredCredentials(): void
    {
        $user = User::factory()->create();
        PasskeyCredential::factory()->for($user)->count(2)->create();

        $response = $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL);

        $response->assertOk();
        $response->assertJsonCount(2, 'excludeCredentials');
    }

    #[Test]
    public function subsequentOptionsRequestsProduceFreshChallenges(): void
    {
        // Each call to the options endpoint must generate a new random challenge.
        // A repeated challenge would allow replay attacks.
        $user = User::factory()->create();

        $first = $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL)->json('challenge');
        $second = $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL)->json('challenge');

        $this->assertNotSame($first, $second, 'Each options request must produce a unique challenge.');
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Store endpoint
    // ──────────────────────────────────────────────────────────────────────────

    #[Test]
    public function storeEndpointRequiresAuthentication(): void
    {
        $response = $this->postJson(self::REGISTER_URL, []);

        $response->assertUnauthorized();
    }

    #[Test]
    public function storeEndpointRequiresConfirmedPassword(): void
    {
        $user = User::factory()->create();

        // Ohne Bestätigung greift die Middleware vor der Zeremonie; sonst
        // stünde hier die 422 der fehlenden Options in der Session.
        $response = $this->actingAs($user)
            ->postJson(self::REGISTER_URL, [], ['Content-Type' => self::CONTENT_TYPE_JSON]);

        $response->assertStatus(Response::HTTP_LOCKED);
    }

    #[Test]
    public function storeEndpointReturns422WhenSessionIsMissing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAsConfirmed($user)
            ->withSession([])
            ->postJson(self::REGISTER_URL, [], ['Content-Type' => self::CONTENT_TYPE_JSON]);

        $response->assertUnprocessable();
        $response->assertJsonPath('message', __('app.passkey_registration_session_expired'));
    }

    #[Test]
    public function storeEndpointReturns422WhenSessionHasExpired(): void
    {
        $user = User::factory()->create();

        // Simulate a ceremony whose TTL has already elapsed.
        $response = $this->actingAsConfirmed($user)
            ->withSession([
                self::SESSION_KEY => [
                    'data' => '{"challenge":"dGVzdA"}',
                    'expires_at' => now()->subMinutes(5)->timestamp,
                ],
            ])->postJson(self::REGISTER_URL, [], ['Content-Type' => self::CONTENT_TYPE_JSON]);

        $response->assertUnprocessable();
    }

    #[Test]
    public function storeEndpointReturns422WhenSessionDataIsCorrupted(): void
    {
        $user = User::factory()->create();

        // A non-array value in the session key must be treated as missing/invalid.
        $response = $this->actingAsConfirmed($user)
            ->withSession([
                self::SESSION_KEY => 'corrupted-session-string',
            ])->postJson(self::REGISTER_URL, [], ['Content-Type' => self::CONTENT_TYPE_JSON]);

        $response->assertUnprocessable();
    }

    #[Test]
    public function storeEndpointPersistsCredentialOnSuccess(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $response = $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            // Der Controller liest die Attestation aus dem gesamten Body und den
            // Namen aus demselben JSON, deshalb reisen beide in einem Rumpf.
            [...VirtualAuthenticator::create()->attestation($options), 'name' => 'Test Passkey'],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertCreated();
        $response->assertJsonStructure(['id', 'name', 'created_at']);

        $credential = PasskeyCredential::query()->where('user_id', $user->getKey())->sole();

        $this->assertSame('Test Passkey', $credential->name);
        $response->assertJsonPath('id', $credential->uuid);
    }

    /**
     * Die Geste am Authenticator darf über die kurze Frist hinauslaufen: Der
     * Passkey liegt dann schon auf dem Gerät, und eine Abweisung hier ließe ihn
     * dort verwaist zurück.
     */
    #[Test]
    public function storeEndpointAcceptsAConfirmationThatAgedDuringTheCeremony(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $response = $this->actingAs($user)->confirmPassword(600)->postJson(
            self::REGISTER_URL,
            [...VirtualAuthenticator::create()->attestation($options), 'name' => 'Test Passkey'],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertCreated();
    }

    /**
     * Die RP-ID bindet einen Passkey nur an die Domain. Erst der Abgleich mit der
     * Adresse der App hindert einen anderen Dienst auf demselben Host daran, die
     * Zeremonie für sie abzuwickeln.
     */
    #[Test]
    public function storeEndpointRejectsAnAttestationFromAnotherOrigin(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        // Derselbe Host, nur ein anderer Port: Die RP-ID passt, die Adresse nicht.
        $foreignOrigin = 'https://' . WebauthnConfig::effectiveHost() . ':' . self::FOREIGN_PORT;

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options, origin: $foreignOrigin),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertUnprocessable();

        $this->assertFalse(PasskeyCredential::query()->where('user_id', $user->getKey())->exists());
    }

    /**
     * Ein neuer Passkey ist ein Wechsel der Zugangsdaten. Wer die bisherige
     * Sitzungs-ID mitgeschnitten hat, soll danach nicht in ihr weiterarbeiten.
     */
    #[Test]
    public function storeEndpointDiscardsTheOldSession(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $oldSessionId = Session::getId();

        // Prüft mit, dass die alte Session gespeichert ist; sonst bewiese ihr
        // Fehlen danach nichts.
        $this->assertNotSame('', Session::getHandler()->read($oldSessionId));

        // Ohne Cookie vergibt der Test-Client jedem Request eine neue Sitzungs-ID.
        $this->actingAsConfirmed($user)
            ->withCredentials()
            ->withCookie(Config::string('session.cookie'), $oldSessionId)
            ->postJson(
                self::REGISTER_URL,
                VirtualAuthenticator::create()->attestation($options),
                ['Content-Type' => self::CONTENT_TYPE_JSON],
            )->assertCreated();

        $this->assertNotSame($oldSessionId, Session::getId());
        $this->assertSame('', Session::getHandler()->read($oldSessionId));
    }

    #[Test]
    public function storeEndpointNotifiesTheAccountOwnerAboutTheNewPasskey(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            [...VirtualAuthenticator::create()->attestation($options), 'name' => 'Test Passkey'],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertCreated();

        Notification::assertSentTo(
            $user,
            PasskeyChangedNotification::class,
            fn (PasskeyChangedNotification $notification): bool => in_array(
                __('app.passkey_added_intro', ['passkey' => 'Test Passkey']),
                $notification->toMail($user)->introLines,
                true,
            ),
        );
    }

    /**
     * Die Mail rendert erst im Worker, der keine Session kennt und ohne die
     * mitgegebene Sprache auf `APP_LOCALE` zurückfiele.
     */
    #[Test]
    public function theNewPasskeyMailKeepsTheLanguageOfTheRequest(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $this->actingAsConfirmed($user)->withSession(['locale' => 'de'])->postJson(
            self::REGISTER_URL,
            [...VirtualAuthenticator::create()->attestation($options), 'name' => 'Test Passkey'],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertCreated();

        // Der Fake reicht die wirksame Sprache als viertes Argument; eine
        // zentral gesetzte trägt er nicht in die Notification ein.
        Notification::assertSentTo(
            $user,
            PasskeyChangedNotification::class,
            fn (
                PasskeyChangedNotification $notification,
                array $channels,
                User $notifiable,
                ?string $locale,
            ): bool => $locale === 'de',
        );
    }

    #[Test]
    public function aRejectedAttestationNotifiesNobody(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options, userVerified: false),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertUnprocessable();

        Notification::assertNothingSent();
    }

    /**
     * Die Mail geht erst raus, wenn der Passkey schon gespeichert ist. Ein 500
     * meldete dann eine gescheiterte Registrierung, die stattgefunden hat.
     */
    #[Test]
    public function storeEndpointSucceedsWhenTheNotificationCannotBeQueued(): void
    {
        Exceptions::fake();
        config(['queue.default' => 'database']);

        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        Schema::drop('jobs');

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertCreated();

        Exceptions::assertReported(QueryException::class);
    }

    #[Test]
    public function storeEndpointAcceptsEveryFormatTheAttestationManagerKnows(): void
    {
        // Serializer und Zeremonie müssen denselben Manager benutzen — kennt
        // nur einer das Format, bleibt die Registrierung hängen.
        $this->app->instance(
            AttestationStatementSupportManager::class,
            new AttestationStatementSupportManager([new FakeAttestationStatementSupport()]),
        );

        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $response = $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            [
                ...VirtualAuthenticator::create()->attestation(
                    $options,
                    format: FakeAttestationStatementSupport::FORMAT,
                ),
                'name' => 'Test Passkey',
            ],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertCreated();
    }

    #[Test]
    public function storeEndpointReturns400WhenRequestBodyIsEmpty(): void
    {
        $user = User::factory()->create();

        $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL);

        $response = $this->call(
            'POST',
            self::REGISTER_URL,
            server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => self::CONTENT_TYPE_JSON],
            content: '',
        );

        $response->assertBadRequest();
        $response->assertJsonPath('message', __('app.passkey_empty_request'));
    }

    #[Test]
    public function storeEndpointReturns422WhenVerificationFails(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        // Eine Attestation, die der Authenticator ohne Nutzerverifikation liefert:
        // die Zeremonie weist sie ab, ohne dass etwas gemockt werden muss.
        $response = $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options, userVerified: false),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertUnprocessable();
        $response->assertJson(['message' => __('app.passkey_registration_failed')]);

        // Audit-Symmetrie zum Erfolgs-Pfad (`passkey_registered`): jeder
        // gescheiterte Attest-Verify hinterlässt einen Eintrag mit dem
        // authentifizierten User als Causer und `failure_reason` in den
        // Properties.
        $activity = Activity::query()
            ->where('log_name', 'passkey')
            ->where('event', 'passkey_registration_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame('verification_failed', $activity->properties?->get('failure_reason'));

        // Der Wortlaut der Bibliothek bleibt auffindbar, erreicht aber den Browser nicht.
        $this->assertSame(self::LIBRARY_UV_REJECTION, $activity->properties->get('failure_detail'));
        $this->assertStringNotContainsString(self::LIBRARY_UV_REJECTION, $response->content());
    }

    /**
     * Die Bibliothek weist eine unlesbare Antwort schon beim Deserialisieren ab,
     * bevor die Zeremonie beginnt. Auch das ist ein abgelehntes Attestat, kein
     * Serverfehler — sonst könnte ein manipulierter Client das Fehler-Monitoring
     * beliebig vollschreiben.
     */
    #[Test]
    public function storeEndpointReturns422WhenTheResponseIsUnreadable(): void
    {
        Exceptions::fake();

        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $payload = VirtualAuthenticator::create()->attestation($options);
        $payload['rawId'] = Base64UrlSafe::encodeUnpadded(random_bytes(32));

        $response = $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            $payload,
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertUnprocessable();
        $response->assertJson(['message' => __('app.passkey_registration_failed')]);
        Exceptions::assertNothingReported();

        $activity = Activity::query()
            ->where('log_name', 'passkey')
            ->where('event', 'passkey_registration_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame('verification_failed', $activity->properties?->get('failure_reason'));
        $this->assertSame(self::LIBRARY_ID_MISMATCH, $activity->properties->get('failure_detail'));
    }

    #[Test]
    public function storeEndpointReturns500WhenUnexpectedExceptionOccurs(): void
    {
        Exceptions::fake();

        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        // Die Zeremonie läuft vollständig durch; erst das Speichern scheitert und
        // erzeugt so den Fehler unterhalb der Zeremonie.
        $this->failQueriesOn('passkey_credentials');

        $response = $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        );

        $response->assertInternalServerError();
        Exceptions::assertReported(QueryException::class);

        // Eigener Text: Bei einem Serverfehler hilft nur ein späterer Versuch, beim
        // abgelehnten Attestat dagegen ein anderer Authenticator.
        $response->assertJsonPath('message', __('app.passkey_registration_server_error'));

        $activity = Activity::query()
            ->where('log_name', 'passkey')
            ->where('event', 'passkey_registration_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame('internal_error', $activity->properties?->get('failure_reason'));
    }

    #[Test]
    public function storeEndpointUsesDefaultNameWhenNameIsOmitted(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            VirtualAuthenticator::create()->attestation($options),
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertCreated();

        $credential = PasskeyCredential::query()->where('user_id', $user->getKey())->sole();

        $this->assertSame(__('app.passkey_default_name'), $credential->name);
    }

    #[Test]
    public function storeEndpointUsesDefaultNameWhenNameIsBlank(): void
    {
        $user = User::factory()->create();
        $options = $this->startCeremony($user);

        $this->actingAsConfirmed($user)->postJson(
            self::REGISTER_URL,
            [...VirtualAuthenticator::create()->attestation($options), 'name' => '   '],
            ['Content-Type' => self::CONTENT_TYPE_JSON],
        )->assertCreated();

        $credential = PasskeyCredential::query()->where('user_id', $user->getKey())->sole();

        $this->assertSame(__('app.passkey_default_name'), $credential->name);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Clear the user-based rate limiter between tests for safety,
        // even though each test creates its own user (unique limiter key).
        RateLimiter::clear('passkey-register');
    }

    private function actingAsConfirmed(User $user): static
    {
        return $this->actingAs($user)->confirmPassword();
    }

    /**
     * Ruft den Options-Endpunkt auf und liefert die Optionen zurück, die der
     * Server sich für den folgenden POST gemerkt hat.
     */
    private function startCeremony(User $user): PublicKeyCredentialCreationOptions
    {
        $this->actingAsConfirmed($user)->getJson(self::REGISTER_OPTIONS_URL)->assertOk();

        $stored = session(self::SESSION_KEY);
        $json = is_array($stored) && is_string($stored['data'] ?? null)
            ? $stored['data']
            : throw new \RuntimeException('Der Options-Endpunkt hat nichts in der Session hinterlegt.');

        return app(SerializerInterface::class)->deserialize($json, PublicKeyCredentialCreationOptions::class, 'json');
    }
}
