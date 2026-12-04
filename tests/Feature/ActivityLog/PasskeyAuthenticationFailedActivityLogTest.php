<?php

declare(strict_types=1);

namespace Tests\Feature\ActivityLog;

use App\Enums\ActivityFailureReason;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Validiert den Activity-Log-Eintrag bei fehlgeschlagenen Passkey-Anmelde-
 * Versuchen. Symmetrisch zum `login_failed`-Pfad
 * ({@see \App\Listeners\LogAuthenticationActivityListener::handleFailed}):
 * `log_name=forensic` (anonyme Dritt-Daten → verkürzte Retention), kein Causer,
 * kein Subject, Klartext-Credential-ID niemals in Properties.
 *
 * Tests laufen direkt gegen die statische Domain-Methode
 * {@see \App\Models\PasskeyCredential::recordFailedLoginActivity()}; den
 * Controller-Aufruf in den Catch-Pfaden des
 * {@see \App\Http\Controllers\Auth\PasskeyAuthenticationController} verifiziert
 * {@see \Tests\Feature\PasskeyAuthenticationTest}.
 */
final class PasskeyAuthenticationFailedActivityLogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function recordsActivityLogEntryWithCredentialIdHash(): void
    {
        $rawBody = (string) json_encode(['rawId' => 'AAECAwQFBgcICQ', 'id' => 'AAECAwQFBgcICQ']);

        PasskeyCredential::recordFailedLoginActivity(ActivityFailureReason::VERIFICATION_FAILED, $rawBody);

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame(__('app.activity_passkey_login_failed'), $activity->description);
        $this->assertNull($activity->causer_id);
        $this->assertNull($activity->causer_type);
        $this->assertNull($activity->subject_id);
        $this->assertNull($activity->subject_type);

        $properties = $activity->properties?->toArray() ?? [];
        $this->assertSame('verification_failed', $properties['failure_reason'] ?? null);
        $this->assertSame(hash('sha256', 'AAECAwQFBgcICQ'), $properties['credential_id_hash'] ?? null);
    }

    #[Test]
    public function recordsInternalErrorReason(): void
    {
        PasskeyCredential::recordFailedLoginActivity(
            ActivityFailureReason::INTERNAL_ERROR,
            (string) json_encode(['rawId' => 'XYZ']),
        );

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertSame('internal_error', $properties['failure_reason'] ?? null);
    }

    #[Test]
    public function neverContainsPlaintextCredentialId(): void
    {
        $secretCredentialId = 'super-secret-credential-id';

        PasskeyCredential::recordFailedLoginActivity(
            ActivityFailureReason::VERIFICATION_FAILED,
            (string) json_encode(['rawId' => $secretCredentialId]),
        );

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);

        $serialised = (string) json_encode($activity->properties?->toArray() ?? []);
        $this->assertStringNotContainsString(
            $secretCredentialId,
            $serialised,
            'Klartext-Credential-ID darf niemals in den Activity-Log-Properties auftauchen.',
        );
    }

    #[Test]
    public function nonJsonBodyOmitsCredentialIdHash(): void
    {
        PasskeyCredential::recordFailedLoginActivity(ActivityFailureReason::VERIFICATION_FAILED, 'not-json-at-all');

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertSame('verification_failed', $properties['failure_reason'] ?? null);
        $this->assertArrayNotHasKey('credential_id_hash', $properties);
    }

    #[Test]
    public function jsonBodyWithoutCredentialIdOmitsHash(): void
    {
        PasskeyCredential::recordFailedLoginActivity(
            ActivityFailureReason::VERIFICATION_FAILED,
            (string) json_encode(['response' => ['something' => 'else']]),
        );

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertArrayNotHasKey('credential_id_hash', $properties);
    }

    #[Test]
    public function emptyBodyOmitsCredentialIdHash(): void
    {
        PasskeyCredential::recordFailedLoginActivity(ActivityFailureReason::VERIFICATION_FAILED, '');

        $activity = Activity::query()
            ->where('log_name', 'forensic')
            ->where('event', 'passkey_login_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $properties = $activity->properties?->toArray() ?? [];
        $this->assertArrayNotHasKey('credential_id_hash', $properties);
    }
}
