<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Livewire\Admin\UserTable;
use App\Models\Activity;
use App\Models\PasskeyCredential;
use App\Models\User;
use App\Services\Audit\AuditIdHasher;
use App\Services\User\Contracts\UserSoftDeleterContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ConfirmsPassword;
use Tests\Support\SeedsPendingEmailChange;
use Tests\TestCase;

final class UserDeletionTest extends TestCase
{
    use ConfirmsPassword;
    use RefreshDatabase;
    use SeedsPendingEmailChange;

    /**
     * Soft-Delete wie in der Konsole: Die Historie des Kontos bleibt, und es lässt sich wiederherstellen.
     */
    #[Test]
    public function deletionSoftDeletesTheAccount(): void
    {
        $member = $this->member();

        $html = $this->dialogFor($this->admin(), $member)
            ->call('deleteAccount')
            ->assertOk()
            ->assertSet('confirmingDeletion', false)
            ->assertSee(__('app.users_deleted', ['name' => $member->name]))
            ->html();

        $this->assertStringNotContainsString('wire:key="user-' . $member->id . '"', $html);
        $this->assertNull(User::query()->find($member->id));
        $this->assertNotNull(User::withTrashed()->find($member->id));
    }

    /**
     * Auch die Einträge, die das Löschen selbst schreibt, nennen den Admin. Sonst stünde im Log, dass der
     * Passwort-Login wieder offen ist, ohne dass jemand dafür verantwortlich wäre.
     */
    #[Test]
    public function everyEntryOfTheDeletionNamesTheAdmin(): void
    {
        $member = $this->member(['password_login_disabled_at' => now()]);
        PasskeyCredential::factory()->for($member)->create();
        $this->seedPendingChange($member, 'neu@example.com');
        $admin = $this->admin();
        $dialog = $this->dialogFor($admin, $member);
        Activity::query()->delete();

        $dialog->call('deleteAccount');

        $this->assertSame(
            [
                [ActivityEvent::PASSKEY_REMOVED->value, $admin->getKey()],
                [ActivityEvent::EMAIL_CHANGE_CANCELLED->value, $admin->getKey()],
                [ActivityEvent::PASSWORD_LOGIN_ENABLED->value, $admin->getKey()],
                [ActivityEvent::USER_DELETED->value, $admin->getKey()],
            ],
            Activity::query()
                ->orderBy('id')
                ->get()
                ->map(static fn (Activity $activity): array => [$activity->event, $activity->causer_id])
                ->all(),
        );
    }

    #[Test]
    public function deletionEndsTheSessionsOfTheAccount(): void
    {
        config(['session.driver' => 'database']);
        $member = $this->member();
        DB::table('sessions')->insert([
            'id' => 'member-session-id',
            'user_id' => $member->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->dialogFor($this->admin(), $member)->call('deleteAccount');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $member->getKey())->count());
    }

    #[Test]
    public function dialogNamesTheAccount(): void
    {
        $member = $this->member();

        $this->dialogFor($this->admin(), $member)
            ->assertSee(__('app.users_delete_title', ['name' => $member->name]));
    }

    /**
     * Eine gekaperte Sitzung soll keinem Konto Passkeys und Passwort nehmen können, ohne das Passwort zu
     * kennen.
     */
    #[Test]
    public function deletionRequiresConfirmedPassword(): void
    {
        $member = $this->member();

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('confirmDeletion', $member->id)
            ->call('deleteAccount');

        $this->assertNotNull(User::query()->find($member->id));
    }

    /**
     * Das Löschen nimmt dem Konto Passkeys und Passwort. Die Bestätigung von vor Stunden, mit der die übrigen
     * Bereiche auskommen, reicht dafür nicht. Statt eines 403 schließt sich die Rückfrage mit einem Hinweis,
     * und der nächste Klick auf „Löschen“ fragt wieder ab.
     */
    #[Test]
    public function agedConfirmationNoLongerReachesTheDeletion(): void
    {
        $member = $this->member();
        $this->confirmPassword(600);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('confirmDeletion', $member->id)
            ->call('deleteAccount')
            ->assertSet('confirmingDeletion', false)
            ->assertSee(__('app.users_confirmation_expired'));

        $this->assertNotNull(User::query()->find($member->id));
    }

    #[Test]
    public function agedConfirmationReopensThePasswordDialog(): void
    {
        $member = $this->member();
        $this->confirmPassword(600);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('startConfirmingPassword', md5('confirmDeletion(' . $member->id . ')'))
            ->assertSet('confirmingPassword', true)
            ->assertDispatched('confirming-password');
    }

