<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $notifications = $user->notifications()->latest()->get()->map(function ($notification) {
            $data = $notification->data ?? [];

            return [
                'id' => $notification->id,
                'title' => $data['title'] ?? 'Notification',
                'message' => $data['message'] ?? '',
                'type' => $data['type'] ?? 'info',
                'read' => ! is_null($notification->read_at),
                'created_at' => $notification->created_at?->format('d M Y H:i'),
            ];
        })->all();

        return Inertia::render('Client/Notifications', [
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(string $id): RedirectResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $user->unreadNotifications()
            ->where('id', $id)
            ->update(['read_at' => now()]);

        return back();
    }
}
