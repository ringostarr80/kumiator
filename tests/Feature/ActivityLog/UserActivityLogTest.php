<?php

declare(strict_types=1);

namespace Tests\Feature\ActivityLog;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserActivityLogTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function updatingUserNameCreatesActivityLogEntry(): void
    {
        $user = User::factory()->create(['name' => 'Alt']);
        $user->updateOrFail(['name' => 'Neu']);

        $activity = Activity::query()
            ->where('log_name', 'user')
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->where('event', 'user_renamed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $changes = $activity->attribute_changes?->toArray() ?? [];
        $this->assertArrayHasKey('attributes', $changes);
        $this->assertIsArray($changes['attributes']);
        $this->assertSame('Neu', $changes['attributes']['name'] ?? null);
        $this->assertArrayHasKey('old', $changes);
        $this->assertIsArray($changes['old']);
        $this->assertSame('Alt', $changes['old']['name'] ?? null);
    }

    #[Test]
    public function updatingUserAsAuthenticatedActorRecordsCauser(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create(['name' => 'Alt']);

        $this->actingAs($actor);
        $subject->updateOrFail(['name' => 'Neu']);

        $activity = Activity::query()
            ->where('log_name', 'user')
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->where('event', 'user_renamed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $this->assertSame($actor->getMorphClass(), $activity->causer_type);
        $this->assertSame($actor->getKey(), $activity->causer_id);
    }

    #[Test]
    public function nonNameChangeIsNotMislabeledAsRename(): void
    {
        $user = User::factory()->create(['name' => 'Unverändert']);
        Activity::query()->delete();

        // `deleted_at` direkt setzen (nicht über den SoftDeletes-`delete()`-Pfad)
        // erzeugt ein rohes `updated`-Event mit `deleted_at` im Diff — ohne dass
        // der Name angefasst wurde. `deleted_at` steht bereits in der `logOnly`-
        // Allowlist, ist also ein real geloggtes Feld.
        $user->deleted_at = now();
        $user->saveOrFail();

        $renamed = Activity::query()
            ->where('log_name', 'user')
            ->where('subject_id', $user->getKey())
            ->where('event', 'user_renamed')
            ->exists();

        $this->assertFalse(
            $renamed,
            'Eine Änderung, die den Namen nicht berührt, darf nicht als „Benutzer umbenannt" protokolliert werden.',
        );
    }

    #[Test]
    public function passwordChangeIsNotLogged(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $user->forceFill(['password' => Hash::make('neuesgeheimnis')])->saveOrFail();

        $activity = Activity::query()->where('log_name', 'user')->latest('id')->first();

        $this->assertNull($activity, 'Ein reines Passwort-Update darf keinen Activity-Log-Eintrag erzeugen.');
    }

    #[Test]
    public function twoFactorSecretChangeIsNotLogged(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $user->forceFill([
            'two_factor_secret' => 'geheim',
            'two_factor_recovery_codes' => 'rec',
        ])->saveOrFail();

        $activity = Activity::query()->where('log_name', 'user')->latest('id')->first();

        $this->assertNull($activity, 'Änderungen an 2FA-Secret oder Recovery-Codes dürfen nicht geloggt werden.');
    }

    #[Test]
    public function rememberTokenChangeIsNotLogged(): void
    {
        $user = User::factory()->create();
        Activity::query()->delete();

        $user->setRememberToken('neuer-remember-token');
        $user->saveOrFail();

        $activity = Activity::query()->where('log_name', 'user')->latest('id')->first();

        $this->assertNull($activity, 'Änderungen am remember_token dürfen keinen Activity-Log-Eintrag erzeugen.');
    }

    #[Test]
    public function activityLogNeverContainsSecretFields(): void
    {
        $user = User::factory()->create();
        $user->updateOrFail(['name' => 'Geänderter Name']);

        $activity = Activity::query()
            ->where('log_name', 'user')
            ->where('event', 'user_renamed')
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $changes = $activity->attribute_changes?->toArray() ?? [];

        $attributes = $changes['attributes'] ?? [];
        $old = $changes['old'] ?? [];
        $this->assertIsArray($attributes);
        $this->assertIsArray($old);

        $forbiddenKeys = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

        foreach ($forbiddenKeys as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $attributes);
            $this->assertArrayNotHasKey($forbidden, $old);
        }
    }
}
