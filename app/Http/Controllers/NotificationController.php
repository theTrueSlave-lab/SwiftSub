<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * User-facing in-app notifications: full history page + read actions.
 * Rendering happens on page load only (no push / websockets).
 */
class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $this->notifications->pageFor($user, 20),
            'unreadCount'   => $this->notifications->unreadCountFor($user),
        ]);
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        $user = $request->user();

        // Only notifications actually targeted at this user can be acted on.
        abort_unless(
            Notification::active()->forUser($user)->whereKey($notification->id)->exists(),
            404,
        );

        $this->notifications->markRead($user, $notification);

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return back();
    }
}
