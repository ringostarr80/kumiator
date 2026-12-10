<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Ein gewöhnlicher Link markiert auch bei Strg/Cmd-Klick, Mittelklick und „Link in neuem Tab öffnen“, ein Klick-Handler
 * nur beim einfachen Klick. Als GET-Ziel taugt der Link nur in der Anwendung: In einer Mail riefe ihn schon ein
 * Link-Scanner auf und markierte Hinweise, die niemand gesehen hat.
 */
final class OpenNotificationController extends Controller
{
    public function __invoke(string $id): RedirectResponse
    {
        $user = Auth::user() ?? abort(Response::HTTP_UNAUTHORIZED);
        $notification = $user->notifications()->whereKey($id)->firstOrFail();

        $notification->markAsRead();

        return redirect($notification->url());
    }
}
