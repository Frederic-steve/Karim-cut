<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'notificationsSummary' => fn () => $this->notificationsSummary($request),
        ];
    }

    /**
     * Resume des notifications de l'utilisateur connecte.
     *
     * Alimente la cloche de notifications de la barre superieure : compteur de
     * non-lus et dernieres notifications. Les donnees proviennent de la table
     * `notifications` (modele Laravel `Notifiable`) : aucune valeur n'est
     * inventee.
     *
     * @return array{unread: int, recent: list<array<string, mixed>>}
     */
    private function notificationsSummary(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return ['unread' => 0, 'recent' => []];
        }

        return [
            'unread' => $user->unreadNotifications()->count(),
            'recent' => $user->notifications()
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn ($notification) => [
                    'id' => $notification->id,
                    'title' => $notification->data['title'] ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'type' => $notification->data['type'] ?? 'info',
                    'read' => ! is_null($notification->read_at),
                    'created_at' => $notification->created_at?->format('d M Y H:i'),
                ])
                ->all(),
        ];
    }
}
