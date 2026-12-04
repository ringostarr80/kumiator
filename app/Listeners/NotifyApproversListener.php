<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\User;
use App\Services\User\Contracts\PendingRegistrationNotifierContract;
use Illuminate\Auth\Events\Verified;

/**
 * Registrierung: Event-Auto-Discovery wertet den Type-Hint von `handle()` aus.
 */
final class NotifyApproversListener
{
    public function __construct(private readonly PendingRegistrationNotifierContract $notifier)
    {
    }

    public function handle(Verified $event): void
    {
        if (!$event->user instanceof User) {
            return;
        }

        // Wenn `Verified` feuert, ist die Bestätigung schon gespeichert. Ein Fehler hier bräche den auslösenden
        // Vorgang halb ab, eine verlorene Mail fängt dagegen die Liste der wartenden Konten auf.
        try {
            $this->notifier->notify($event->user);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
