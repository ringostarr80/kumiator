<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\PermissionName;
use App\Models\User;
use App\Services\Audit\Contracts\AuthorizationAuditorContract;
use App\Services\User\Contracts\UserApproverContract;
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
    use WithPagination;

    private const int PER_PAGE = 25;

    /**
     * In der URL, damit der Link in der Mail an die Freischaltenden den Filter setzen kann.
     */
    #[Url]
    public bool $pending = false;

    private AuthorizationAuditorContract $authorizationAuditor;

    private UserApproverContract $approver;

    public function boot(AuthorizationAuditorContract $authorizationAuditor, UserApproverContract $approver): void
    {
        $this->authorizationAuditor = $authorizationAuditor;
        $this->approver = $approver;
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
