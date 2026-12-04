<?php

declare(strict_types=1);

namespace App\Console\Commands\Role;

use App\Console\Commands\Command;
use App\Enums\RoleChangeResult;
use App\Models\User;
use App\Services\User\Contracts\UserRoleManagerContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;

/**
 * Die letzte Rolle bleibt, weil laut ADR-0007 jedes Konto mindestens eine
 * Rolle hat. Wer sie ersetzen will, weist zuerst die neue zu.
 */
#[Signature('role:revoke')]
#[Description('Entzieht einem Benutzer eine Rolle')]
class Revoke extends Command
{
    public function __construct(private readonly UserRoleManagerContract $roleManager)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $title = __('commands.revoke_role.title');
        $this->info($title);
        $this->line(str_repeat('-', mb_strlen($title)));

        /** @var string $email */
        $email = $this->ask(__('commands.common.ask_email')) ?? '';

        $user = User::queryByEmail($email)->first();

        if ($user === null) {
            $this->error(__('commands.common.not_found', ['email' => $email]));

            return self::FAILURE;
        }

        // Zur Auswahl stehen nur Rollen des Kontos. Spatie meldet den Entzug
        // auch ohne Änderung, eine fremde Rolle ergäbe einen Scheineintrag im Audit.
        /** @var list<string> $roles */
        $roles = $user->roles()->orderBy('name')->pluck('name')->toArray();

        if ($roles === []) {
            $this->error(__('commands.revoke_role.no_roles', [
                'name' => $user->name,
                'email' => $user->email,
            ]));

            return self::FAILURE;
        }

        if (count($roles) === 1) {
            return $this->refuseLastRole($user, $roles[0]);
        }

        /** @var string $roleName */
        $roleName = $this->choice(__('commands.revoke_role.ask_role'), $roles);

        $result = $this->roleManager->revoke($user, $roleName);

        if ($result === RoleChangeResult::NOT_ASSIGNED) {
            $this->warn(__('commands.revoke_role.not_assigned', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
            ]));

            return self::SUCCESS;
        }

        if ($result === RoleChangeResult::LAST_ROLE) {
            return $this->refuseLastRole($user, $roleName);
        }

        $this->info(__('commands.revoke_role.success', [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $roleName,
        ]));

        return self::SUCCESS;
    }

    private function refuseLastRole(User $user, string $role): int
    {
        $this->error(__('commands.revoke_role.last_role', [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role,
        ]));

        return self::FAILURE;
    }
}
