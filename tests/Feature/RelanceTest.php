<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Relance;
use App\Models\User;
use App\Notifications\RappelRendezVousNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Relances de rendez-vous (spec §16 « rappel », §38).
 *
 * Le professionnel rappelle ses clients ; la plateforme compose le message et
 * l'archive. Deux garde-fous sont verifies ici : un seul rappel par
 * reservation et par jour, et aucune relance sur une reservation passee ou
 * deja cloturee.
 */
class RelanceTest extends TestCase
{
    use RefreshDatabase;

    private function commande(array $attributs = []): Commande
    {
        return Commande::factory()->create(array_merge([
            'statut' => Commande::STATUT_CONFIRMEE,
            'date_rendez_vous' => now()->addDay()->setTime(15, 0),
        ], $attributs));
    }

    public function test_le_professionnel_relance_un_client_pour_un_rendez_vous_a_venir(): void
    {
        Notification::fake();

        $client = User::factory()->create(['role' => 'client', 'name' => 'Steve Kamdem']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Dégradé',
            'montant_total' => 4000,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('relances', [
            'commande_id' => $commande->id,
            'prestataire_id' => $prestataire->id,
            'client_id' => $client->id,
        ]);

        $relance = Relance::where('commande_id', $commande->id)->firstOrFail();

        // Le message est compose par le serveur : il porte la date, la
        // prestation et le prix reels de la reservation.
        $this->assertStringContainsString('Steve', $relance->message);
        $this->assertStringContainsString('Dégradé', $relance->message);
        $this->assertStringContainsString('4 000 FCFA', $relance->message);

        Notification::assertSentTo(
            $client,
            RappelRendezVousNotification::class,
            fn ($notification) => $notification->prenom === 'Steve'
                && $notification->prestation === 'Dégradé'
                && $notification->prix === '4 000 FCFA'
        );
    }

    public function test_le_message_libre_du_professionnel_est_ajoute_au_rappel(): void
    {
        Notification::fake();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [
                'message' => 'Merci de venir cinq minutes avant l’heure.',
            ])
            ->assertRedirect();

        $relance = Relance::where('commande_id', $commande->id)->firstOrFail();

        $this->assertStringContainsString('Merci de venir cinq minutes avant l’heure.', $relance->message);
    }

    public function test_un_deuxieme_rappel_le_meme_jour_est_refuse(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertRedirect();

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertStatus(409);

        $this->assertSame(1, Relance::where('commande_id', $commande->id)->count());
    }

    public function test_un_rendez_vous_passe_ne_peut_pas_etre_relance(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'date_rendez_vous' => now()->subDay(),
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertStatus(409);

        $this->assertSame(0, Relance::count());
    }

    public function test_une_reservation_cloturee_ne_peut_pas_etre_relancee(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'statut' => Commande::STATUT_TERMINEE,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertStatus(409);

        $this->assertSame(0, Relance::count());
    }

    public function test_un_professionnel_ne_peut_pas_relancer_la_reservation_d_un_autre(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $autre = User::factory()->create(['role' => 'prestataire']);

        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);

        $this->actingAs($autre)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertNotFound();

        $this->assertSame(0, Relance::count());
    }

    public function test_le_message_libre_est_borne_par_le_serveur(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [
                'message' => str_repeat('a', 301),
            ])
            ->assertSessionHasErrors('message');

        $this->assertSame(0, Relance::count());
    }

    public function test_la_page_des_relances_liste_les_rendez_vous_a_venir_et_l_historique(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $commande = $this->commande([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
        ]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.relances'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Prestataire/Relances')
                ->where('commandes.0.id', $commande->id)
                ->where('commandes.0.relance_possible', true)
                ->where('relances', [])
            );

        $this->actingAs($prestataire)
            ->post(route('prestataire.relances.store', $commande), [])
            ->assertRedirect();

        // Apres l'envoi, la reservation reste listee mais n'est plus
        // relançable aujourd'hui, et le rappel figure dans l'historique.
        $this->actingAs($prestataire)
            ->get(route('prestataire.relances'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Prestataire/Relances')
                ->where('commandes.0.relance_possible', false)
                ->where('relances.0.commande_id', $commande->id)
            );
    }
}
