<?php

namespace App\Http\Middleware;

use App\Support\NotificationFeed;
use App\Support\Translations;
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
            'locale' => fn () => app()->getLocale(),
            'locales' => fn () => (array) config('app.locales', ['fr' => 'Français', 'en' => 'English']),
            'translations' => fn () => $this->translations(),
        ];
    }

    /**
     * Libelles de l'interface traduits.
     *
     * Le dictionnaire complet est la fusion de `ui.php` (chaines communes a
     * toute l'interface : navigation, actions, statuts) et des fichiers
     * `pages/*.php` (chaines propres a un domaine de pages).
     *
     * @return array<string, mixed>
     */
    private function translations(): array
    {
        return Translations::for(app()->getLocale());
    }

    /**
     * Resume des notifications de l'utilisateur connecte.
     *
     * Alimente la cloche de notifications de la barre superieure : compteur de
     * non-lus et dernieres notifications. La mise en forme et l'ordre sont
     *delegues a `NotificationFeed` (source unique, partagee avec la page
     * « Centre de notifications ») : aucune valeur n'est inventee.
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
            'recent' => NotificationFeed::for($user),
        ];
    }
}
