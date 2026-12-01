<?php

declare(strict_types=1);

namespace App\Console\Commands\Role;

use App\Console\Commands\Command;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Support\Facades\DB;

/**
 * Die letzte Rolle bleibt, weil laut ADR-0007 jedes Konto mindestens eine
 * Rolle hat. Wer sie ersetzen will, weist zuerst die neue zu.
 */
#[Signature('role:revoke')]
#[Description('Entzieht einem Benutzer eine Rolle')]
class Revoke extends Command
{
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

        // Während der Auswahl kann ein zweiter Lauf eine Rolle entzogen haben. Ohne
        // erneute Prüfung bliebe das Konto ohne Rolle, oder dieselbe Rolle erschiene
        // zweimal als entzogen im Audit. Die Sperre gilt erst nach der Auswahl, damit
        // sie das Konto nicht blockiert, solange jemand tippt.
        $refusal = DB::transaction(function () use ($user, $roleName): ?int {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            /** @var list<string> $current */
            $current = $account->roles()->pluck('name')->all();

            if (!in_array($roleName, $current, true)) {
                $this->warn(__('commands.revoke_role.not_assigned', [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $roleName,
                ]));

                return self::SUCCESS;
            }

            if (count($current) === 1) {
                return $this->refuseLastRole($user, $roleName);
            }

            $account->removeRole($roleName);

            return null;
        });

        if ($refusal !== null) {
            return $refusal;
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
