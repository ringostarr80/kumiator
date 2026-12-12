<?php

declare(strict_types=1);

namespace Tests\Feature\PersonalData;

use App\Enums\PersonalDataSection;
use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\PersonalData\AccountPersonalDataSource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\PersonalData\Concerns\CreatesFullyPopulatedAccount;
use Tests\TestCase;

final class AccountPersonalDataSourceTest extends TestCase
{
    use CreatesFullyPopulatedAccount;
    use RefreshDatabase;

    /**
     * Spalten der `users`-Tabelle, die keine Daten zur Person enthalten, mit Grund.
     */
    private const array COLUMNS_WITHOUT_PERSONAL_DATA = [
        'current_team_id' => 'Teams sind abgeschaltet, die Spalte bleibt immer leer.',
    ];

    /**
     * Eine neue Spalte soll bewusst als Datum oder als Geheimnis eingeordnet werden. Ohne diesen Test fehlte
     * sie still in der Auskunft.
     */
    #[Test]
    public function everyColumnOfTheUsersTableIsReported(): void
    {
        $row = $this->rowFor(User::factory()->create());

        foreach (Schema::getColumnListing('users') as $column) {
            if (array_key_exists($column, self::COLUMNS_WITHOUT_PERSONAL_DATA)) {
                continue;
            }

            $this->assertArrayHasKey(
                $column,
                $row,
                sprintf("Die Spalte '%s' fehlt in der Auskunft. Als Datum oder Geheimnis aufnehmen.", $column),
            );
        }
    }

    #[Test]
    public function secretsAppearOnlyAsStored(): void
    {
        $user = $this->fullyPopulatedAccount();
        $raw = $user->getRawOriginal();
        $resetTokenHash = PasswordResetToken::query()->findOrFail($user->email)->token;

        $row = $this->rowFor($user);
        $export = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach (
            [
            self::PASSWORD,
            $raw['password'],
            self::REMEMBER_TOKEN,
            self::TWO_FACTOR_SECRET,
            $raw['two_factor_secret'],
            self::RECOVERY_CODE,
            $raw['two_factor_recovery_codes'],
            $raw['pending_email_confirm_token_hash'],
            $raw['pending_email_cancel_token_hash'],
            $this->resetToken,
            $resetTokenHash,
            ] as $secret
        ) {
            $this->assertIsString($secret);
            $this->assertStringNotContainsString($secret, $export);
        }

        foreach (
            [
            'password',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'pending_email_confirm_token_hash',
            'pending_email_cancel_token_hash',
            'password_reset_token',
            ] as $field
        ) {
            $this->assertTrue($row[$field], sprintf("'%s' sollte als gespeichert erscheinen.", $field));
        }
    }

    #[Test]
    public function absentSecretsAppearAsNotStored(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $row = $this->rowFor($user);

        foreach (
            [
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'pending_email_confirm_token_hash',
            'pending_email_cancel_token_hash',
            'password_reset_token',
            ] as $field
        ) {
            $this->assertFalse($row[$field], sprintf("'%s' sollte als nicht gespeichert erscheinen.", $field));
        }

        $this->assertNull($row['password_reset_requested_at']);
    }

    #[Test]
    public function reportsTheDataOfTheAccount(): void
    {
        Carbon::setTestNow('2026-12-01 09:30:00');
        $user = $this->fullyPopulatedAccount();
        Carbon::setTestNow();

        $row = $this->rowFor($user->fresh() ?? $user);

        $this->assertSame($user->id, $row['id']);
        $this->assertSame($user->name, $row['name']);
        $this->assertSame($user->email, $row['email']);
        $this->assertSame('neue-adresse@example.org', $row['pending_email']);
        $this->assertSame($user->webauthn_user_handle, $row['webauthn_user_handle']);
        $this->assertSame('profile-photos/portrait.jpg', $row['profile_photo_path']);
        $this->assertSame('admin, member', $row['roles']);
        $this->assertSame('users.approve, users.view', $row['permissions']);

        foreach (
            [
            'email_verified_at',
            'pending_email_sent_at',
            'approved_at',
            'password_changed_at',
            'password_login_disabled_at',
            'two_factor_confirmed_at',
            'password_reset_requested_at',
            'created_at',
            'updated_at',
            ] as $field
        ) {
            $this->assertSame('2026-12-01T09:30:00+00:00', $row[$field], sprintf("'%s' als ISO 8601", $field));
        }

        $this->assertNull($row['deleted_at']);
    }

    #[Test]
    public function aSoftDeletedAccountIsReportedToo(): void
    {
        $user = User::factory()->create();
        $user->deleteOrFail();

        $trashed = User::withTrashed()->findOrFail($user->id);
        $row = $this->rowFor($trashed);

        $this->assertSame($user->email, $row['email']);
        $this->assertIsString($row['deleted_at']);
    }

    #[Test]
    public function aResetLinkOfAnotherAccountIsNotReported(): void
    {
        $user = User::factory()->create();
        Password::broker()->createToken(User::factory()->create());

        $row = $this->rowFor($user);

        $this->assertFalse($row['password_reset_token']);
    }

    #[Test]
    public function coversTheAccountAndItsResetLinks(): void
    {
        $source = new AccountPersonalDataSource();

        $this->assertSame(PersonalDataSection::ACCOUNT, $source->section());
        $this->assertSame([User::class, PasswordResetToken::class], $source->models());
    }

    /**
     * @return array<string, scalar|null>
     */
    private function rowFor(User $user): array
    {
        $data = (new AccountPersonalDataSource())->collect($user);

        $this->assertCount(1, $data->rows);
        $this->assertSame([], $data->retentionParameters);

        return $data->rows[0];
    }
}
