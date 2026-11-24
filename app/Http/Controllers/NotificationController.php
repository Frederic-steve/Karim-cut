<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\NotificationFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('Notifications/Index', [
            'notifications' => NotificationFeed::paginate($user),
        ]);
    }

    public function markAsRead(string $id): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $user->unreadNotifications()
            ->where('id', $id)
            ->update(['read_at' => now()]);

        return back();
    }
}
