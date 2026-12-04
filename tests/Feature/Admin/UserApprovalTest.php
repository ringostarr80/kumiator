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
use App\Notifications\AccountApprovedNotification;
use App\Services\Audit\AuditIdHasher;
use App\Services\User\Contracts\UserApproverContract;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserApprovalTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function approvalUnlocksTheAccount(): void
    {
        $pending = $this->pending();

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('approve', $pending->id)
            ->assertOk();

        $this->assertTrue($pending->fresh()?->isApproved());
    }

    #[Test]
    public function approvalIsLoggedWithAdminAsCauser(): void
    {
        $pending = $this->pending();
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(UserTable::class)->call('approve', $pending->id);

        $entries = Activity::query()->get()->all();
        $this->assertCount(1, $entries);
        $this->assertSame(ActivityEvent::USER_APPROVED->value, $entries[0]->event);
        $this->assertSame($pending->getKey(), $entries[0]->subject_id);
        $this->assertSame($admin->getMorphClass(), $entries[0]->causer_type);
        $this->assertSame($admin->getKey(), $entries[0]->causer_id);
    }

    #[Test]
    public function approvalTellsTheMemberByMail(): void
    {
        $pending = $this->pending();

        Livewire::actingAs($this->admin())->test(UserTable::class)->call('approve', $pending->id);

        Notification::assertSentTo($pending, AccountApprovedNotification::class);
    }

    /**
     * Mit dem nächsten Request verschwindet die Meldung, sonst stünde sie nach jedem Blättern noch da.
     */
    #[Test]
    public function approvalIsConfirmedOnce(): void
    {
        $pending = $this->pending();
        $confirmation = __('app.users_approve_success', ['name' => $pending->name]);

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('approve', $pending->id)
            ->assertSee($confirmation)
            ->set('pending', true)
            ->assertDontSee($confirmation);
    }

    /**
     * Ein zweiter Admin war schneller. Die Liste zeigte das Konto noch als wartend.
     */
    #[Test]
    public function accountApprovedMeanwhileOnlyShowsHint(): void
    {
        $pending = $this->pending();
        $component = Livewire::actingAs($this->admin())->test(UserTable::class);
        app(UserApproverContract::class)->approve(User::findOrFail($pending->id));
        Activity::query()->delete();

        $component
            ->call('approve', $pending->id)
            ->assertSee(__('app.users_already_approved', ['name' => $pending->name]))
            ->assertDontSee(__('app.users_approve_success', ['name' => $pending->name]));

        $this->assertSame(0, Activity::query()->count());
        Notification::assertSentToTimes($pending, AccountApprovedNotification::class, 1);
    }

    /**
     * Im Filter verschwindet das freigeschaltete Konto. War es das einzige auf der letzten Seite, stünde
     * sonst auf der leeren Seite, dass kein Konto wartet.
     */
    #[Test]
    public function approvingTheOnlyAccountOnTheLastPageShowsThePreviousPage(): void
    {
        for ($i = 1; $i <= 26; $i++) {
            User::factory()->unapproved()->create(['name' => sprintf('Konto %02d', $i)]);
        }

        $last = User::query()->where('name', 'Konto 26')->firstOrFail();

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->set('pending', true)
            ->call('gotoPage', 2)
            ->call('approve', $last->id)
            ->assertSet('paginators.page', 1)
            ->assertSee('Konto 25')
            ->assertDontSee(__('app.users_none_pending'));
    }

    #[Test]
    public function approveButtonIsShownOnlyForPendingAccounts(): void
    {
        $pending = $this->pending();
        $approved = User::factory()->create();

        $html = Livewire::actingAs($this->admin())->test(UserTable::class)->html();

        $this->assertStringContainsString(
            'wire:click="approve(' . $pending->id . ')"',
            $this->rowOf($html, $pending),
        );
        $this->assertStringNotContainsString('wire:click="approve(', $this->rowOf($html, $approved));
    }

    /**
     * Die Prüfung für den Knopf läuft ohne das Konto. Mit dem Konto schriebe jede Zeile eine Ablehnung ins
     * Audit-Log.
     */
    #[Test]
    public function approveButtonIsHiddenAndUnloggedWithoutPermission(): void
    {
        $this->pending();

        Livewire::actingAs($this->viewer())
            ->test(UserTable::class)
            ->assertDontSee(__('app.users_actions'))
            ->assertDontSeeHtml('wire:click="approve(');

        $this->assertSame([], $this->authorizationDenials());
    }

    /**
     * Das Recht für Rollen hält die Spalte offen, der Knopf hängt trotzdem an seinem Recht.
     */
    #[Test]
    public function approveButtonIsHiddenNextToRolesWithoutPermission(): void
    {
        $this->pending();
        $user = $this->viewer();
        $user->givePermissionTo(PermissionName::USERS_ASSIGN_ROLES->value);

        Livewire::actingAs($user)
            ->test(UserTable::class)
            ->assertSee(__('app.users_change_roles'))
            ->assertDontSeeHtml('wire:click="approve(');
    }

    /**
     * Ohne Knopf bleibt der Aufruf über einen manipulierten Wire-Request. Die Ablehnung kommt mit dem
     * Konto ins Audit-Log.
     */
    #[Test]
    public function approvalWithoutPermissionIsForbiddenAndLogged(): void
    {
        $pending = $this->pending();
        $viewer = $this->viewer();

        Livewire::actingAs($viewer)
            ->test(UserTable::class)
            ->call('approve', $pending->id)
            ->assertForbidden();

        $this->assertFalse($pending->fresh()?->isApproved());
        $denials = $this->authorizationDenials();
        $this->assertCount(1, $denials);
        $this->assertSame($viewer->getKey(), $denials[0]->causer_id);
        $this->assertSame(
            [
                'ability' => 'approve',
                'target_type' => $pending->getMorphClass(),
                'target_id_hash' => AuditIdHasher::hash($pending->id),
            ],
            $denials[0]->properties?->toArray(),
        );
    }

    #[Test]
    public function deletedAccountCannotBeApproved(): void
    {
        $pending = $this->pending();
        $pending->deleteOrFail();

        Livewire::actingAs($this->admin())
            ->test(UserTable::class)
            ->call('approve', $pending->id)
            ->assertNotFound();

        $this->assertNull(User::withTrashed()->findOrFail($pending->id)->approved_at);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::ADMIN->value);
        Activity::query()->delete();

        return $user;
    }

    /**
     * Darf die Liste sehen, aber nicht freischalten.
     */
    private function viewer(): User
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::MEMBER->value);
        $user->givePermissionTo(PermissionName::USERS_VIEW->value);
        Activity::query()->delete();

        return $user;
    }

    private function pending(): User
    {
        $user = User::factory()->unapproved()->create();
        Activity::query()->delete();

        return $user;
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
