<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\ActivityFailureReason;
use App\Enums\PersonalDataSection;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\Audit\AuditEmailHasher;
use App\Services\PersonalData\ActivityLogPersonalDataSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithConsoleEvents;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Activitylog\Facades\Activity as ActivityLogger;
use Tests\Support\SeedsPendingEmailChange;
use Tests\TestCase;

final class ActivityLogPersonalDataSourceTest extends TestCase
{
    use RefreshDatabase;
    use SeedsPendingEmailChange;
    // Ohne den Trait feuern in Tests die Konsolen-Events nicht, und der Befehl liefe ohne Konsolen-Marker.
    use WithConsoleEvents;

    private const string CREATED_AT = '2026-12-01 09:30:00';

    private const string CREATED_AT_ISO = '2026-12-01T09:30:00+00:00';

    private User $user;

    private User $other;

    #[Test]
    public function reportsAnEntryOfTheAccountAboutItselfInFull(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_RENAMED->value)
            ->causedBy($this->user)
            ->performedOn($this->user)
            ->withChanges(['attributes' => ['name' => 'Erika Neu'], 'old' => ['name' => 'Erika Muster']])
            ->withProperties(['guard' => 'web'])
            ->createdAt(Carbon::parse(self::CREATED_AT))
            ->log('');

        App::setLocale('en');

