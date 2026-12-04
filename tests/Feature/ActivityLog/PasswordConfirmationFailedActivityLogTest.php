<?php

declare(strict_types=1);

namespace Tests\Feature\ActivityLog;

use App\Livewire\Profile\TwoFactorAuthenticationForm;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Validiert den Activity-Log-Eintrag bei fehlgeschlagener Passwort-
 * Bestätigung vor 2FA-Endpoints. Beide vendor-seitigen Re-Auth-Pfade —
 * `POST /user/confirm-password` (Fortify-Controller) und Jetstreams
 * `ConfirmsPasswords::confirmPassword()` (Livewire) — laufen durch
 * `Laravel\Fortify\Actions\ConfirmPassword`. Der zentrale Hook in
 * `FortifyServiceProvider::boot()` fängt beide an einer Stelle ab und
 * schreibt `log_name=auth`, `event=password_confirmation_failed`,
 * `causer=user`. Erfolgreiche Bestätigungen schreiben keinen Eintrag.
 */
final class PasswordConfirmationFailedActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private const string CONFIRM_PASSWORD_URL_PATH = '/user/confirm-password';

    #[Test]
    public function webFormPathLogsOnWrongPassword(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();

        $activity = Activity::query()
            ->where('log_name', 'auth')
            ->where('event', 'password_confirmation_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame(__('app.activity_password_confirmation_failed'), $activity->description);
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame($user->getMorphClass(), $activity->causer_type);
        $this->assertNull($activity->subject_id);
        $this->assertNull($activity->subject_type);
    }

    #[Test]
    public function webFormPathDoesNotLogOnCorrectPassword(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, [
            'password' => 'password',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertSame(
            0,
            Activity::query()
                ->where('log_name', 'auth')
                ->where('event', 'password_confirmation_failed')
                ->count(),
        );
    }

    #[Test]
    public function webFormPathDoesNotLogWhenNoPasswordWasSubmitted(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        // Der Fortify-Controller reicht `$request->input('password')` ungeprüft
        // durch: Fehlt das Feld, kommt `null` an, ohne dass je ein Hash
        // verglichen wurde. Ein Mismatch-Audit wäre hier ein Falschsignal.
        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, []);

        $response->assertSessionHasErrors();

        $this->assertSame(
            0,
            Activity::query()
                ->where('log_name', 'auth')
                ->where('event', 'password_confirmation_failed')
                ->count(),
        );
    }

    /**
     * `TrimStrings` lässt das Passwortfeld aus, Leerzeichen kommen also
     * unverändert an.
     */
    #[Test]
    public function webFormPathDoesNotLogWhenThePasswordIsOnlyWhitespace(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, ['password' => '   ']);

        $response->assertSessionHasErrors();

        $this->assertSame(
            0,
            Activity::query()
                ->where('log_name', 'auth')
                ->where('event', 'password_confirmation_failed')
                ->count(),
        );
    }

    #[Test]
    public function livewirePathLogsOnWrongPassword(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Activity::query()->delete();

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->set('confirmablePassword', 'wrong-password')
            ->call('confirmPassword')
            ->assertHasErrors('confirmable_password');

        $activity = Activity::query()
            ->where('log_name', 'auth')
            ->where('event', 'password_confirmation_failed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame(__('app.activity_password_confirmation_failed'), $activity->description);
        $this->assertSame($user->getKey(), $activity->causer_id);
        $this->assertSame($user->getMorphClass(), $activity->causer_type);
    }

    /**
     * Der Dialog startet mit leerem Feld, und Livewire macht daraus kein `null`:
     * Ein Druck auf „Bestätigen“ ohne Eingabe vergleicht so wenig wie der
     * direkte POST ohne Passwort.
     */
    #[Test]
    public function livewirePathDoesNotLogWhenTheFieldIsEmpty(): void
    {
        $this->actingAs(User::factory()->create());
        Activity::query()->delete();

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->call('startConfirmingPassword', 'enable')
            ->call('confirmPassword')
            ->assertHasErrors('confirmable_password');

        $this->assertSame(
            0,
            Activity::query()
                ->where('log_name', 'auth')
                ->where('event', 'password_confirmation_failed')
                ->count(),
        );
    }

    #[Test]
    public function livewirePathDoesNotLogOnCorrectPassword(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        Activity::query()->delete();

        Livewire::test(TwoFactorAuthenticationForm::class)
            ->set('confirmablePassword', 'password')
            ->call('confirmPassword')
            ->assertHasNoErrors();

        $this->assertSame(
            0,
            Activity::query()
                ->where('log_name', 'auth')
                ->where('event', 'password_confirmation_failed')
                ->count(),
        );
    }

    /**
     * Der Erfolgsfall schreibt nichts und übersteht einen Ausfall der
     * Audit-Senke deshalb von allein. Ohne diese Absicherung hinge allein die
     * Abweisung daran und antwortete mit 500 statt mit dem Validierungsfehler.
     */
    #[Test]
    public function theMismatchSurvivesAFailingAuditWrite(): void
    {
        Exceptions::fake();

        $user = User::factory()->create();

        Schema::drop('activity_log');

        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, [
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors();
        $this->assertNull(session('auth.password_confirmed_at'));
        Exceptions::assertReported(QueryException::class);
    }

    /** Derselbe Schutz für den zweiten Ausgang, der einen Eintrag schreibt. */
    #[Test]
    public function theRejectionOfADisabledAccountSurvivesAFailingAuditWrite(): void
    {
        Exceptions::fake();

        $user = User::factory()->create(['password_login_disabled_at' => now()]);

        Schema::drop('activity_log');

        $response = $this->actingAs($user)->post(self::CONFIRM_PASSWORD_URL_PATH, [
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors();
        $this->assertNull(session('auth.password_confirmed_at'));
        Exceptions::assertReported(QueryException::class);
    }
}
