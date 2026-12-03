<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\PermissionName;
use App\Enums\RoleChangeResult;
use App\Enums\RoleName;
use App\Livewire\Profile\Concerns\RequiresFreshPasswordConfirmation;
use App\Models\User;
use App\Services\Audit\Contracts\AuthorizationAuditorContract;
use App\Services\User\Contracts\UserApproverContract;
use App\Services\User\Contracts\UserRoleManagerContract;
use App\Services\User\Contracts\UserSoftDeleterContract;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Prüft in der Komponente statt per `can:`-Middleware an der Route, damit die Ablehnung ins Audit kommt
 * (ADR-0007, „Audit“). Ohne Datensatz erfasst der `Gate::after`-Hook sie nicht, deshalb schreibt die
 * Komponente sie selbst.
 */
final class UserTable extends Component
{
    use RequiresFreshPasswordConfirmation;
    use WithPagination;

    private const int PER_PAGE = 25;

    /**
     * In der URL, damit der Link in der Mail an die Freischaltenden den Filter setzen kann.
     */
    #[Url]
    public bool $pending = false;

    public bool $managingRoles = false;

    /**
     * Kommt vom Client. Jede Änderung prüft das Konto deshalb neu.
     */
    public ?int $managingRolesFor = null;

    public bool $confirmingDeletion = false;

    /**
     * Kommt vom Client. Das Löschen prüft das Konto deshalb neu.
     */
    public ?int $confirmingDeletionFor = null;

    private AuthorizationAuditorContract $authorizationAuditor;

    private UserApproverContract $approver;

    private UserRoleManagerContract $roleManager;

    private UserSoftDeleterContract $softDeleter;

    public function boot(
        AuthorizationAuditorContract $authorizationAuditor,
        UserApproverContract $approver,
        UserRoleManagerContract $roleManager,
        UserSoftDeleterContract $softDeleter,
    ): void {
        $this->authorizationAuditor = $authorizationAuditor;
        $this->approver = $approver;
        $this->roleManager = $roleManager;
        $this->softDeleter = $softDeleter;
    }

    public function mount(): void
    {
        $this->denyUnlessAuthorized();
    }

    /**
     * Folge-Requests laufen ohne `mount()`. Ohne diese Prüfung zeigte eine offene Seite die Konten nach
     * einem Entzug des Rechts weiter.
     */
    public function hydrate(): void
    {
        $this->denyUnlessAuthorized();
    }

    /**
     * Mit dem Filter beginnt eine andere Liste. Ohne Rücksprung landete man mitten in ihr.
     */
    public function updatedPending(): void
    {
        $this->resetPage();
    }

    public function approve(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('approve', $user);

        $message = $this->approver->approve($user)
            ? 'app.users_approve_success'
            : 'app.users_already_approved';
        session()->flash('users_status', __($message, ['name' => $user->name]));
    }

    /**
     * Der Dialog ändert noch nichts. Die Passwortbestätigung davor erspart nur, dass schon der erste Klick
     * darin abgewiesen wird, gefordert wird sie von jeder Änderung.
     */
    public function manageRoles(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('assignRoles', $user);

        $this->managingRolesFor = $user->id;
        $this->managingRoles = true;
    }

    public function assignRole(RoleName $role): void
    {
        $user = $this->authorizeChange('assignRoles', $this->managingRolesFor);

        if ($user === null) {
            return;
        }

        $message = $this->roleManager->assign($user, $role->value) === RoleChangeResult::CHANGED
            ? 'app.users_role_assigned'
            : 'app.users_role_already_assigned';
        $this->flashRoleStatus($message, $user, $role);
    }

    public function revokeRole(RoleName $role): void
    {
        $user = $this->authorizeChange('assignRoles', $this->managingRolesFor);

        if ($user === null) {
            return;
        }

        $message = match ($this->roleManager->revoke($user, $role->value)) {
            RoleChangeResult::CHANGED => 'app.users_role_revoked',
            RoleChangeResult::LAST_ROLE => 'app.users_role_last',
            default => 'app.users_role_not_assigned',
        };
        $this->flashRoleStatus($message, $user, $role);
    }

    /**
     * Die Rückfrage ist die letzte Hürde vor dem Löschen, nicht die einzige. Die Passwortbestätigung davor
     * fordert das Löschen selbst noch einmal.
     */
    public function confirmDeletion(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize('delete', $user);

        $this->confirmingDeletionFor = $user->id;
        $this->confirmingDeletion = true;
    }

    public function deleteAccount(): void
    {
        $user = $this->authorizeChange('delete', $this->confirmingDeletionFor);

        if ($user === null) {
            return;
        }

        $this->softDeleter->softDelete($user);

        $this->confirmingDeletion = false;
        session()->flash('users_status', __('app.users_deleted', ['name' => $user->name]));
    }

    public function render(): View
    {
        $users = $this->loadUsers();

        // Hinter der letzten Seite landet man über einen alten Link oder wenn im Filter das letzte Konto der
        // letzten Seite freigeschaltet wird. Die leere Seite meldete sonst, dass kein Konto wartet.
        if ($users->currentPage() > $users->lastPage()) {
            $this->setPage($users->lastPage());
            $users = $this->loadUsers();
        }

        return view('livewire.admin.user-table', [
            'users' => $users,
            // Einmal und ohne Konto: Mit dem Konto schriebe jede Zeile eine Ablehnung ins Audit-Log.
            'canApprove' => Gate::allows('approve', User::class),
            'canAssignRoles' => Gate::allows('assignRoles', User::class),
            'canDelete' => Gate::allows('delete', User::class),
            'roleAccount' => $this->managingRoles
                ? User::query()->with('roles')->find($this->managingRolesFor)
                : null,
            'deletionAccount' => $this->confirmingDeletion
                ? User::query()->find($this->confirmingDeletionFor)
                : null,
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    private function loadUsers(): LengthAwarePaginator
    {
        $query = User::query()->with('roles');

        if ($this->pending) {
            $query->whereNull('approved_at');
        }

        // Die ID als zweites Kriterium, damit gleichnamige Konten beim Blättern nicht springen.
        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * Das Recht zuerst, damit eine Ablehnung ins Audit kommt, auch wenn die Bestätigung fehlt.
     *
     * Eine abgelaufene Bestätigung endet ohne 403: Die Frist läuft ab der Bestätigung, nicht ab dem Öffnen
     * des Dialogs, und trifft deshalb oft schon den ersten Klick darin. Der Hinweis führt zurück zum Knopf in
     * der Liste, der wieder abfragt.
     */
    private function authorizeChange(string $ability, ?int $userId): ?User
    {
        $user = User::query()->findOrFail($userId);

        Gate::authorize($ability, $user);

        if (!$this->passwordIsConfirmed(self::FRESH_CONFIRMATION_SECONDS)) {
            $this->managingRoles = false;
            $this->confirmingDeletion = false;
            session()->flash('users_status', __('app.users_confirmation_expired'));

            return null;
        }

        return $user;
    }

    private function flashRoleStatus(string $message, User $user, RoleName $role): void
    {
        session()->flash('roles_status', __($message, ['name' => $user->name, 'role' => $role->value]));
    }

    private function denyUnlessAuthorized(): void
    {
        if (Gate::denies('viewAny', User::class)) {
            // Das Recht statt `viewAny`: Ohne Datensatz fehlt im Eintrag der Typ, `viewAny` allein
            // sagte nicht, worauf die Prüfung lief.
            $this->authorizationAuditor->recordSubjectlessDenial(Auth::user(), PermissionName::USERS_VIEW->value);

            throw new AuthorizationException();
        }
    }
}
