<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\ActivityChannel;
use App\Enums\ActivityEvent;
use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Livewire\Admin\UserTable;
use App\Models\Activity;
use App\Models\User;
use App\Services\Audit\AuditIdHasher;
use App\Services\User\Contracts\UserRoleManagerContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ConfirmsPassword;
use Tests\TestCase;

/**
 * Die Tests vergleichen das ganze Rollen-Log des Kontos, weil Spatie die Events auch ohne Änderung feuert:
 * Ein Scheineintrag fiele bei einer Prüfung auf einzelne Einträge nicht auf.
 */
final class UserRoleAssignmentTest extends TestCase
{
    use ConfirmsPassword;
    use RefreshDatabase;

    #[Test]
    public function assigningARoleIsLoggedWithAdminAsCauser(): void
    {
        $member = $this->member();
        $admin = $this->admin();

        $this->dialogFor($admin, $member)
            ->call('assignRole', RoleName::ADMIN->value)
            ->assertOk()
            ->assertSee(__('app.users_role_assigned', ['name' => $member->name, 'role' => RoleName::ADMIN->value]));

        $this->assertSame([RoleName::ADMIN->value, RoleName::MEMBER->value], $this->roleNamesOf($member));
        $this->assertSame(
            [[ActivityEvent::ROLE_ATTACHED->value, [RoleName::ADMIN->value], $admin->getKey()]],
            $this->loggedRoleChanges($member),
        );
    }

    #[Test]
    public function revokingARoleIsLoggedWithAdminAsCauser(): void
    {
        $member = $this->member(RoleName::ADMIN);
        $admin = $this->admin();

        $this->dialogFor($admin, $member)
            ->call('revokeRole', RoleName::ADMIN->value)
            ->assertOk()
            ->assertSee(__('app.users_role_revoked', ['name' => $member->name, 'role' => RoleName::ADMIN->value]));

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
        $this->assertSame(
            [[ActivityEvent::ROLE_DETACHED->value, [RoleName::ADMIN->value], $admin->getKey()]],
            $this->loggedRoleChanges($member),
        );
    }

    /**
     * Ein zweiter Admin war schneller. Der Dialog zeigte noch den alten Stand.
     */
    #[Test]
    public function roleAssignedMeanwhileOnlyShowsHint(): void
    {
        $member = $this->member();
        $dialog = $this->dialogFor($this->admin(), $member);
        app(UserRoleManagerContract::class)->assign($member, RoleName::ADMIN->value);
        Activity::query()->delete();

        $dialog
            ->call('assignRole', RoleName::ADMIN->value)
            ->assertSee(__('app.users_role_already_assigned', [
                'name' => $member->name,
                'role' => RoleName::ADMIN->value,
            ]));

        $this->assertSame([], $this->loggedRoleChanges($member));
    }

    #[Test]
    public function roleRevokedMeanwhileOnlyShowsHint(): void
    {
        $member = $this->member(RoleName::ADMIN);
        $dialog = $this->dialogFor($this->admin(), $member);
        app(UserRoleManagerContract::class)->revoke($member, RoleName::ADMIN->value);
        Activity::query()->delete();

        $dialog
            ->call('revokeRole', RoleName::ADMIN->value)
            ->assertSee(__('app.users_role_not_assigned', ['name' => $member->name, 'role' => RoleName::ADMIN->value]));

        $this->assertSame([], $this->loggedRoleChanges($member));
    }

    /**
     * Laut ADR-0007 hat jedes Konto mindestens eine Rolle.
     */
    #[Test]
    public function lastRoleStays(): void
    {
        $member = $this->member();

        $this->dialogFor($this->admin(), $member)
            ->call('revokeRole', RoleName::MEMBER->value)
            ->assertSee(__('app.users_role_last', ['name' => $member->name, 'role' => RoleName::MEMBER->value]));

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
        $this->assertSame([], $this->loggedRoleChanges($member));
    }

