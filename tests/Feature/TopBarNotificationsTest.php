<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Barre superieure : cloche de notifications et menu profil.
 */
class TopBarNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function notify(User $user, string $title = 'Nouvelle réservation'): void
    {
        Notification::send($user, new class($title) extends BaseNotification
        {
            public function __construct(private string $title) {}

            public function via($notifiable): array
            {
                return ['database'];
            }

            public function toArray($notifiable): array
            {
                return [
                    'title' => $this->title,
                    'message' => 'Votre rendez-vous a été confirmé.',
                ];
            }
        });
    }

    public function test_the_shared_summary_counts_unread_notifications_for_every_role(): void
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->notify($prestataire, 'Profil valide');

        $this->actingAs($prestataire)
            ->get(route('prestataire.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Dashboard')
                ->where('notificationsSummary.unread', 1)
                ->has('notificationsSummary.recent', 1)
                ->where('notificationsSummary.recent.0.title', 'Profil valide')
                ->where('notificationsSummary.recent.0.read', false));
    }

    public function test_the_shared_summary_is_empty_for_a_visitor(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notificationsSummary.unread', 0)
                ->has('notificationsSummary.recent', 0));
    }

    public function test_a_notification_can_be_marked_as_read_from_any_role(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $this->notify($client, 'Nouvelle reservation');

        $notificationId = $client->notifications()->firstOrFail()->id;

        $this->actingAs($client)
            ->from(route('client.dashboard'))
            ->post(route('notifications.read', $notificationId))
            ->assertRedirect();

        $this->assertNotNull($client->fresh()->notifications()->firstOrFail()->read_at);

        $this->actingAs($client)
            ->get(route('client.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notificationsSummary.unread', 0)
                ->where('notificationsSummary.recent.0.read', true));
    }

    public function test_the_notifications_page_is_available_to_every_authenticated_role(): void
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->notify($prestataire, 'Profil valide');

        $this->actingAs($prestataire)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications.data', 1));
    }

    public function test_a_visitor_cannot_reach_the_notifications_page(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }
}
