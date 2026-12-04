<?php

declare(strict_types=1);

namespace App\Console\Commands\Role;

use App\Console\Commands\Command;
use App\Enums\RoleChangeResult;
use App\Models\User;
use App\Services\User\Contracts\UserRoleManagerContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Spatie\Permission\Models\Role;

#[Signature('role:assign')]
#[Description('Weist einem Benutzer eine Rolle zu')]
class Assign extends Command
{
    public function __construct(private readonly UserRoleManagerContract $roleManager)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $title = __('commands.assign_role.title');
        $this->info($title);
        $this->line(str_repeat('-', mb_strlen($title)));

        /** @var string $email */
        $email = $this->ask(__('commands.common.ask_email')) ?? '';

        $user = User::queryByEmail($email)->first();

        if ($user === null) {
            $this->error(__('commands.common.not_found', ['email' => $email]));

            return self::FAILURE;
        }

        /** @var list<string> $roles */
        $roles = Role::orderBy('name')->pluck('name')->toArray();

        if ($roles === []) {
            $this->error(__('commands.assign_role.no_roles'));

            return self::FAILURE;
        }

        /** @var string $roleName */
        $roleName = $this->choice(__('commands.assign_role.ask_role'), $roles);

        if ($this->roleManager->assign($user, $roleName) === RoleChangeResult::ALREADY_ASSIGNED) {
            $this->warn(__('commands.assign_role.already_assigned', [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
            ]));

            return self::SUCCESS;
        }

        $this->info(__('commands.assign_role.success', [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $roleName,
        ]));

        return self::SUCCESS;
    }
}