    #[Test]
    public function dialogOffersTheChangeTheAccountAllows(): void
    {
        $member = $this->member();

        $html = $this->dialogFor($this->admin(), $member)->html();

        $this->assertStringContainsString('wire:click="assignRole(\'' . RoleName::ADMIN->value . '\')"', $html);
        $this->assertStringContainsString('wire:click="revokeRole(\'' . RoleName::MEMBER->value . '\')"', $html);
        $this->assertStringNotContainsString('wire:click="revokeRole(\'' . RoleName::ADMIN->value . '\')"', $html);
        $this->assertStringNotContainsString('wire:click="assignRole(\'' . RoleName::MEMBER->value . '\')"', $html);
    }

    #[Test]
    public function dialogFollowsTheChange(): void
    {
        $member = $this->member();

        $html = $this->dialogFor($this->admin(), $member)
            ->call('assignRole', RoleName::ADMIN->value)
            ->html();

        $this->assertStringContainsString('wire:click="revokeRole(\'' . RoleName::ADMIN->value . '\')"', $html);
    }

    /**
     * Eine gekaperte Sitzung soll keine Rechte ausweiten können, ohne das Passwort zu kennen.
     */
    #[Test]
    public function roleChangeRequiresConfirmedPassword(): void
    {
        $member = $this->member();

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('manageRoles', $member->id)
            ->call('assignRole', RoleName::ADMIN->value);

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
    }

    /**
     * Eine neue Rolle wirkt über das Ende der Sitzung hinaus. Die Bestätigung von vor Stunden, mit der die
     * übrigen Bereiche auskommen, reicht deshalb nicht.
     *
     * Die Frist läuft ab der Bestätigung, nicht ab dem Öffnen des Dialogs, und kann schon beim ersten Klick
     * darin abgelaufen sein. Der Dialog schließt sich deshalb mit einem Hinweis, und der nächste Klick auf
     * „Rollen ändern“ fragt wieder ab.
     */
    #[Test]
    public function agedConfirmationNoLongerReachesTheRoleChange(): void
    {
        $member = $this->member();
        $this->confirmPassword(600);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('manageRoles', $member->id)
            ->call('assignRole', RoleName::ADMIN->value)
            ->assertSet('managingRoles', false)
            ->assertSee(__('app.users_confirmation_expired'));

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
    }

    /**
     * Eine gekaperte Sitzung könnte sonst die übrigen Admins aussperren.
     */
    #[Test]
    public function agedConfirmationNoLongerReachesTheRoleRevocation(): void
    {
        $member = $this->member(RoleName::ADMIN);
        $this->confirmPassword(600);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('manageRoles', $member->id)
            ->call('revokeRole', RoleName::ADMIN->value)
            ->assertSet('managingRoles', false)
            ->assertSee(__('app.users_confirmation_expired'));

        $this->assertSame([RoleName::ADMIN->value, RoleName::MEMBER->value], $this->roleNamesOf($member));
    }

    /**
     * Beide Enden des Wegs brauchen dieselbe Frist. Sonst bliebe der Passwortdialog aus, und die Änderung
     * würde abgewiesen, ohne dass das Passwort abgefragt wurde.
     */
    #[Test]
    public function agedConfirmationReopensThePasswordDialog(): void
    {
        $member = $this->member();
        $this->confirmPassword(600);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('startConfirmingPassword', md5('manageRoles(' . $member->id . ')'))
            ->assertSet('confirmingPassword', true)
            ->assertDispatched('confirming-password');
    }

