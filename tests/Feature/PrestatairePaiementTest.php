<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CashPaymentRecordedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Encaissement au salon par le professionnel et revenu reel du professionnel.
 *
 * Deux canaux de paiement coexistent (spec §19) :
 *
 *  - `collecteur` : l'argent est passe par le numero de la plateforme, la
 *    commission est prelevee et le professionnel recoit le net ;
 *  - `direct` : le client a paye le professionnel sur place, l'argent n'est
 *    jamais passe par la plateforme : le professionnel a recu la totalite du
 *    montant.
 *
 * Le revenu du professionnel ne peut donc pas etre la somme des seuls nets :
 * un reglement au salon doit afficher le montant recu, pas le montant
 * amputé d'une commission que la plateforme n'a jamais encaissee.
 */
class PrestatairePaiementTest extends TestCase
{
    use RefreshDatabase;

    private function prestataire(): User
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => 'valide',
        ]);

        return $prestataire->fresh();
    }

    private function service(User $prestataire, array $attributs = []): Service
    {
        return Service::factory()->create(array_merge([
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'prix' => 5000,
            'duree_minutes' => 60,
            'type_service' => 'salon',
            'statut' => 'actif',
        ], $attributs));
    }

    private function commande(User $client, User $prestataire, Service $service): Commande
    {
        $this->actingAs($client)->post(route('client.prestataire.reserver.store', $prestataire), [
            'service_id' => $service->id,
            'date_rendez_vous' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('client.commandes'));

        return Commande::where('client_id', $client->id)->firstOrFail();
    }

    public function test_le_professionnel_peut_encaisser_un_reglement_recu_au_salon(): void
    {
        Notification::fake();

        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($prestataire)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        // L'argent est reste chez le professionnel : le canal est « direct ».
        $this->assertSame('especes', $paiement->moyen_paiement);
        $this->assertSame(Paiement::CANAL_DIRECT, $paiement->canal);
        $this->assertSame(Paiement::STATUT_PAYE, $paiement->statut);

        // Le montant est recalcule par le serveur, jamais repris du navigateur.
        // Reglement au salon : la plateforme ne preleve rien, le professionnel
        // garde la totalite du montant (spec §19, modele A).
        $this->assertSame(5000.0, (float) $paiement->montant);
        $this->assertSame(0.0, (float) $paiement->commission);
        $this->assertSame(5000.0, (float) $paiement->montant_net);

        // La commande passe en « confirmee ».
        $this->assertSame(Commande::STATUT_CONFIRMEE, $commande->fresh()->statut);

        // Le client est prevenu que son reglement a ete enregistre.
        Notification::assertSentTo(
            $client,
            CashPaymentRecordedNotification::class,
            fn ($notification) => $notification->montant === '5 000 FCFA'
        );
    }

    public function test_un_professionnel_ne_peut_pas_encaisser_la_commande_d_un_autre(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($autre)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertForbidden();

        $this->assertSame(0, Paiement::count());
    }

    public function test_un_client_ne_peut_pas_utiliser_la_route_d_encaissement_du_professionnel(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($client)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertForbidden();

        $this->assertSame(0, Paiement::count());
    }

    public function test_un_second_encaissement_est_refuse(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($prestataire)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect();

        // Une commande ne porte qu'un seul paiement : le second essai est refuse.
        $this->actingAs($prestataire)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Paiement::where('commande_id', $commande->id)->count());
    }

    public function test_le_revenu_du_professionnel_tient_compte_du_canal_de_paiement(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        // Reglement au salon : le professionnel a garde la totalite du montant.
        $direct = Paiement::create([
            'commande_id' => null,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 5000,
            'commission' => 500,
            'montant_net' => 4500,
            'moyen_paiement' => 'especes',
            'canal' => Paiement::CANAL_DIRECT,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-ESPECES-1',
        ]);

        // Reglement passe par le collecteur : le professionnel recoit le net.
        $collecteur = Paiement::create([
            'commande_id' => null,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 10000,
            'commission' => 500,
            'montant_net' => 9500,
            'moyen_paiement' => 'orange_money',
            'canal' => Paiement::CANAL_COLLECTEUR,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-COLLECTEUR-1',
        ]);

        // La liste est triee du plus recent au plus ancien : les horodatages
        // sont fixes pour que l'ordre attendu soit deterministe.
        Paiement::whereKey($direct->id)->update(['created_at' => now()->subMinute()]);
        Paiement::whereKey($collecteur->id)->update(['created_at' => now()]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Paiements')
                // 5 000 encaisses au salon + 9 500 de reversement.
                ->where('stats.0.value', '14 500 FCFA')
                ->where('stats.1.value', '2')
                // Seule la commission prelevee par la plateforme est comptee :
                // celle du reglement au salon n'a jamais ete encaissee.
                ->where('stats.2.value', '500 FCFA')
                // Le revenu de chaque ligne suit le canal du reglement.
                ->where('paiements.data.0.revenu', '9 500 FCFA')
                ->where('paiements.data.1.revenu', '5 000 FCFA')
            );

        $this->actingAs($prestataire)
            ->get(route('prestataire.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Dashboard')
                ->where('stats.3.value', '14 500 FCFA')
            );
    }

    public function test_la_page_des_commandes_indique_les_commandes_encaisseables(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($prestataire)
            ->get(route('prestataire.commandes'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Commandes')
                ->where('commandes.data.0.payable', true)
                ->where('commandes.data.0.paiement_existe', false)
            );

        $this->actingAs($prestataire)
            ->post(route('prestataire.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect();

        // Apres encaissement, la commande n'est plus proposable au bouton.
        $this->actingAs($prestataire)
            ->get(route('prestataire.commandes'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Commandes')
                ->where('commandes.data.0.payable', false)
                ->where('commandes.data.0.paiement_existe', true)
            );
    }
}
