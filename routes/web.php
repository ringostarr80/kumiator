<?php

declare(strict_types=1);

use App\Enums\PasswordConfirmationTimeout;
use App\Http\Controllers\Auth\CancelEmailChangeController;
use App\Http\Controllers\Auth\ConfirmEmailChangeController;
use App\Http\Controllers\Auth\PasskeyAuthenticationController;
use App\Http\Controllers\Auth\PasskeyConfirmationController;
use App\Http\Controllers\Auth\PasskeyRegistrationController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResendEmailVerificationController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OpenNotificationController;
use App\Http\Controllers\PersonalDataController;
use App\Http\Middleware\EnsureFortifyCredentialsAreScalar;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\ConfirmedTwoFactorAuthenticationController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\ProfileInformationController;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController;
use Laravel\Fortify\Http\Controllers\TwoFactorQrCodeController;
use Laravel\Fortify\Http\Controllers\TwoFactorSecretKeyController;
use Laravel\Jetstream\Http\Controllers\Livewire\UserProfileController;

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::get('/', static fn () => view('welcome'));

// ──────────────────────────────────────────────────────────────────────────────
// Passkey-Anmeldung (nur für Gäste)
//
// Die Endpunkte sprechen JSON, liegen aber in der `web`-Middleware-Gruppe und
// damit hinter VerifyCsrfToken; Axios schickt den X-XSRF-TOKEN-Header von
// selbst. Der JSON-Content-Type verhindert zusätzlich, dass ein einfaches
// HTML-Formular von einer fremden Seite aus posten kann.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(static function (): void {
    // Liefert die PublicKeyCredentialRequestOptions als JSON an den Browser.
    // Rate-Limit, weil jeder Aufruf eine Challenge erzeugt und in die Session schreibt.
    Route::get('/passkeys/authenticate/options', [PasskeyAuthenticationController::class, 'options'])
        ->middleware('throttle:passkey-authenticate-options')
        ->name('passkeys.authenticate.options');

    // Prüft die Assertion und meldet den Nutzer an
    Route::post('/passkeys/authenticate', [PasskeyAuthenticationController::class, 'authenticate'])
        ->middleware(['throttle:passkey-authenticate', 'max.json.body'])
        ->name('passkeys.authenticate');
});

// ──────────────────────────────────────────────────────────────────────────────
// Registrierung und Passwort-Reset (nur für Gäste)
//
// Die Registrierung gibt es nur hier, Fortifys Feature ist aus. Die beiden
// Reset-Routen überschreiben Fortifys gleichnamige Einträge, die ungedrosselt
// laufen. Registrierung und Reset-Link lösen Mails an eine frei eingegebene
// Adresse aus, und jeder gescheiterte Versuch auf allen drei Wegen hält einen
// Worker für die volle Timebox fest. Last-registered gewinnt (vgl.
// `verification.send`); Fortifys Middleware erbt der Ersatz nicht.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware(['guest', EnsureFortifyCredentialsAreScalar::class . ':email,password,token'])
    ->group(static function (): void {
        Route::get('/register', static fn () => view('auth.register'))
            ->name('register');

        Route::post('/register', RegisterController::class)
            ->middleware('throttle:registration')
            ->name('register.store');

        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware('throttle:password-reset-link')
            ->name('password.email');

        Route::post('/reset-password', [NewPasswordController::class, 'store'])
            ->middleware('throttle:password-reset')
            ->name('password.update');
    });

// ──────────────────────────────────────────────────────────────────────────────
// Email verification action
//
// Bewusst NICHT hinter `auth`: Wer am Desktop angemeldet ist und den Link auf
// dem Smartphone öffnet, müsste sich sonst erst dort anmelden, nur um die
// Adresse zu bestätigen. Sicherheit gewährleisten die signierte URL (HMAC +
// APP_KEY) und der Hash-Vergleich gegen die aktuelle E-Mail-Adresse. Die
// Ablauffrist steckt mitsigniert im ausgestellten Link; `signed` selbst
// verlangt keine.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware(['signed', 'throttle:6,1'])
    ->get('/email/verify/{id}/{hash}', VerifyEmailController::class)
    ->name('verification.verify');