    #[Test]
    public function rolesButtonIsShownForOtherAccountsOnly(): void
    {
        $member = $this->member();
        $admin = $this->admin();

        $html = Livewire::actingAs($admin)->test(UserTable::class)->html();

        $this->assertStringContainsString(
            'wire:then="manageRoles(' . $member->id . ')"',
            $this->rowOf($html, $member),
        );
        $this->assertStringNotContainsString('manageRoles(', $this->rowOf($html, $admin));
        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * Die Prüfung für den Knopf läuft ohne das Konto. Mit dem Konto schriebe jede Zeile eine Ablehnung ins
     * Audit-Log. Das Recht zum Freischalten hält die Spalte offen, der Knopf hängt trotzdem an seinem Recht.
     */
    #[Test]
    public function rolesButtonIsHiddenAndUnloggedWithoutPermission(): void
    {
        $this->member();
        $approver = $this->viewer();
        $approver->givePermissionTo(PermissionName::USERS_APPROVE->value);
        Activity::query()->delete();

        Livewire::actingAs($approver)
            ->test(UserTable::class)
            ->assertSee(__('app.users_actions'))
            ->assertDontSee(__('app.users_change_roles'))
            ->assertDontSeeHtml('manageRoles(');

        $this->assertSame([], $this->authorizationDenials());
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
            ->call('manageRoles', $member->id)
            ->assertForbidden();

        $this->assertDeniedOnce($viewer, $member);
    }

    #[Test]
    public function roleChangeWithoutPermissionIsForbiddenAndLogged(): void
    {
        $member = $this->member();
        $viewer = $this->viewer();
        $this->confirmPassword();

        Livewire::actingAs($viewer)
            ->test(UserTable::class)
            ->set('managingRolesFor', $member->id)
            ->call('assignRole', RoleName::ADMIN->value)
            ->assertForbidden();

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
        $this->assertDeniedOnce($viewer, $member);
    }

    /**
     * Sonst könnte sich der letzte Admin selbst aussperren, und im Web gäbe sich jemand selbst eine Rolle.
     */
    #[Test]
    public function ownAccountDialogIsForbiddenAndLogged(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->call('manageRoles', $admin->id)
            ->assertForbidden();

        $this->assertDeniedOnce($admin, $admin);
    }

    #[Test]
    public function ownAccountRoleChangeIsForbiddenAndLogged(): void
    {
        $admin = $this->admin();
        $this->confirmPassword();

        Livewire::actingAs($admin)
            ->test(UserTable::class)
            ->set('managingRolesFor', $admin->id)
            ->call('revokeRole', RoleName::ADMIN->value)
            ->assertForbidden();

        $this->assertSame([RoleName::ADMIN->value], $this->roleNamesOf($admin));
        $this->assertDeniedOnce($admin, $admin);
    }

    #[Test]
    public function accountDeletedMeanwhileIsNotChanged(): void
    {
        $member = $this->member();
        $dialog = $this->dialogFor($this->admin(), $member);
        $member->deleteOrFail();

        $dialog
            ->call('assignRole', RoleName::ADMIN->value)
            ->assertNotFound();

        $this->assertSame([RoleName::MEMBER->value], $this->roleNamesOf($member));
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
            ->call('manageRoles', $account->id)
            ->assertSet('managingRoles', true);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Admin']);
        $user->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        return $user;
    }

    /**
     * Darf die Liste sehen, aber keine Rollen ändern.
     */
    private function viewer(): User
    {
        $user = User::factory()->create(['name' => 'Viewer']);
        $user->assignRole(RoleName::MEMBER->value);
        $user->givePermissionTo(PermissionName::USERS_VIEW->value);
        Activity::query()->delete();

        return $user;
    }

    private function member(RoleName ...$additionalRoles): User
    {
        $user = User::factory()->create(['name' => 'Mitglied']);
        $user->assignRole(RoleName::MEMBER->value, ...array_map(
            static fn (RoleName $role): string => $role->value,
            $additionalRoles,
        ));
        Activity::query()->delete();

        return $user;
    }

    /**
     * @return list<string>
     */
    private function roleNamesOf(User $user): array
    {
        /** @var list<string> $names */
        $names = User::withTrashed()->findOrFail($user->id)->getRoleNames()->sort()->values()->all();

        return $names;
    }

    /**
     * @return array<int, array{?string, mixed, ?int}>
     */
    private function loggedRoleChanges(User $user): array
    {
        return Activity::query()
            ->where('log_name', ActivityChannel::ROLE->value)
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->orderBy('id')
            ->get()
            ->map(static fn (Activity $activity): array => [
                $activity->event,
                $activity->properties?->get('roles'),
                $activity->causer_id,
            ])
            ->all();
    }

    private function assertDeniedOnce(User $causer, User $target): void
    {
        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($causer->getKey(), $denials[0]->causer_id);
        $this->assertSame(
            [
                'ability' => 'assignRoles',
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
