<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Disponibilite;
use App\Models\PrestataireProfile;
use App\Models\Promotion;
use App\Models\PromotionUsage;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\PromotionNotification;
use App\Support\PromotionApplicabilite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Promotions du professionnel (spec §26, §31).
 *
 * Les sept mecanismes du cahier des charges sont verifies ici, avec deux
 * invariants :
 *
 *  - la remise est recalculee par le serveur (spec §31) : le navigateur
 *    n'envoie qu'un identifiant de promotion, jamais un montant ;
 *  - une promotion qui ne s'applique pas est refusee, avec un message qui
 *    explique au client pourquoi.
 */
class PromotionTest extends TestCase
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

    private function planning(User $prestataire, int $jour, string $debut = '09:00', string $fin = '18:00'): Disponibilite
    {
        return Disponibilite::create([
            'prestataire_id' => $prestataire->id,
            'jour_semaine' => $jour,
            'ouvert' => true,
            'heure_debut' => $debut,
            'heure_fin' => $fin,
        ]);
    }

    private function promotion(User $prestataire, array $attributs = []): Promotion
    {
        return Promotion::create(array_merge([
            'prestataire_id' => $prestataire->id,
            'type' => Promotion::TYPE_REDUCTION_POURCENTAGE,
            'titre' => 'Dégradé -20 %',
            'valeur' => 20,
            'unite_valeur' => Promotion::UNITE_POURCENTAGE,
            'actif' => true,
        ], $attributs));
    }

    private function reserver(User $client, User $prestataire, Service $service, string $date, array $options = [])
    {
        return $this->actingAs($client)->post(route('client.prestataire.reserver.store', $prestataire), array_merge([
            'service_id' => $service->id,
            'date_rendez_vous' => $date,
        ], $options));
    }

    /*
     * Reduction en pourcentage.
     */

    public function test_la_reduction_en_pourcentage_est_appliquee_par_le_serveur(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['valeur' => 20]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // 20 % de 5 000 = 1 000 FCFA de remise.
        $this->assertSame(1000.0, (float) $commande->remise);
        $this->assertSame(4000.0, (float) $commande->montant_total);
        $this->assertSame($promotion->id, $commande->promotion_id);

        // L'utilisation est tracee : c'est elle qui permet de verifier les
        // plafonds.
        $this->assertDatabaseHas('promotion_usages', [
            'promotion_id' => $promotion->id,
            'commande_id' => $commande->id,
            'client_id' => $client->id,
        ]);
    }

    public function test_la_reduction_fixe_est_appliquee_en_francs_cfa(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_REDUCTION_FIXE,
            'valeur' => 1500,
            'unite_valeur' => Promotion::UNITE_MONTANT,
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ]);

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(1500.0, (float) $commande->remise);
        $this->assertSame(3500.0, (float) $commande->montant_total);
    }

    public function test_la_remise_ne_peut_jamais_depasser_le_prix_de_la_prestation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 3000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_REDUCTION_FIXE,
            'valeur' => 9000,
            'unite_valeur' => Promotion::UNITE_MONTANT,
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ]);

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(3000.0, (float) $commande->remise);
        $this->assertSame(0.0, (float) $commande->montant_total);
    }

    /*
     * Prestation offerte.
     */

    public function test_la_prestation_offrite_vaut_le_prix_de_la_prestation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 7000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_PRESTATION_OFFERTE,
            'service_id' => $service->id,
            'valeur' => 0,
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ]);

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(7000.0, (float) $commande->remise);
        $this->assertSame(0.0, (float) $commande->montant_total);
    }

    public function test_la_prestation_offerte_ne_s_applique_pas_a_une_autre_prestation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 7000]);
        $autre = $this->service($prestataire, ['nom_service' => 'Brushing', 'prix' => 3000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_PRESTATION_OFFERTE,
            'service_id' => $service->id,
            'valeur' => 0,
        ]);

        $this->reserver($client, $prestataire, $autre, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    /*
     * Promotion sur une periode.
     */

    public function test_la_promotion_sur_une_periode_ne_s_applique_pas_hors_periode(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_PROMOTION_PERIODE,
            'date_debut' => now()->addDays(5)->toDateString(),
            'date_fin' => now()->addDays(10)->toDateString(),
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_la_promotion_sur_une_periode_s_applique_dans_la_periode(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_PROMOTION_PERIODE,
            'date_debut' => now()->subDays(2)->toDateString(),
            'date_fin' => now()->addDays(10)->toDateString(),
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(1000.0, (float) $commande->remise);
    }

    /*
     * Offre nouveau client.
     */

    public function test_l_offre_nouveau_client_vaut_pour_la_premiere_reservation_seulement(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_OFFRE_NOUVEAU_CLIENT,
        ]);

        // Premiere reservation : l'offre s'applique.
        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();
        $this->assertSame(1000.0, (float) $commande->remise);

        // Seconde reservation : l'offre est refusee.
        $this->reserver($client, $prestataire, $service, now()->addDays(2)->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(1, Commande::where('client_id', $client->id)->count());
    }

    /*
     * Offre anniversaire.
     */

    public function test_l_offre_anniversaire_s_applique_le_jour_de_la_premiere_visite(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_OFFRE_ANNIVERSAIRE,
        ]);

        // Premiere visite, il y a un an : elle fixe la date anniversaire.
        Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'statut' => Commande::STATUT_TERMINEE,
            'date_rendez_vous' => now()->subYear()->toDateString(),
        ]);

        // Le jour anniversaire : l'offre s'applique.
        $this->reserver($client, $prestataire, $service, now()->addYear()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)
            ->where('promotion_id', $promotion->id)
            ->firstOrFail();

        $this->assertSame(1000.0, (float) $commande->remise);
    }

    public function test_l_offre_anniversaire_est_refusee_hors_du_jour_anniversaire(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_OFFRE_ANNIVERSAIRE,
        ]);

        Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'statut' => Commande::STATUT_TERMINEE,
            // Six mois d'ecart avec le jour reserve : jamais un jour anniversaire,
            // quelle que soit la date d'execution du test.
            'date_rendez_vous' => now()->addDays(3)->subYear()->subMonths(6)->toDateString(),
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDays(3)->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, PromotionUsage::where('promotion_id', $promotion->id)->count());
    }

    /*
     * Offre heures creuses.
     */

    public function test_l_offre_heures_creuses_ne_s_applique_pas_hors_des_jours_declares(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);

        // Le salon ouvre du lundi au vendredi.
        for ($jour = 1; $jour <= 5; $jour++) {
            $this->planning($prestataire, $jour);
        }

        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_OFFRE_HEURES_CREUSES,
            'jours' => [1, 2, 3],
            'heure_debut' => '14:00',
            'heure_fin' => '17:00',
        ]);

        // Un samedi : l'offre ne s'applique pas.
        $samedi = Carbon::now()->next(Carbon::SATURDAY);

        $this->reserver($client, $prestataire, $service, $samedi->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_l_offre_heures_creuses_s_applique_le_declared(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);

        for ($jour = 1; $jour <= 7; $jour++) {
            $this->planning($prestataire, $jour);
        }

        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_OFFRE_HEURES_CREUSES,
            'jours' => [1, 2, 3, 4, 5, 6, 7],
            'heure_debut' => '14:00',
            'heure_fin' => '17:00',
        ]);

        $lundi = Carbon::now()->next(Carbon::MONDAY);

        $this->reserver($client, $prestataire, $service, $lundi->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(1000.0, (float) $commande->remise);
    }

    /*
     * Plafonds.
     */

    public function test_le_plafond_global_d_utilisations_est_applique(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'max_utilisations' => 1,
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $this->reserver($client, $prestataire, $service, now()->addDays(2)->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(1, PromotionUsage::where('promotion_id', $promotion->id)->count());
    }

    public function test_le_plafond_par_client_est_applique(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'max_utilisations_par_client' => 1,
        ]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertRedirect(route('client.commandes'));

        $this->reserver($client, $prestataire, $service, now()->addDays(2)->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');
    }

    /*
     * Garde-fous (spec §31).
     */

    public function test_le_navigateur_ne_peut_pas_fixer_la_remise(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['valeur' => 10]);

        // Le navigateur tente d'imposer une remise et un total.
        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
            'remise' => 4500,
            'montant_total' => 0,
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // La remise est celle du serveur : 10 % de 5 000.
        $this->assertSame(500.0, (float) $commande->remise);
        $this->assertSame(4500.0, (float) $commande->montant_total);
    }

    public function test_la_commission_est_calculee_sur_le_montant_reduit(): void
    {
        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['valeur' => 20]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ]);

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // 10 % de 4 000 FCFA (montant apres remise).
        $this->assertSame(400.0, (float) $commande->commission_plateforme);
    }

    public function test_une_promotion_d_un_autre_professionnel_est_refusee(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($autre, ['valeur' => 50]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_une_promotion_desactivee_n_est_plus_applicable(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['actif' => false]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_un_code_inconnu_est_refuse(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_code' => 'CODE-INCONNU',
        ])->assertSessionHasErrors('promotion_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_un_code_valide_applique_la_promotion(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['code' => 'DEGRADE20']);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_code' => 'degrade20',
        ])->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame($promotion->id, $commande->promotion_id);
        $this->assertSame(1000.0, (float) $commande->remise);
    }

    /*
     * Espace professionnel.
     */

    public function test_le_professionnel_cree_une_promotion_et_previent_ses_clients(): void
    {
        Notification::fake();

        $client = User::factory()->create(['role' => 'client', 'name' => 'Steve Kamdem']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);

        // Le client a deja reserve chez ce professionnel : il est prevenu.
        Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);

        $this->actingAs($prestataire)
            ->post(route('prestataire.promotions.store'), [
                'type' => Promotion::TYPE_REDUCTION_POURCENTAGE,
                'titre' => 'Dégradé -20 %',
                'valeur' => 20,
                'actif' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $promotion = Promotion::where('prestataire_id', $prestataire->id)->firstOrFail();

        $this->assertSame(20.0, (float) $promotion->valeur);
        $this->assertSame(Promotion::UNITE_POURCENTAGE, $promotion->unite_valeur);

        Notification::assertSentTo(
            $client,
            PromotionNotification::class,
            fn ($notification) => $notification->titre === 'Dégradé -20 %'
                && str_contains($notification->remise, '20')
        );
    }

    public function test_le_professionnel_ne_peut_pas_creer_une_promotion_avec_un_code_deja_pris(): void
    {
        $prestataire = $this->prestataire();
        $this->promotion($prestataire, ['code' => 'DEGRADE20']);

        $this->actingAs($prestataire)
            ->post(route('prestataire.promotions.store'), [
                'type' => Promotion::TYPE_REDUCTION_POURCENTAGE,
                'titre' => 'Autre offre',
                'valeur' => 10,
                'code' => 'degrade20',
                'actif' => true,
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Promotion::where('prestataire_id', $prestataire->id)->count());
    }

    public function test_une_promotion_deja_utilisee_est_desactivee_et_non_supprimee(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['titre' => 'Offre déjà utilisée']);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString(), [
            'promotion_id' => $promotion->id,
        ]);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.promotions.destroy', $promotion))
            ->assertRedirect()
            ->assertSessionHas('success');

        // La promotion est conservee : l'historique des reservations reste
        // lisible.
        $this->assertDatabaseHas('promotions', [
            'id' => $promotion->id,
            'actif' => false,
        ]);
    }

    public function test_une_promotion_inutilisee_est_supprimee(): void
    {
        $prestataire = $this->prestataire();
        $promotion = $this->promotion($prestataire);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.promotions.destroy', $promotion))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('promotions', ['id' => $promotion->id]);
    }

    public function test_un_professionnel_ne_peut_pas_modifier_la_promotion_d_un_autre(): void
    {
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $promotion = $this->promotion($autre, ['titre' => 'Offre de lautre']);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.promotions.update', $promotion), [
                'type' => Promotion::TYPE_REDUCTION_POURCENTAGE,
                'titre' => 'Detournement',
                'valeur' => 90,
                'actif' => true,
            ])
            ->assertNotFound();

        $this->assertSame('Offre de lautre', $promotion->fresh()->titre);
    }

    public function test_la_page_des_promotions_expose_les_statistiques_reelles(): void
    {
        $prestataire = $this->prestataire();
        $promotion = $this->promotion($prestataire, ['valeur' => 20]);

        PromotionUsage::create([
            'promotion_id' => $promotion->id,
            'commande_id' => Commande::factory()->create([
                'prestataire_id' => $prestataire->id,
            ])->id,
            'client_id' => User::factory()->create(['role' => 'client'])->id,
            'remise' => 1000,
        ]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.promotions'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Prestataire/Promotions')
                ->where('promotions.0.id', $promotion->id)
                ->where('promotions.0.utilisations', 1)
                ->where('promotions.0.remise_accordee', '1 000 FCFA')
                ->where('stats.actives', 1)
                ->where('stats.total', 1)
                ->where('stats.utilisations', 1)
                ->where('stats.remise_accordee', 1000)
                ->has('services')
                ->has('types')
            );
    }

    /*
     * Cote client.
     */

    public function test_la_page_de_reservation_expose_les_promotions_du_salon(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, ['valeur' => 20]);

        // Tant que le client n'a pas choisi de prestation, le montant de la
        // remise ne peut pas etre chiffre : il est de zero. La liste est
        // recalculee par le serveur des le choix de la prestation.
        $this->actingAs($client)
            ->get(route('client.prestataire.reserver', $prestataire))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Client/Reservation')
                ->where('promotions.0.id', $promotion->id)
                ->where('promotions.0.titre', 'Dégradé -20 %')
                ->where('promotions.0.applicable', true)
                ->where('promotions.0.remise', 0)
            );
    }

    public function test_la_liste_json_des_promotions_suit_la_prestation_choisie(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $this->promotion($prestataire, ['valeur' => 20]);

        $this->actingAs($client)
            ->getJson(route('client.prestataire.promotions', $prestataire).'?service_id='.$service->id)
            ->assertOk()
            ->assertJsonPath('promotions.0.applicable', true)
            ->assertJsonPath('promotions.0.remise', 1000);
    }

    public function test_une_promotion_non_applicable_est_signalee_au_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000]);
        $promotion = $this->promotion($prestataire, [
            'type' => Promotion::TYPE_PROMOTION_PERIODE,
            'date_debut' => now()->addDays(5)->toDateString(),
            'date_fin' => now()->addDays(10)->toDateString(),
        ]);

        $this->actingAs($client)
            ->getJson(route('client.prestataire.promotions', $prestataire).'?service_id='.$service->id)
            ->assertOk()
            ->assertJsonPath('promotions.0.applicable', false)
            ->assertJsonPath('promotions.0.raison', PromotionApplicabilite::RAISON_PERIODE);
    }
}