// ──────────────────────────────────────────────────────────────────────────────
// Resend der Verifizierungs-Mail
//
// Überschreibt Fortifys `verification.send`: der Vendor-Controller versendet
// ohne Audit-Trail. Bewusst NUR hinter `auth` (kein `verified`/`approved`) —
// der Anfordernde ist per Definition noch unverifiziert. Last-registered
// gewinnt über Fortifys gleichnamigen Eintrag (vgl. `verification.verify`-
// und `/user/profile`-Override).
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'throttle:6,1'])
    ->post('/email/verification-notification', ResendEmailVerificationController::class)
    ->name('verification.send');

// ──────────────────────────────────────────────────────────────────────────────
// Deferred email change (guest-zugänglich, Token IST die Berechtigung)
//
// Confirm-Link aus der Verifizierungs-Mail an die NEUE Adresse → Tausch.
// Cancel-Link aus der Hinweis-Mail an die ALTE Adresse → Hijack-Schutz.
// GET liefert nur eine nebenwirkungsfreie Landingpage — Mail-Scanner-Prefetch
// darf weder bestätigen noch abbrechen. Die Aktion läuft über den POST des
// Formular-Buttons. IP-basiertes Rate-Limit, Begründung im
// `AppServiceProvider`.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware('throttle:email-change-link')->group(static function (): void {
    Route::get('/email/change/confirm/{token}', [ConfirmEmailChangeController::class, 'show'])
        ->name('email.change.confirm');
    Route::post('/email/change/confirm/{token}', [ConfirmEmailChangeController::class, 'confirm'])
        ->name('email.change.confirm.perform');
    Route::get('/email/change/cancel/{token}', [CancelEmailChangeController::class, 'show'])
        ->name('email.change.cancel');
    Route::post('/email/change/cancel/{token}', [CancelEmailChangeController::class, 'cancel'])
        ->name('email.change.cancel.perform');
});

