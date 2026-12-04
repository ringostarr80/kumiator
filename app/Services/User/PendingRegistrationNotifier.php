<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Enums\PermissionName;
use App\Models\User;
use App\Notifications\RegistrationAwaitingApprovalNotification;
use App\Services\User\Contracts\PendingRegistrationNotifierContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;

final class PendingRegistrationNotifier implements PendingRegistrationNotifierContract
{
    public function notify(User $user): void
    {
        if ($user->isApproved()) {
            return;
        }

        // Ohne `users.view` endete der Link in der Mail im 403.
        $approvers = User::query()
            ->where(static fn (Builder $query): Builder => self::holding($query, PermissionName::USERS_VIEW))
            ->where(static fn (Builder $query): Builder => self::holding($query, PermissionName::USERS_APPROVE))
            ->get();

        // Ausgelöst wird der Versand im Request des Registranten, dessen Sprache sonst auch für die Admins
        // gälte.
        Notification::send(
            $approvers,
            (new RegistrationAwaitingApprovalNotification())->locale(Config::string('app.default_locale')),
        );
    }

    /**
     * Über die Relationen statt Spaties `permission()`-Scope: Der wirft, solange der Seeder das Recht nicht
     * angelegt hat, und bräche damit die Registrierung ab.
     *
     * @param Builder<User> $query
     * @return Builder<User>
     */
    private static function holding(Builder $query, PermissionName $permission): Builder
    {
        $named = static fn (Builder $query): Builder => $query->where('name', $permission->value);

        return $query
            ->whereHas('permissions', $named)
            ->orWhereHas('roles.permissions', $named);
    }
}
