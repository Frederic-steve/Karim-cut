<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Mise en forme et tri des notifications d'un utilisateur.
 *
 * Source unique de vérité partagée par la prop Inertia `notificationsSummary`
 * (cloche de la barre supérieure) et par la page « Centre de notifications ».
 *
 * Le tri est fait en PHP et non en SQL : la colonne `created_at` de la table
 * `notifications` est à la seconde, deux notifications créées dans la même
 * seconde seraient donc rendues dans un ordre arbitraire. La charge utile
 * porte un marqueur `sent_at` à la micro-seconde qui départage les ex æquo.
 */
final class NotificationFeed
{
    /**
     * Nombre de notifications renvoyées par la cloche.
     */
    public const RECENT_LIMIT = 5;

    /**
     * Fenêtre lue en base avant tri (surdimensionnée pour absorber les
     * notifications partageant la même seconde).
     */
    private const FETCH_WINDOW = 100;

    /**
     * Nombre de notifications affichées par page dans le centre de
     * notifications.
     */
    public const PAR_PAGE = 20;

    /**
     * Notifications formatées, de la plus récente à la plus ancienne.
     *
     * @return list<array<string, mixed>>
     */
    public static function for(User $user, int $limit = self::RECENT_LIMIT): array
    {
        $notifications = $user->notifications()
            ->latest()
            ->limit(max(self::FETCH_WINDOW, $limit))
            ->get();

        return self::format(self::sort($notifications), $limit);
    }

    /**
     * Notifications formatées, de la plus récente à la plus ancienne (page).
     *
     * @return list<array<string, mixed>>
     */
    public static function all(User $user): array
    {
        return self::for($user, self::FETCH_WINDOW);
    }

    /**
     * Notifications de l'utilisateur, paginées côté serveur.
     *
     * Le tri reste fait en PHP : la fenêtre lue en base est élargie pour
     * absorber les notifications partageant la même seconde, puis la tranche
     * demandée est extraite du flux trié. Les éléments et leurs clés sont
     * identiques à ceux renvoyés par `for()`.
     */
    public static function paginate(User $user, int $perPage = self::PAR_PAGE): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage();
        $total = $user->notifications()->count();

        // La fenêtre couvre la page demandée et déborde d'une page pour
        // absorber les ex æquo de `created_at` départagés par `sent_at`.
        $window = max(self::FETCH_WINDOW, ($page * $perPage) + $perPage);

        $notifications = $user->notifications()
            ->latest()
            ->limit($window)
            ->get();

        $items = self::format(
            self::sort($notifications)->slice(($page - 1) * $perPage, $perPage)->values(),
            $perPage
        );

        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }

    /**
     * @param  EloquentCollection<int, DatabaseNotification>  $notifications
     * @return Collection<int, DatabaseNotification>
     */
    private static function sort(EloquentCollection $notifications): Collection
    {
        return $notifications->sortByDesc(function ($notification): float {
            $data = $notification->data ?? [];

            if (isset($data['sent_at'])) {
                return (float) $data['sent_at'];
            }

            // Notification antérieure à l'introduction du marqueur `sent_at`.
            return (float) ($notification->created_at?->getTimestamp() ?? 0);
        })->values();
    }

    /**
     * @param  Collection<int, DatabaseNotification>  $notifications
     * @return list<array<string, mixed>>
     */
    private static function format(Collection $notifications, int $limit): array
    {
        return $notifications->take($limit)->map(function (DatabaseNotification $notification): array {
            $data = $notification->data ?? [];
            $params = (array) ($data['params'] ?? []);

            return [
                'id' => $notification->id,
                // Le titre et le message sont retraduits dans la langue du
                // lecteur : les notifications enregistrees en francais
                // restent lisibles et les plus recentes suivent la langue
                // active. Une notification sans cle (ancienne donnee) garde
                // le texte enregistre.
                'title' => Libelle::notif(
                    (string) ($data['title_key'] ?? ''),
                    $params,
                    (string) ($data['title'] ?? 'Notification')
                ),
                'message' => Libelle::notif(
                    (string) ($data['message_key'] ?? ''),
                    $params,
                    (string) ($data['message'] ?? '')
                ),
                'type' => $data['type'] ?? 'info',
                'url' => $data['url'] ?? null,
                'read' => ! is_null($notification->read_at),
                'created_at' => $notification->created_at
                    ? Libelle::date($notification->created_at, 'd M Y H:i')
                    : null,
            ];
        })->all();
    }
}