    #[Test]
    public function deleteButtonIsShownForOtherAccountsOnly(): void
    {
        $member = $this->member();
        $admin = $this->admin();

        $html = Livewire::actingAs($admin)->test(UserTable::class)->html();

        $this->assertStringContainsString(
            'wire:then="confirmDeletion(' . $member->id . ')"',
            $this->rowOf($html, $member),
        );
        $this->assertStringNotContainsString('confirmDeletion(', $this->rowOf($html, $admin));
        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * Die Prüfung für den Knopf läuft ohne das Konto. Mit dem Konto schriebe jede Zeile eine Ablehnung ins
     * Audit-Log. Das Recht zum Freischalten hält die Spalte offen, der Knopf hängt trotzdem an seinem Recht.
     */
    #[Test]
    public function deleteButtonIsHiddenAndUnloggedWithoutPermission(): void
    {
        $this->member();
        $approver = $this->viewer();
        $approver->givePermissionTo(PermissionName::USERS_APPROVE->value);
        Activity::query()->delete();

        Livewire::actingAs($approver)
            ->test(UserTable::class)
            ->assertSee(__('app.users_actions'))
            ->assertDontSee(__('app.users_delete'))
            ->assertDontSeeHtml('confirmDeletion(');

        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * Mit dem Recht zum Löschen allein erscheint die Spalte samt Passwortdialog, die übrigen Knöpfe hängen an
     * ihren Rechten.
     */
    #[Test]
    public function otherButtonsAreHiddenNextToDeletion(): void
    {
        User::factory()->unapproved()->create();
        $deleter = $this->viewer();
        $deleter->givePermissionTo(PermissionName::USERS_DELETE->value);

        Livewire::actingAs($deleter)
            ->test(UserTable::class)
            ->assertSeeHtml('confirmDeletion(')
            ->assertSeeHtml('id="confirm-password-user-table"')
            ->assertDontSeeHtml('wire:click="approve(')
            ->assertDontSeeHtml('manageRoles(');
    }

    /**
     * Ohne Knopf bleibt der Aufruf über einen manipulierten Wire-Request. Die Ablehnung kommt mit dem
     * Konto ins Audit-Log.
     */
    #[Test]
    public function openingDialogWithoutPermissionIsForbiddenAndLogged(): void
    {
        $member = $this->member();
        $viewer = $this->viewer();

        Livewire::actingAs($viewer)
            ->test(UserTable::class)
            ->call('confirmDeletion', $member->id)
            ->assertForbidden();

        $this->assertDeniedOnce($viewer, $member);
    }

    #[Test]
    public function deletionWithoutPermissionIsForbiddenAndLogged(): void
    {
        $member = $this->member();
        $viewer = $this->viewer();
        $this->confirmPassword();

        Livewire::actingAs($viewer)
            ->test(UserTable::class)
            ->set('confirmingDeletionFor', $member->id)
            ->call('deleteAccount')
            ->assertForbidden();

        $this->assertNotNull(User::query()->find($member->id));
        $this->assertDeniedOnce($viewer, $member);
    }

    /**
     * Sonst könnte sich der letzte Admin selbst aussperren.
     */
    #[Test]
    public function ownAccountDialogIsForbiddenAndLogged(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->call('confirmDeletion', $admin->id)
            ->assertForbidden();

        $this->assertDeniedOnce($admin, $admin);
    }

    #[Test]
    public function ownAccountDeletionIsForbiddenAndLogged(): void
    {
        $admin = $this->admin();
        $this->confirmPassword();

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->set('confirmingDeletionFor', $admin->id)
            ->call('deleteAccount')
            ->assertForbidden();

        $this->assertNotNull(User::query()->find($admin->id));
        $this->assertDeniedOnce($admin, $admin);
    }

    /**
     * Ein zweiter Admin war schneller. Das Konto wird nicht ein zweites Mal abgeräumt.
     */
    #[Test]
    public function accountDeletedMeanwhileIsNotDeletedAgain(): void
    {
        $member = $this->member();
        $dialog = $this->dialogFor($this->admin(), $member);
        app(UserSoftDeleterContract::class)->softDelete($member);
        Activity::query()->delete();

        $dialog
            ->call('deleteAccount')
            ->assertNotFound();

        $this->assertSame(0, Activity::query()->count());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /**
     * @return Testable<UserTable>
     */
    private function dialogFor(User $admin, User $account): Testable
    {
        $this->confirmPassword();
        $this->actingAs($admin);

        return Livewire::test(UserTable::class)
            ->call('confirmDeletion', $account->id)
            ->assertSet('confirmingDeletion', true);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Admin']);
        $user->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        return $user;
    }

    /**
     * Darf die Liste sehen, aber nichts löschen.
     */
    private function viewer(): User
    {
        $user = User::factory()->create(['name' => 'Viewer']);
        $user->assignRole(RoleName::MEMBER->value);
        $user->givePermissionTo(PermissionName::USERS_VIEW->value);
        Activity::query()->delete();

        return $user;
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function member(array $attributes = []): User
    {
        $user = User::factory()->create(['name' => 'Mitglied', ...$attributes]);
        $user->assignRole(RoleName::MEMBER->value);
        Activity::query()->delete();

        return $user;
    }

    private function assertDeniedOnce(User $causer, User $target): void
    {
        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($causer->getKey(), $denials[0]->causer_id);
        $this->assertSame(
            [
                'ability' => 'delete',
                'target_type' => $target->getMorphClass(),
                'target_id_hash' => AuditIdHasher::hash($target->id),
            ],
            $denials[0]->properties?->toArray(),
        );
    }

    /**
     * @return array<int, Activity>
     */
    private function authorizationDenials(): array
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::SECURITY->value)
            ->where('event', ActivityEvent::AUTHORIZATION_DENIED->value)
            ->get()
            ->all();
    }

    private function rowOf(string $html, User $user): string
    {
        $matched = preg_match('/wire:key="user-' . $user->id . '".*?<\/tr>/s', $html, $matches);
        $this->assertSame(1, $matched, 'Keine Zeile für das Konto gefunden.');

        return $matches[0];
    }
}
