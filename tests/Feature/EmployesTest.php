<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Disponibilite;
use App\Models\Employee;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Chantier 4 — vague 1b : employes du salon (spec §8, §13 et §18).
 *
 * Couvre la gestion des employes par le professionnel, le choix de
 * l'employe dans le parcours de reservation et l'espace employe (agenda et
 * statuts des reservations confiees).
 */
class EmployesTest extends TestCase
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
        ], $attributs));
    }

    private function employe(User $prestataire, array $attributs = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'prestataire_id' => $prestataire->id,
            'nom' => 'Awa Fotso',
            'poste' => 'Coiffeuse',
        ], $attributs));
    }

    /**
     * Compte de connexion d'un employe.
     */
    private function compte(Employee $employe): User
    {
        $compte = User::factory()->create(['role' => 'employe']);

        $employe->forceFill(['user_id' => $compte->id])->save();

        return $compte;
    }

    private function commande(User $client, User $prestataire, ?Employee $employe = null, string $statut = Commande::STATUT_EN_ATTENTE): Commande
    {
        return Commande::create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'employee_id' => $employe?->id,
            'nom_service' => 'Coupe classique',
            'duree_minutes' => 60,
            'lieu_prestation' => 'salon',
            'montant' => 5000,
            'frais_deplacement' => 0,
            'montant_total' => 5000,
            'commission_plateforme' => 250,
            'taux_commission' => 5,
            'date_rendez_vous' => now()->addDay(),
            'statut' => $statut,
        ]);
    }

    // ------------------------------------------------------------------
    // Espace professionnel : gestion des employes
    // ------------------------------------------------------------------

    public function test_le_professionnel_peut_ajouter_un_employe(): void
    {
        $prestataire = $this->prestataire();

        $this->actingAs($prestataire)
            ->post(route('prestataire.employes.store'), [
                'nom' => 'Awa Fotso',
                'poste' => 'Coiffeuse',
                'telephone' => '6 99 12 34 56',
                'statut' => 'actif',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'prestataire_id' => $prestataire->id,
            'nom' => 'Awa Fotso',
            'poste' => 'Coiffeuse',
            'statut' => 'actif',
        ]);
    }

    public function test_le_professionnel_peut_preciser_les_prestations_autorisees(): void
    {
        $prestataire = $this->prestataire();
        $coupe = $this->service($prestataire, ['nom_service' => 'Coupe classique']);
        $tresses = $this->service($prestataire, ['nom_service' => 'Tresses']);

        $this->actingAs($prestataire)
            ->post(route('prestataire.employes.store'), [
                'nom' => 'Awa Fotso',
                'poste' => 'Coiffeuse',
                'statut' => 'actif',
                'services' => [$coupe->id],
            ])
            ->assertRedirect();

        $employe = Employee::where('prestataire_id', $prestataire->id)->firstOrFail();

        $this->assertSame([$coupe->id], $employe->services()->pluck('services.id')->all());
        $this->assertTrue($employe->estAutorisePour($coupe));
        $this->assertFalse($employe->estAutorisePour($tresses));
    }

    public function test_un_employe_sans_restriction_peut_realiser_toutes_les_prestations(): void
    {
        $prestataire = $this->prestataire();
        $coupe = $this->service($prestataire, ['nom_service' => 'Coupe classique']);
        $tresses = $this->service($prestataire, ['nom_service' => 'Tresses']);

        $employe = $this->employe($prestataire);

        $this->assertTrue($employe->estAutorisePour($coupe));
        $this->assertTrue($employe->estAutorisePour($tresses));
    }

    public function test_ajouter_un_employe_avec_une_adresse_cree_un_compte_de_role_employe(): void
    {
        $prestataire = $this->prestataire();

        $this->actingAs($prestataire)
            ->post(route('prestataire.employes.store'), [
                'nom' => 'Awa Fotso',
                'poste' => 'Coiffeuse',
                'statut' => 'actif',
                'email' => 'awa.fotso@salon.cm',
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
            ])
            ->assertRedirect();

        $employe = Employee::where('prestataire_id', $prestataire->id)->firstOrFail();

        $this->assertNotNull($employe->user_id);
        $this->assertDatabaseHas('users', [
            'id' => $employe->user_id,
            'email' => 'awa.fotso@salon.cm',
            'role' => 'employe',
        ]);
    }

    public function test_un_email_deja_utilise_est_refuse(): void
    {
        $prestataire = $this->prestataire();
        User::factory()->create(['email' => 'awa.fotso@salon.cm', 'role' => 'employe']);

        $this->actingAs($prestataire)
            ->post(route('prestataire.employes.store'), [
                'nom' => 'Awa Fotso',
                'poste' => 'Coiffeuse',
                'statut' => 'actif',
                'email' => 'awa.fotso@salon.cm',
                'password' => 'motdepasse123',
                'password_confirmation' => 'motdepasse123',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, Employee::count());
    }

    public function test_un_employe_avec_des_reservations_ne_peut_pas_etre_supprime(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $this->commande($client, $prestataire, $employe);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.employes.destroy', $employe))
            ->assertRedirect()
            ->assertSessionHasErrors('employes');

        $this->assertDatabaseHas('employees', ['id' => $employe->id]);
    }

    public function test_le_professionnel_peut_supprimer_un_employe_sans_reservation(): void
    {
        $prestataire = $this->prestataire();
        $employe = $this->employe($prestataire);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.employes.destroy', $employe))
            ->assertRedirect();

        $this->assertDatabaseMissing('employees', ['id' => $employe->id]);
    }

    public function test_un_professionnel_ne_peut_pas_modifier_un_employe_d_un_autre_salon(): void
    {
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $employe = $this->employe($autre);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.employes.update', $employe), [
                'nom' => 'Nom modifie',
                'poste' => 'Barbier',
                'statut' => 'actif',
            ])
            ->assertNotFound();

        $this->assertSame('Awa Fotso', $employe->fresh()->nom);
    }

    public function test_un_client_ne_peut_pas_gerer_les_employes(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);

        $this->actingAs($client)->get(route('prestataire.employes'))->assertForbidden();
        $this->actingAs($client)->post(route('prestataire.employes.store'))->assertForbidden();
        $this->actingAs($client)->delete(route('prestataire.employes.destroy', $employe))->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Choix de l'employe dans le parcours de reservation (spec §13)
    // ------------------------------------------------------------------

    public function test_la_page_de_reservation_propose_les_employes_actifs_du_salon(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);

        $employe = $this->employe($prestataire, ['statut' => 'actif']);
        $employe->services()->attach($service->id);
        $inactif = $this->employe($prestataire, ['nom' => ' employe inactif', 'statut' => 'inactif']);

        $this->actingAs($client)
            ->get(route('client.prestataire.reserver', $prestataire))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Client/Reservation')
                ->has('employes', 1)
                ->where('employes.0.id', $employe->id)
                ->where('employes.0.toutes_prestations', false)
                ->has('employes.0.services', 1)
            );

        $this->assertNotSame($inactif->id, $employe->id);
    }

    public function test_le_client_peut_reserver_en_choisissant_un_employe(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $employe = $this->employe($prestataire);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employe->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame($employe->id, $commande->employee_id);
    }

    public function test_le_client_ne_peut_pas_choisir_un_employe_d_un_autre_salon(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $service = $this->service($prestataire);
        $employe = $this->employe($autre);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employe->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('employee_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_le_client_ne_peut_pas_choisir_un_employe_non_autorise_sur_la_prestation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $coupe = $this->service($prestataire, ['nom_service' => 'Coupe classique']);
        $tresses = $this->service($prestataire, ['nom_service' => 'Tresses']);

        $employe = $this->employe($prestataire);
        $employe->services()->attach($tresses->id);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $coupe->id,
                'employee_id' => $employe->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('employee_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_un_employe_inactif_ne_peut_pas_etre_choisi(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $employe = $this->employe($prestataire, ['statut' => 'inactif']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employe->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('employee_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_un_salon_avec_deux_employes_peut_servir_deux_clients_en_parallele(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['duree_minutes' => 60]);
        $employeA = $this->employe($prestataire, ['nom' => 'Employe A']);
        $employeB = $this->employe($prestataire, ['nom' => 'Employe B']);

        $date = Carbon::parse(now()->addDay()->toDateString());

        // Fenetre d'une heure : un seul rendez-vous de 60 minutes la remplit.
        Disponibilite::create([
            'prestataire_id' => $prestataire->id,
            'jour_semaine' => $date->dayOfWeekIso,
            'ouvert' => true,
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
        ]);

        $clientA = User::factory()->create(['role' => 'client']);
        $clientB = User::factory()->create(['role' => 'client']);

        $this->actingAs($clientA)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeA->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $this->actingAs($clientB)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeB->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $this->assertSame(2, Commande::where('prestataire_id', $prestataire->id)->count());
    }

    public function test_un_employe_ne_peut_pas_etre_booke_deux_fois_dans_la_meme_journee(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['duree_minutes' => 60]);
        $employeA = $this->employe($prestataire, ['nom' => 'Employe A']);
        $employeB = $this->employe($prestataire, ['nom' => 'Employe B']);

        $date = Carbon::parse(now()->addDay()->toDateString());

        // Fenetre de deux heures : chaque employe peut faire deux rendez-vous
        // de 60 minutes, et le salon peut en accueillir quatre.
        Disponibilite::create([
            'prestataire_id' => $prestataire->id,
            'jour_semaine' => $date->dayOfWeekIso,
            'ouvert' => true,
            'heure_debut' => '09:00',
            'heure_fin' => '11:00',
        ]);

        $client = User::factory()->create(['role' => 'client']);
        $autreClient = User::factory()->create(['role' => 'client']);
        $troisiemeClient = User::factory()->create(['role' => 'client']);

        // Deux rendez-vous pour le meme employe : son agenda le permet.
        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeA->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $this->actingAs($autreClient)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeA->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        // Le troisieme rendez-vous de l'employe A deborde sa propre fenetre,
        // meme si le salon, lui, dispose encore de place.
        $this->actingAs($troisiemeClient)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeA->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertSessionHasErrors('date_rendez_vous');

        // L'employe B, lui, peut encore recevoir un client.
        $quatriemeClient = User::factory()->create(['role' => 'client']);

        $this->actingAs($quatriemeClient)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'employee_id' => $employeB->id,
                'date_rendez_vous' => $date->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $this->assertSame(3, Commande::where('prestataire_id', $prestataire->id)->count());
    }

    // ------------------------------------------------------------------
    // Espace employe (spec §18)
    // ------------------------------------------------------------------

    public function test_l_employe_voit_ses_reservations_confiees(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $compte = $this->compte($employe);

        $commande = $this->commande($client, $prestataire, $employe);

        $this->actingAs($compte)
            ->get(route('employe.commandes'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Employe/Commandes')
                ->has('commandes.data', 1)
                ->where('commandes.data.0.id', $commande->id)
            );
    }

    public function test_l_employe_peut_cloturer_une_reservation_qui_lui_est_confiee(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $compte = $this->compte($employe);

        $commande = $this->commande($client, $prestataire, $employe, Commande::STATUT_CONFIRMEE);

        $this->actingAs($compte)
            ->patch(route('employe.commandes.update', $commande), ['statut' => Commande::STATUT_TERMINEE])
            ->assertRedirect();

        $this->assertSame(Commande::STATUT_TERMINEE, $commande->fresh()->statut);
    }

    public function test_l_employe_ne_peut_pas_modifier_une_reservation_d_un_autre_employe(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $autreEmploye = $this->employe($prestataire, ['nom' => 'Autre employe']);
        $compte = $this->compte($employe);

        $commande = $this->commande($client, $prestataire, $autreEmploye, Commande::STATUT_CONFIRMEE);

        $this->actingAs($compte)
            ->patch(route('employe.commandes.update', $commande), ['statut' => Commande::STATUT_TERMINEE])
            ->assertForbidden();

        $this->assertSame(Commande::STATUT_CONFIRMEE, $commande->fresh()->statut);
    }

    public function test_l_employe_ne_peut_pas_refuser_une_reservation(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $compte = $this->compte($employe);

        $commande = $this->commande($client, $prestataire, $employe);

        $this->actingAs($compte)
            ->patch(route('employe.commandes.update', $commande), ['statut' => Commande::STATUT_REFUSEE])
            ->assertSessionHasErrors('statut');

        $this->assertSame(Commande::STATUT_EN_ATTENTE, $commande->fresh()->statut);
    }

    public function test_un_client_ne_peut_pas_acceder_a_l_espace_employe(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get(route('employe.dashboard'))->assertForbidden();
        $this->actingAs($client)->get(route('employe.commandes'))->assertForbidden();
    }

    public function test_le_dashboard_employe_liste_les_rendez_vous_du_jour(): void
    {
        $prestataire = $this->prestataire();
        $client = User::factory()->create(['role' => 'client']);
        $employe = $this->employe($prestataire);
        $compte = $this->compte($employe);

        $commande = $this->commande($client, $prestataire, $employe);
        $commande->update(['date_rendez_vous' => now()]);

        $this->actingAs($compte)
            ->get(route('employe.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Employe/Dashboard')
                ->where('stats.aujourdhui', 1)
                ->has('rendez_vous', 1)
                ->where('rendez_vous.0.id', $commande->id)
            );
    }

    public function test_la_connexion_d_un_employe_le_redirige_vers_son_agenda(): void
    {
        $prestataire = $this->prestataire();
        $employe = $this->employe($prestataire);
        $compte = $this->compte($employe);

        $this->post(route('login'), [
            'email' => $compte->email,
            'password' => 'password',
        ])->assertRedirect(route('employe.dashboard'));
    }
}
