<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Reglement au salon (especes) et suivi des commissions par canal.
 *
 * Deux canaux de paiement coexistent (spec §19) :
 *
 *  - `collecteur` : le client a transfere sur le numero de la plateforme, la
 *    commission est encaissee par la plateforme ;
 *  - `direct` : le client a paye le professionnel sur place (especes), l'argent
 *    n'est jamais passe par la plateforme : aucune commission n'est prelevee.
 *
 * Ce test verifie que le reglement en especes est possible depuis l'espace
 * client, et que l'administration distingue les commissions encaissees des
 * reglements faits au salon.
 */
class PaiementEspecesTest extends TestCase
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

    public function test_le_client_peut_declarer_un_reglement_en_especes_au_salon(): void
    {
        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect();

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        // Le moyen est celui declare par le client, le canal est « direct » :
        // l'argent est reste chez le professionnel.
        $this->assertSame('especes', $paiement->moyen_paiement);
        $this->assertSame(Paiement::CANAL_DIRECT, $paiement->canal);
        $this->assertSame(Paiement::STATUT_PAYE, $paiement->statut);

        // Reglement au salon : la plateforme n'intervient pas dans la
        // transaction, elle ne preleve aucune commission (spec §19, modele A).
        $this->assertSame(0.0, (float) $paiement->commission);
        $this->assertSame(5000.0, (float) $paiement->montant_net);

        // La commande passe en « confirmee ».
        $this->assertSame(Commande::STATUT_CONFIRMEE, $commande->fresh()->statut);
    }

    public function test_un_reglement_direct_ne_reste_pas_proposable(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $commande = $this->commande($client, $prestataire, $service);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect();

        // Une commande ne porte qu'un seul paiement : le second essai est refuse.
        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'especes'])
            ->assertRedirect();

        $this->assertSame(1, Paiement::where('commande_id', $commande->id)->count());
    }

    public function test_l_administration_distingue_les_commissions_encaissees_des_reglements_au_salon(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        // Paiement passe par le numero de la plateforme : commission encaissee.
        Paiement::create([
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

        // Paiement au salon : l'argent est reste chez le professionnel, la
        // plateforme n'en preleve aucune commission (spec §19, modele A).
        Paiement::create([
            'commande_id' => null,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 5000,
            'commission' => 0,
            'montant_net' => 5000,
            'moyen_paiement' => 'especes',
            'canal' => Paiement::CANAL_DIRECT,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-ESPECES-1',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Paiements')
                ->where('summary.montant', '15 000 FCFA')
                ->where('summary.montant_encaisse', '10 000 FCFA')
                ->where('summary.commissions_encaissees', '500 FCFA')
                // Les reglements au salon ne sont pas des commissions a
                // recouvrer : ils sont le volume qui ne transite pas par la
                // plateforme.
                ->where('summary.reglements_salon', '5 000 FCFA')
                // Seul le canal collecteur a fait transiter l'argent par la
                // plateforme : le net a reverser ne compte que lui.
                ->where('summary.net', '9 500 FCFA')
                ->where('summary.transactions', '2')
            );

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Dashboard')
                ->where('stats.4.value', '10 000 FCFA')
                ->where('stats.5.value', '500 FCFA')
                ->where('stats.6.value', '5 000 FCFA')
            );
    }

    public function test_le_parcours_de_reservation_est_accessible_par_un_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $this->service($prestataire);

        // La fiche du professionnel.
        $this->actingAs($client)
            ->get(route('client.prestataire.show', $prestataire))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/PrestataireProfil')
                ->where('auth.user.role', 'client')
                ->has('prestataire.services', 1)
            );

        // Le formulaire de reservation.
        $this->actingAs($client)
            ->get(route('client.prestataire.reserver', $prestataire))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Reservation')
                ->has('services', 1)
            );
    }
}
