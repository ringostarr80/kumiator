<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\PasswordConfirmationTimeout;
use App\Livewire\Profile\DownloadPersonalDataForm;
use App\Models\Activity;
use App\Models\User;
use App\Notifications\PersonalDataExportedNotification;
use App\Services\PersonalData\Contracts\SelfPersonalDataExporterContract;
use App\Services\PersonalData\PersonalDataExporter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Serializer\SerializerInterface;
use Tests\Support\ConfirmsPassword;
use Tests\Support\FailsQueries;
use Tests\Support\VirtualAuthenticator;
use Tests\TestCase;
use Webauthn\PublicKeyCredentialRequestOptions;
use ZipArchive;

final class PersonalDataDownloadTest extends TestCase
{
    use ConfirmsPassword;
    use FailsQueries;
    use RefreshDatabase;

    private const string URL = '/user/personal-data';

    #[Test]
    public function aFreshlyConfirmedSessionDownloadsTheZip(): void
    {
        $this->freezeTime();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->confirmPassword()->post(self::URL);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/zip');
        $response->assertHeader(
            'Content-Disposition',
            'attachment; filename="personal-data-' . now()->toDateString() . '.zip"',
        );
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(
            [PersonalDataExporter::HTML_FILE, PersonalDataExporter::JSON_FILE],
            array_keys($this->files($response)),
        );
    }

    #[Test]
    public function theProfileOffersTheDownload(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.show'))
            ->assertSee(__('app.my_data'))
            ->assertSee(__('app.my_data_download'))
            ->assertSee('<form method="POST" action="' . route('profile.personal-data') . '"', false);
    }

    /**
     * Eine fremde Seite kann einen GET samt Session-Cookie auslösen, einen POST hält das CSRF-Token auf.
     */
    #[Test]
    public function aGetDoesNotStartTheExport(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->confirmPassword()->get(self::URL)->assertMethodNotAllowed();

        $this->assertFalse($this->exportWasRecorded());
        Notification::assertNothingSent();
    }

    /**
     * Ohne frische Bestätigung führte der Download über die Bestätigungsseite, und danach käme keine Datei.
     */
    #[Test]
    public function theProfileAsksForAFreshConfirmationFirst(): void
    {
        $this->actingAs(User::factory()->create())->confirmPassword(PasswordConfirmationTimeout::FRESH->value + 1);

        Livewire::test(DownloadPersonalDataForm::class)
            ->call('startConfirmingPassword', 'personal-data')
            ->assertSet('confirmingPassword', true)
            ->assertDispatched('confirming-password');
    }

    #[Test]
    public function theProfileLeadsAFreshlyConfirmedSessionToTheDownload(): void
    {
        $this->actingAs(User::factory()->create())->confirmPassword();

        $component = Livewire::test(DownloadPersonalDataForm::class)
            ->call('startConfirmingPassword', 'personal-data')
            ->assertSet('confirmingPassword', false);
        $component->assertDispatched('password-confirmed');

        $component->call('downloadPersonalData')->assertDispatched('personal-data-download-confirmed');
    }

    #[Test]
    public function anUnconfirmedSessionIsSentToTheConfirmation(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(self::URL)->assertRedirect(route('password.confirm'));

        $this->assertFalse($this->exportWasRecorded());
        Notification::assertNothingSent();
    }

    /**
     * Mit einer älteren Bestätigung nähme eine gekaperte Sitzung alle Daten mit.
     */
    #[Test]
    public function aConfirmationOutsideTheFreshWindowIsNotEnough(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->confirmPassword(PasswordConfirmationTimeout::FRESH->value + 1)
            ->post(self::URL)
            ->assertRedirect(route('password.confirm'));
    }

    #[Test]
    public function anAccountWithoutPasswordLoginConfirmsWithAPasskey(): void
    {
        $user = User::factory()->create(['password_login_disabled_at' => now()]);
        $this->actingAs($user);
        $this->confirmWithPasskey($user);

        $this->post(self::URL)->assertOk();
    }

    #[Test]
    public function guestsAreSentToTheLogin(): void
    {
        $this->post(self::URL)->assertRedirect(route('login'));
    }

    #[Test]
    public function unapprovedAccountsAreTurnedAway(): void
    {
        $user = User::factory()->unapproved()->create();

        $this->actingAs($user)
            ->confirmPassword()
            ->post(self::URL)
            ->assertRedirect(route('registration.pending'));
    }

