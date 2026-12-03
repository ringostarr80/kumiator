<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\User;
use App\Notifications\AccountApprovedNotification;
use App\Services\User\Contracts\UserApproverContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Setzt `approved_at` und persistiert mit `saveOrFail()`.
 *
 * Kein expliziter Activity-Log-Schreibvorgang: Der `user_approved`-Eintrag
 * entsteht automatisch über den `LogsActivity`-Trait (`approved_at` ist in
 * `User::getActivitylogOptions()->logOnly(...)`) plus den `Activity::saving`-
 * Hook, der `updated` → `user_approved` mappt. Begründung siehe Contract.
 */
final class UserApprover implements UserApproverContract
{
    public function approve(User $user): bool
    {
        $account = DB::transaction(static function () use ($user): ?User {
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($account->isApproved()) {
                return null;
            }

            $account->approved_at = Carbon::now();
            $account->saveOrFail();

            return $account;
        });

        if ($account === null) {
            return false;
        }

        // Erst nach dem Commit, damit keine Mail eine zurückgerollte Freischaltung meldet.
        $account->notify(new AccountApprovedNotification());

        return true;
    }
}