        $this->assertSame([[
            'created_at' => self::CREATED_AT_ISO,
            'channel' => ActivityChannel::USER->value,
            'event' => ActivityEvent::USER_RENAMED->value,
            'description' => __('app.activity_user_renamed', [], 'en'),
            'causer' => 'self',
            'subject' => 'self',
            'subject_id' => $this->user->id,
            'attribute_changes' => '{"attributes":{"name":"Erika Neu"},"old":{"name":"Erika Muster"}}',
            'properties' => '{"guard":"web"}',
        ]], $this->rows());
    }

    #[Test]
    public function showsAnotherAccountThatActedOnTheAccountAsAdmin(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_APPROVED->value)
            ->causedBy($this->other)
            ->performedOn($this->user)
            ->withChanges(['attributes' => ['approved_at' => self::CREATED_AT_ISO], 'old' => ['approved_at' => null]])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame('admin', $row['causer']);
        $this->assertSame('self', $row['subject']);
        $this->assertSame($this->user->id, $row['subject_id']);
        $this->assertSame(
            '{"attributes":{"approved_at":"' . self::CREATED_AT_ISO . '"},"old":{"approved_at":null}}',
            $row['attribute_changes'],
        );
    }

    #[Test]
    public function showsTheOperatorOnTheConsoleAsAdminWithoutNamingThem(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_APPROVED->value)
            ->causedByAnonymous()
            ->performedOn($this->user)
            ->withProperties([
                'guard' => 'web',
                'cli_actor' => ['os_user' => 'betreiber', 'hostname' => 'vereinsserver', 'command' => 'user:approve'],
            ])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame('admin', $row['causer']);
        $this->assertSame('{"guard":"web"}', $row['properties']);
    }

    #[Test]
    public function anEntryWithoutCauserOutsideTheConsoleHasNoCauser(): void
    {
        ActivityLogger::useLog(ActivityChannel::AUTH->value)
            ->event(ActivityEvent::EMAIL_CHANGE_CONFIRMATION_REJECTED->value)
            ->causedByAnonymous()
            ->performedOn($this->user)
            ->log('');

        $this->assertNull($this->rows()[0]['causer']);
    }

    #[Test]
    public function anEmailChangeCancelledOnExpiryHasNoCauserAlthoughTheConsoleCancelledIt(): void
    {
        $this->seedPendingChange($this->user, 'neu@example.org', Carbon::now()->subMinutes(120));
        Activity::query()->delete();

        $command = $this->artisan('user:cleanup-pending-email-changes');
        $this->assertInstanceOf(PendingCommand::class, $command);
        $command->assertSuccessful()->run();

        $row = $this->rows()[0];

        $this->assertSame(ActivityEvent::EMAIL_CHANGE_CANCELLED->value, $row['event']);
        $this->assertNull($row['causer']);
    }

    #[Test]
    public function leavesOutIdAndChangesOfAnotherAccountTheAccountActedOn(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_RENAMED->value)
            ->causedBy($this->user)
            ->performedOn($this->other)
            ->withChanges(['attributes' => ['name' => 'Otto Neu'], 'old' => ['name' => 'Otto Anders']])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame('self', $row['causer']);
        $this->assertSame('other_account', $row['subject']);
        $this->assertNull($row['subject_id']);
        $this->assertNull($row['attribute_changes']);
    }

    #[Test]
    public function showsOtherSubjectsWithTheirAliasIdAndChanges(): void
    {
        $passkey = PasskeyCredential::factory()->for($this->user)->create();
        Activity::query()->delete();

        ActivityLogger::useLog(ActivityChannel::PASSKEY->value)
            ->event(ActivityEvent::PASSKEY_RENAMED->value)
            ->causedBy($this->user)
            ->performedOn($passkey)
            ->withChanges(['attributes' => ['aaguid' => 'neu'], 'old' => ['aaguid' => 'alt']])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame($passkey->getMorphClass(), $row['subject']);
        $this->assertSame($passkey->id, $row['subject_id']);
        $this->assertSame('{"attributes":{"aaguid":"neu"},"old":{"aaguid":"alt"}}', $row['attribute_changes']);
    }

    #[Test]
    public function reportsFailedSignInsWithTheCurrentAddressWithoutIpAndBrowser(): void
    {
        $emailHash = AuditEmailHasher::hash($this->user->email);
        $this->assertNotNull($emailHash);

        ActivityLogger::useLog(ActivityChannel::FORENSIC->value)
            ->event(ActivityEvent::LOGIN_FAILED->value)
            ->withProperties([
                'guard' => 'web',
                'email_hash' => $emailHash,
                'ip' => '203.0.113.0',
                'user_agent' => 'Mozilla/5.0',
            ])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame(ActivityEvent::LOGIN_FAILED->value, $row['event']);
        $this->assertNull($row['causer']);
        $this->assertNull($row['subject']);
        $this->assertSame('{"guard":"web","email_hash":"' . $emailHash . '"}', $row['properties']);
    }

    #[Test]
    public function reportsFailedSignInsWithAPasskeyOfTheAccount(): void
    {
        $passkey = PasskeyCredential::factory()->for($this->user)->create();
        $otherPasskey = PasskeyCredential::factory()->for($this->other)->create();
        Activity::query()->delete();

        foreach ([$passkey, $otherPasskey] as $credential) {
            PasskeyCredential::recordFailedLoginActivity(
                ActivityFailureReason::COUNTER_INVALID,
                json_encode(['rawId' => $credential->credential_id], JSON_THROW_ON_ERROR),
            );
        }

        $rows = $this->rows();

        $this->assertCount(1, $rows);
        $this->assertSame(ActivityEvent::PASSKEY_LOGIN_FAILED->value, $rows[0]['event']);
        $this->assertSame(
            '{"failure_reason":"counter_invalid","credential_id_hash":"'
                . PasskeyCredential::credentialIdHash($passkey->credential_id) . '"}',
            $rows[0]['properties'],
        );
    }

    #[Test]
    public function reportsForensicEntriesAboutTheAccountWithoutIpAndBrowser(): void
    {
        ActivityLogger::useLog(ActivityChannel::FORENSIC->value)
            ->event(ActivityEvent::REGISTRATION_EMAIL_TAKEN->value)
            ->performedOn($this->user)
            ->withProperties(['ip' => '203.0.113.0', 'user_agent' => 'Mozilla/5.0'])
            ->log('');

        $row = $this->rows()[0];

        $this->assertSame('self', $row['subject']);
        $this->assertNull($row['properties']);
    }

    #[Test]
    public function leavesOutTheHashOfTheTargetOfADeniedAuthorization(): void
    {
        ActivityLogger::useLog(ActivityChannel::SECURITY->value)
            ->event(ActivityEvent::AUTHORIZATION_DENIED->value)
            ->causedBy($this->user)
            ->withProperties(['ability' => 'update', 'target_type' => 'user', 'target_id_hash' => 'ziel-hash'])
            ->log('');

        $this->assertSame('{"ability":"update","target_type":"user"}', $this->rows()[0]['properties']);
    }

    #[Test]
    public function leavesOutEntriesThatDoNotConcernTheAccount(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_RENAMED->value)
            ->causedBy($this->other)
            ->performedOn($this->other)
            ->log('');
        ActivityLogger::useLog(ActivityChannel::FORENSIC->value)
            ->event(ActivityEvent::LOGIN_FAILED->value)
            ->withProperties(['email_hash' => AuditEmailHasher::hash($this->other->email)])
            ->log('');
        ActivityLogger::useLog(ActivityChannel::FORENSIC->value)
            ->event(ActivityEvent::LOGIN_FAILED->value)
            ->withProperties(['guard' => 'web'])
            ->log('');

        $this->assertSame([], $this->rows());
    }

    #[Test]
    public function neverReportsTheNameOrIdOfAnotherAccount(): void
    {
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_APPROVED->value)
            ->causedBy($this->other)
            ->performedOn($this->user)
            ->log('');
        ActivityLogger::useLog(ActivityChannel::USER->value)
            ->event(ActivityEvent::USER_RENAMED->value)
            ->causedBy($this->user)
            ->performedOn($this->other)
            ->withChanges(['attributes' => ['name' => 'Otto Neu'], 'old' => ['name' => 'Otto Anders']])
            ->log('');

        $rows = $this->rows();
        $serialized = json_encode($rows, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->assertCount(2, $rows);

        foreach (['Otto Anders', 'Otto Neu', 'otto@example.org'] as $value) {
            $this->assertStringNotContainsString($value, $serialized);
        }

        $this->assertNotContains($this->other->id, array_column($rows, 'subject_id'));
    }

    #[Test]
    public function reportsTheEntriesOfASoftDeletedAccount(): void
    {
        $this->user->deleteOrFail();

        $this->assertSame(
            [ActivityEvent::USER_DELETED->value],
            array_column($this->rows(), 'event'),
        );
    }

    #[Test]
    public function listsTheNewestEntryFirst(): void
    {
        foreach ([ActivityEvent::LOGOUT, ActivityEvent::PASSWORD_LOGIN_SUCCEEDED] as $index => $event) {
            ActivityLogger::useLog(ActivityChannel::AUTH->value)
                ->event($event->value)
                ->causedBy($this->user)
                ->performedOn($this->user)
                ->createdAt(Carbon::parse(self::CREATED_AT)->subHours($index))
                ->log('');
        }

        $this->assertSame(
            [ActivityEvent::LOGOUT->value, ActivityEvent::PASSWORD_LOGIN_SUCCEEDED->value],
            array_column($this->rows(), 'event'),
        );
    }

    #[Test]
    public function retentionFollowsTheCleanSettings(): void
    {
        Config::set('activitylog.clean_after_days', 200);
        Config::set('activitylog.clean_after_days_forensic', 30);

        $data = (new ActivityLogPersonalDataSource())->collect($this->user);

        $this->assertSame(['days' => 200, 'forensic_days' => 30], $data->retentionParameters);
    }

    #[Test]
    public function coversTheActivityLog(): void
    {
        $source = new ActivityLogPersonalDataSource();

        $this->assertSame(PersonalDataSection::ACTIVITY_LOG, $source->section());
        $this->assertSame([Activity::class], $source->models());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['name' => 'Erika Muster', 'email' => 'erika@example.org']);
        $this->other = User::factory()->create(['name' => 'Otto Anders', 'email' => 'otto@example.org']);

        // Das Anlegen der Konten schreibt eigene Einträge. Jeder Test legt nur die an, um die es ihm geht.
        Activity::query()->delete();
    }

    /**
     * @return list<array<string, scalar|null>>
     */
    private function rows(): array
    {
        return (new ActivityLogPersonalDataSource())->collect($this->user)->rows;
    }
}