    #[Test]
    public function theZipHoldsOnlyTheOwnData(): void
    {
        $user = User::factory()->create(['email' => 'erika@example.org']);
        User::factory()->create(['email' => 'max@example.org']);

        $json = $this->files(
            $this->actingAs($user)->confirmPassword()->post(self::URL),
        )[PersonalDataExporter::JSON_FILE];

        $this->assertStringContainsString('erika@example.org', $json);
        $this->assertStringNotContainsString('max@example.org', $json);
    }

    #[Test]
    public function theDownloadIsRecordedWithoutItsContent(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->confirmPassword()->post(self::URL)->assertOk();

        $activity = Activity::query()->where('event', ActivityEvent::PERSONAL_DATA_EXPORTED->value)->sole();
        $this->assertSame(ActivityChannel::SECURITY->value, $activity->log_name);
        $this->assertTrue($activity->causer?->is($user));
        $this->assertTrue($activity->subject?->is($user));
        $this->assertSame([], $activity->properties?->all());
        $this->assertSame([], $activity->attribute_changes?->all());
    }

    /**
     * Der Eintrag nennt die Person als Handelnde, auch wenn der Aufruf keine Anmeldung mitbringt.
     */
    #[Test]
    public function theServiceRecordsThePersonAsActorWithoutAnAuthenticatedUser(): void
    {
        $user = User::factory()->create();

        App::make(SelfPersonalDataExporterContract::class)->export($user);

        $activity = Activity::query()->where('event', ActivityEvent::PERSONAL_DATA_EXPORTED->value)->sole();
        $this->assertTrue($activity->causer?->is($user));
    }

    #[Test]
    public function theOwnerIsWarnedByMail(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->confirmPassword()->post(self::URL)->assertOk();

        Notification::assertSentToTimes($user, PersonalDataExportedNotification::class, 1);
    }

    /**
     * Die Auskunft steht der Person zu, auch wenn die Mail gerade nicht rausgeht.
     */
    #[Test]
    public function theDownloadSucceedsWhenTheMailCannotBeQueued(): void
    {
        Exceptions::fake();
        config(['queue.default' => 'database']);
        $user = User::factory()->create();
        $this->failQueriesOn('jobs');

        $this->actingAs($user)->confirmPassword()->post(self::URL)->assertOk();

        Exceptions::assertReported(QueryException::class);
        $this->assertTrue($this->exportWasRecorded());
    }

    #[Test]
    public function theDownloadIsThrottledPerAccount(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->confirmPassword();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->post(self::URL)->assertOk();
        }

        $this->post(self::URL)->assertTooManyRequests();

        $this->actingAs(User::factory()->create())->post(self::URL)->assertOk();
    }

    #[Test]
    public function noFileStaysOnTheServer(): void
    {
        $user = User::factory()->create();
        $before = $this->temporaryFiles();

        $this->actingAs($user)->confirmPassword()->post(self::URL)->assertOk();

        $this->assertSame($before, $this->temporaryFiles());
    }

    #[Test]
    public function noFileStaysOnTheServerWhenTheExportFails(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->failQueriesOn('passkey_credentials');
        $before = $this->temporaryFiles();

        $this->actingAs($user)->confirmPassword()->post(self::URL)->assertInternalServerError();

        $this->assertSame($before, $this->temporaryFiles());
        $this->assertFalse($this->exportWasRecorded());
        Notification::assertNothingSent();
    }

    /**
     * @param TestResponse<\Illuminate\Http\Response> $response
     * @return array<string, string> Inhalt je Dateiname, nach Namen sortiert
     */
    private function files(TestResponse $response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'personal-data-test-');
        $this->assertIsString($path);
        file_put_contents($path, $response->getContent());

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $files = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            $contents = $zip->getFromIndex($index);
            $this->assertIsString($name);
            $this->assertIsString($contents);
            $files[$name] = $contents;
        }

        $zip->close();
        unlink($path);
        ksort($files);

        return $files;
    }

    /**
     * @return list<string>
     */
    private function temporaryFiles(): array
    {
        return glob(sys_get_temp_dir() . '/personal-data-*') ?: [];
    }

    private function exportWasRecorded(): bool
    {
        return Activity::query()->where('event', ActivityEvent::PERSONAL_DATA_EXPORTED->value)->exists();
    }

    private function confirmWithPasskey(User $user): void
    {
        $authenticator = VirtualAuthenticator::create();
        $credential = $authenticator->registerFor($user);

        $content = $this->getJson(route('passkeys.confirm.options'))->content();
        $options = app(SerializerInterface::class)
            ->deserialize($content, PublicKeyCredentialRequestOptions::class, 'json');

        $this->call(
            'POST',
            route('passkeys.confirm'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            $authenticator->signAssertion($credential, $options),
        )->assertOk();
    }
}