// ──────────────────────────────────────────────────────────────────────────────
// Registration-pending status page
//
// Ziel der Umleitung aus der Middleware `approved`. Die Anmeldung weist ein
// nicht freigeschaltetes Konto schon ab, im Normalbetrieb erreicht die Seite
// also niemand. Sie bleibt als zweite Linie: Ein Anmeldeweg, der die
// Freischaltung nicht prüft (etwa SSO oder ein Anmelde-Link per Mail), soll
// auf eine Erklärung treffen statt auf einen Fehler.
// ──────────────────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', config('jetstream.auth_session')])
    ->get('/registration-pending', static fn () => view('auth.registration-pending'))
    ->name('registration.pending');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'approved',
])->group(static function (): void {
    Route::get('/dashboard', static fn () => view('dashboard'))->name('dashboard');

    Route::get('/notifications/{id}', OpenNotificationController::class)
        ->whereUuid('id')
        ->name('notifications.open');

    // Override Jetstreams `/user/profile`: standardmäßig nur `auth + auth_session`,
    // damit der User Tippfehler in seiner Email selbst korrigieren kann. In
    // diesem Projekt korrigiert das der Admin (siehe docs/manual-tests/),
    // deshalb wird die Route hier mit `verified + approved` neu registriert.
    // Da Routen-Provider von App nach Vendor zuletzt-gewinnt geladen werden,
    // schlägt unsere Variante Jetstreams Eintrag.
    Route::get('/user/profile', [UserProfileController::class, 'show'])->name('profile.show');

    // ──────────────────────────────────────────────────────────────────────────
    // Fortify state-change overrides
    //
    // Fortify registriert die folgenden Routen standardmäßig nur mit `auth`
    // (kein `verified`, kein `approved`). Über die UI sind sie unerreichbar,
    // sobald `/user/profile` zu ist — aber per direktem HTTP-Call hätten
    // unverified/unapproved User weiter Zugriff. Re-Registrierung hier mit
    // den vollen Toren schließt diese Lücke.
    // ──────────────────────────────────────────────────────────────────────────
    Route::put('/user/profile-information', [ProfileInformationController::class, 'update'])
        ->middleware(EnsureFortifyCredentialsAreScalar::class . ':email,password')
        ->name('user-profile-information.update');
    Route::put('/user/password', [PasswordController::class, 'update'])
        ->name('user-password.update');

    $freshPasswordConfirmation = RequirePassword::using(null, PasswordConfirmationTimeout::FRESH->value);

    // Was diese Routen anlegen oder ausgeben, behält eine gekaperte Sitzung über
    // ihr Ende hinaus.
    Route::middleware($freshPasswordConfirmation)->group(static function (): void {
        Route::post('/user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'store'])
            ->name('two-factor.enable');
        Route::post(
            '/user/confirmed-two-factor-authentication',
            [ConfirmedTwoFactorAuthenticationController::class, 'store'],
        )->name('two-factor.confirm');
        Route::delete('/user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'destroy'])
            ->name('two-factor.disable');
        Route::get('/user/two-factor-qr-code', [TwoFactorQrCodeController::class, 'show'])
            ->name('two-factor.qr-code');
        Route::get('/user/two-factor-secret-key', [TwoFactorSecretKeyController::class, 'show'])
            ->name('two-factor.secret-key');
        Route::get('/user/two-factor-recovery-codes', [RecoveryCodeController::class, 'index'])
            ->name('two-factor.recovery-codes');
        Route::post('/user/two-factor-recovery-codes', [RecoveryCodeController::class, 'store'])
            ->name('two-factor.regenerate-recovery-codes');
        // POST, damit keine fremde Seite den Export auslöst: Er schreibt ins Protokoll, verschickt eine Mail und
        // verbraucht die Drosselung.
        Route::post('/user/personal-data', PersonalDataController::class)
            ->middleware('throttle:personal-data-export')
            ->name('profile.personal-data');
    });

    // ──────────────────────────────────────────────────────────────────────────
    // Passkey-Bestätigung einer laufenden Sitzung
    //
    // Bewusst NICHT hinter `password.confirm`: Diese Endpunkte sind der Weg, die
    // Bestätigung überhaupt zu erlangen. Lägen sie dahinter, käme ein Konto ohne
    // Passwort-Login nie an sie heran.
    // ──────────────────────────────────────────────────────────────────────────
    Route::get('/user/passkeys/confirm/options', [PasskeyConfirmationController::class, 'options'])
        ->middleware('throttle:passkey-confirm-options')
        ->name('passkeys.confirm.options');

    Route::post('/user/passkeys/confirm', [PasskeyConfirmationController::class, 'store'])
        ->middleware(['throttle:passkey-confirm', 'max.json.body'])
        ->name('passkeys.confirm');

    // ──────────────────────────────────────────────────────────────────────────
    // Passkey management (authenticated users)
    // ──────────────────────────────────────────────────────────────────────────
    // Returns PublicKeyCredentialCreationOptions JSON for the browser
    Route::get('/user/passkeys/register/options', [PasskeyRegistrationController::class, 'options'])
        ->middleware(['throttle:passkey-register-options', $freshPasswordConfirmation])
        ->name('passkeys.register.options');

    // Verifies the attestation and stores the new passkey
    //
    // Die lange Frist genügt hier: Ohne die Challenge, die nur die Optionen bei
    // frischer Bestätigung ausgeben, scheitert der Aufruf ohnehin. Die kurze
    // Frist auch hier ließe eine Zeremonie, die über sie hinausläuft, erst nach
    // der Geste scheitern, und der Passkey bliebe verwaist auf dem Gerät.
    Route::post('/user/passkeys/register', [PasskeyRegistrationController::class, 'store'])
        ->middleware(['throttle:passkey-register', 'password.confirm', 'max.json.body'])
        ->name('passkeys.register');

    // ──────────────────────────────────────────────────────────────────────────
    // Admin area
    //
    // Access is gated by granular permissions (via spatie/laravel-permission).
    // Bewusst KEINE `can:`-Route-Middleware: die würde den Request vor dem
    // Mount der Livewire-Komponente abbrechen, sodass der abgelehnte Zugriff
    // un-auditiert bliebe. Autorisierung UND Audit laufen daher gebündelt im
    // `mount()` der jeweiligen Komponente — der einzigen Stelle, die auch im
    // Verweigerungsfall garantiert ausgeführt wird.
    // ──────────────────────────────────────────────────────────────────────────
    Route::prefix('admin')->name('admin.')->group(static function (): void {
        Route::get('/activity-log', static fn () => view('admin.activity-log'))
            ->name('activity-log');
        Route::get('/club', static fn () => view('admin.club'))
            ->name('club');
        Route::get('/users', static fn () => view('admin.users'))
            ->name('users');
    });
});
