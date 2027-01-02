<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Notifications/Index', [
            'notifications' => $request->user()->notifications()->paginate(15)
                ->through(fn (DatabaseNotification $notification) => [
                    'id' => $notification->id,
                    'opportunity' => $notification->data['opportunity'] ?? 'An opportunity',
                    'from' => $notification->data['from'] ?? null,
                    'to' => $notification->data['to'] ?? null,
                    'read' => $notification->read_at !== null,
                    'date' => $notification->created_at->format('Y-m-d H:i'),
                ]),
        ]);
    }

    /** Only the signed-in user's notifications are ever touched. */
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
