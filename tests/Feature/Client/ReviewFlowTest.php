<?php

namespace Tests\Feature\Client;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Tests\TestCase;

class ReviewFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_leave_review_for_completed_booking(): void
    {
        $client = User::factory()->create([
            'role' => 'client',
        ]);

        $prestataire = User::factory()->create([
            'role' => 'prestataire',
        ]);

        $commande = Commande::create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'montant' => 12000,
            'frais_deplacement' => 0,
            'montant_total' => 12000,
            'commission_plateforme' => 600,
            'date_rendez_vous' => now()->addDay(),
            'statut' => 'terminee',
        ]);

        $this->actingAs($client)
            ->post(route('client.commandes.avis.store', $commande), [
                'note' => 5,
                'commentaire' => 'Très bon service, très professionnel.',
            ])
            ->assertRedirect(route('client.avis'));

        $this->assertDatabaseHas('reviews', [
            'commande_id' => $commande->id,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'note' => 5,
        ]);
    }

    public function test_client_notification_center_renders(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        NotificationFacade::fake();
        $client->notify(new class extends Notification
        {
            public function via($notifiable): array
            {
                return ['database'];
            }

            public function toArray($notifiable): array
            {
                return [
                    'title' => 'Nouvelle réservation',
                    'message' => 'Votre rendez-vous a été confirmé.',
                ];
            }
        });

        $this->actingAs($client)
            ->get(route('client.notifications'))
            ->assertOk();
    }
}
