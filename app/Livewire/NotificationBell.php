<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Das Postfach in der Navigation (ADR-0009). Es aktualisiert sich beim Seitenaufruf, ohne Polling.
 */
final class NotificationBell extends Component
{
    /**
     * Ohne eigene Seite fürs Postfach zeigt die Liste auch gelesene Hinweise, sonst wäre ein gelesener bis zu
     * seiner Löschung nicht mehr zu finden.
     */
    private const int LIST_SIZE = 10;

    /**
     * Die Glocke rendert nur beim Seitenaufruf. „Alle als gelesen“ darf deshalb nur erfassen, was bis zum letzten
     * Rendern eingetroffen war, sonst gälte ein Hinweis als gelesen, der nie angezeigt wurde.
     */
    #[Locked]
    public ?Carbon $renderedAt = null;

    /**
     * `created_at` kennt nur ganze Sekunden: Ein Hinweis aus der Sekunde des Renderns bleibt im Zweifel ungelesen.
     */
    public function markAllAsRead(): void
    {
        $this->currentUser()->notifications()->unread()
            ->where('created_at', '<', $this->renderedAt)
            ->update(['read_at' => now()]);
    }

    public function render(): View
    {
        $this->renderedAt = now();
        $user = $this->currentUser();

        return view('livewire.notification-bell', [
            'unreadCount' => $user->notifications()->unread()->count(),
            // Ohne eigene Seite ist die Liste der einzige Weg zu einem Hinweis: Ungelesene dürfen nicht hinter
            // gelesenen herausfallen.
            'notifications' => $user->notifications()
                ->reorder()
                ->orderByRaw('read_at IS NULL DESC')
                ->latest()
                ->limit(self::LIST_SIZE)
                ->get(),
        ]);
    }

    private function currentUser(): User
    {
        return Auth::user() ?? abort(Response::HTTP_UNAUTHORIZED);
    }
}
