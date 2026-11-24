<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Notifications croisees entre l'espace client et l'espace professionnel.
 *
 * Verifie que chaque evenement d'un cote produit bien une notification
 * reelle chez l'autre, et que la cloche de la barre superieure la recense.
 */
class BidirectionalNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function prestataire(string $email = 'pro@example.test'): User
    {
        $prestataire = User::factory()->create(['role' => 'prestataire', 'email' => $email]);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => 'valide',
        ]);

        return $prestataire->fresh();
    }

    private function service(User $prestataire): Service
    {
        return Service::factory()->create([
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'prix' => 4500,
            'type_service' => 'salon',
        ]);
    }

    private function reserver(User $client, User $prestataire): Commande
    {
        $service = $this->service($prestataire);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        return Commande::where('client_id', $client->id)->latest('id')->firstOrFail();
    }

    /**
     * Notifications d'un type donne, dans l'ordre de la base.
     */
    private function notificationsOfType(User $user, string $type): Collection
    {
        return $user->notifications()->get()->filter(
            fn ($notification) => ($notification->data['type'] ?? null) === $type
        )->values();
    }

    public function test_a_booking_notifies_the_professional(): void
    {
        $client = User::factory()->create(['role' => 'client', 'name' => 'Aline Client']);
        $prestataire = $this->prestataire();

        $this->reserver($client, $prestataire);

        $notifications = $this->notificationsOfType($prestataire, 'reservation');
        $this->assertCount(1, $notifications);

        $notification = $notifications->first();
        $this->assertSame('Nouvelle demande de réservation', $notification->data['title']);
        $this->assertStringContainsString('Aline Client', $notification->data['message']);
        $this->assertStringContainsString('Coupe classique', $notification->data['message']);
        $this->assertSame(route('prestataire.commandes'), $notification->data['url']);

        // Le client n'est pas notifie de sa propre reservation.
        $this->assertCount(0, $client->notifications()->get());
    }

    public function test_the_professional_decision_notifies_the_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.commandes.update', $commande), ['statut' => 'confirmee'])
            ->assertRedirect();

        $notifications = $this->notificationsOfType($client, 'reservation');
        $this->assertCount(1, $notifications);
        $this->assertSame('Réservation confirmée', $notifications->first()->data['title']);
        $this->assertSame(route('client.commandes'), $notifications->first()->data['url']);
    }

    public function test_a_refused_booking_notifies_the_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.commandes.update', $commande), ['statut' => 'refusee'])
            ->assertRedirect();

        $notifications = $this->notificationsOfType($client, 'reservation');
        $this->assertCount(1, $notifications);
        $this->assertSame('Réservation refusée', $notifications->first()->data['title']);
        $this->assertStringContainsString('refusée', $notifications->first()->data['message']);
    }

    public function test_a_client_message_notifies_the_professional(): void
    {
        $client = User::factory()->create(['role' => 'client', 'name' => 'Aline Client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.messagerie.store', $commande), ['contenu' => 'Bonjour, je passe à 15 h.'])
            ->assertRedirect();

        $notifications = $this->notificationsOfType($prestataire, 'message');
        $this->assertCount(1, $notifications);

        $notification = $notifications->first();
        $this->assertSame('Nouveau message', $notification->data['title']);
        $this->assertStringContainsString('Aline Client', $notification->data['message']);
        $this->assertStringContainsString('je passe à 15 h', $notification->data['message']);
        $this->assertSame(route('prestataire.messagerie.show', $commande->id), $notification->data['url']);

        // Le client n'est pas notifie de son propre message.
        $this->assertCount(0, $this->notificationsOfType($client, 'message')->all());
    }

    public function test_a_professional_message_notifies_the_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($prestataire)
            ->post(route('prestataire.messagerie.store', $commande), ['contenu' => 'Rendez-vous confirmé.'])
            ->assertRedirect();

        $notifications = $this->notificationsOfType($client, 'message');
        $this->assertCount(1, $notifications);
        $this->assertSame('Nouveau message', $notifications->first()->data['title']);
        $this->assertStringContainsString('Rendez-vous confirmé', $notifications->first()->data['message']);
        $this->assertSame(route('client.messagerie.show', $commande->id), $notifications->first()->data['url']);

        // Le professionnel n'est pas notifie de son propre message.
        $this->assertCount(0, $this->notificationsOfType($prestataire, 'message')->all());
    }

    public function test_a_payment_notifies_the_professional_only_once(): void
    {
        $client = User::factory()->create(['role' => 'client', 'name' => 'Aline Client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'mobile_money'])
            ->assertRedirect();

        $notifications = $this->notificationsOfType($prestataire, 'paiement');
        $this->assertCount(1, $notifications);

        $notification = $notifications->first();
        $this->assertSame('Paiement enregistré', $notification->data['title']);
        $this->assertStringContainsString('Aline Client', $notification->data['message']);
        $this->assertStringContainsString('FCFA', $notification->data['message']);
        $this->assertSame(route('prestataire.paiements'), $notification->data['url']);

        // Un second enregistrement est refuse : le paiement existant n'est
        // pas reecrit et aucune nouvelle notification n'est envoyee.
        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'cash'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertCount(1, $this->notificationsOfType($prestataire, 'paiement')->all());
        $this->assertSame(1, Paiement::where('commande_id', $commande->id)->count());
    }

    public function test_the_bell_counts_the_notifications_of_the_recipient(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->reserver($client, $prestataire);

        $this->actingAs($prestataire)
            ->get(route('prestataire.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notificationsSummary.unread', 1)
                ->where('notificationsSummary.recent.0.title', 'Nouvelle demande de réservation')
                ->where('notificationsSummary.recent.0.url', route('prestataire.commandes')));

        // Le client ecrit au professionnel : c'est le professionnel qui est
        // notifie, pas l'auteur.
        $this->actingAs($client)
            ->post(route('client.messagerie.store', $commande), ['contenu' => 'Bonjour.'])
            ->assertRedirect();

        $this->actingAs($prestataire)
            ->get(route('prestataire.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notificationsSummary.unread', 2)
                ->where('notificationsSummary.recent.0.title', 'Nouveau message'));
    }

    public function test_the_notifications_page_lists_the_notifications_with_their_link(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $this->reserver($client, $prestataire);

        $this->actingAs($prestataire)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->has('notifications.data', 1)
                ->where('notifications.data.0.title', 'Nouvelle demande de réservation')
                ->where('notifications.data.0.url', route('prestataire.commandes')));
    }
}
