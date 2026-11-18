<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
     * @param  EloquentCollection<int, \Illuminate\Notifications\DatabaseNotification>  $notifications
     * @return Collection<int, \Illuminate\Notifications\DatabaseNotification>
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
     * @param  Collection<int, \Illuminate\Notifications\DatabaseNotification>  $notifications
     * @return list<array<string, mixed>>
     */
    private static function format(Collection $notifications, int $limit): array
    {
        return $notifications->take($limit)->map(fn ($notification): array => [
            'id' => $notification->id,
            'title' => $notification->data['title'] ?? 'Notification',
            'message' => $notification->data['message'] ?? '',
            'type' => $notification->data['type'] ?? 'info',
            'url' => $notification->data['url'] ?? null,
            'read' => ! is_null($notification->read_at),
            'created_at' => $notification->created_at?->format('d M Y H:i'),
        ])->all();
    }
}
