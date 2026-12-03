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

    private AuthorizationAuditorContract $authorizationAuditor;

    private UserApproverContract $approver;

    private UserRoleManagerContract $roleManager;

    public function boot(
        AuthorizationAuditorContract $authorizationAuditor,
        UserApproverContract $approver,
        UserRoleManagerContract $roleManager,
    ): void {
        $this->authorizationAuditor = $authorizationAuditor;
        $this->approver = $approver;
        $this->roleManager = $roleManager;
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
     * Der Dialog ändert noch nichts. Die Passwortbestätigung davor erspart nur das 403 beim ersten Klick
     * darin, gefordert wird sie von jeder Änderung.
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
        $user = $this->authorizeRoleChange();

        $message = $this->roleManager->assign($user, $role->value) === RoleChangeResult::CHANGED
            ? 'app.users_role_assigned'
            : 'app.users_role_already_assigned';
        $this->flashRoleStatus($message, $user, $role);
    }

    public function revokeRole(RoleName $role): void
    {
        $user = $this->authorizeRoleChange();

        $message = match ($this->roleManager->revoke($user, $role->value)) {
            RoleChangeResult::CHANGED => 'app.users_role_revoked',
            RoleChangeResult::LAST_ROLE => 'app.users_role_last',
            default => 'app.users_role_not_assigned',
        };
        $this->flashRoleStatus($message, $user, $role);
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
            'roleAccount' => $this->managingRoles
                ? User::query()->with('roles')->find($this->managingRolesFor)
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
     */
    private function authorizeRoleChange(): User
    {
        $user = User::query()->findOrFail($this->managingRolesFor);

        Gate::authorize('assignRoles', $user);
        $this->ensurePasswordIsConfirmed(self::FRESH_CONFIRMATION_SECONDS);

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
