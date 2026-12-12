<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Commande;
use App\Models\Disponibilite;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Chantier 2 — fiabilité fonctionnelle des reservations.
 *
 * Couvre la détection de conflits (planning et capacité de la journée), le
 * figeage du taux de commission, le cycle de vie de la commande (annulation,
 * reprogrammation, cloture par le professionnel), la pagination des listes,
 * l'expiration automatique des abonnements et les quotas de l'offre gratuite.
 */
class ReservationReliabilityTest extends TestCase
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

    private function planning(User $prestataire, int $jour, string $debut, string $fin, bool $ouvert = true): Disponibilite
    {
        return Disponibilite::create([
            'prestataire_id' => $prestataire->id,
            'jour_semaine' => $jour,
            'ouvert' => $ouvert,
            'heure_debut' => $ouvert ? $debut : null,
            'heure_fin' => $ouvert ? $fin : null,
        ]);
    }

    private function reserver(User $client, User $prestataire, Service $service, string $date): TestResponse
    {
        return $this->actingAs($client)->post(route('client.prestataire.reserver.store', $prestataire), [
            'service_id' => $service->id,
            'date_rendez_vous' => $date,
        ]);
    }

    public function test_a_reservation_stores_the_service_the_duration_and_the_frozen_commission(): void
    {
        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000, 'duree_minutes' => 45]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString())
            ->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // La prestation et sa duree sont rattachees a la commande.
        $this->assertSame($service->id, $commande->service_id);
        $this->assertSame(45, $commande->duree_minutes);

        // Le taux est fige, la commission est calculee par le serveur.
        $this->assertSame(10.0, (float) $commande->taux_commission);
        $this->assertSame(500.0, (float) $commande->commission_plateforme);
        $this->assertSame(5000.0, (float) $commande->montant_total);
    }

    public function test_the_payment_uses_the_commission_rate_frozen_on_the_order(): void
    {
        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);
        // Un numero de collecte est necessaire pour que le canal collecteur
        // soit propose au client.
        Setting::create(['key' => 'numero_orange_money', 'value' => '650123456']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 10000, 'duree_minutes' => 60]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString());

        // Le taux global change apres la reservation.
        Setting::where('key', 'commission_plateforme')->update(['value' => '20']);

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP260723.1234.A12345',
                'confirmation' => '1',
            ])
            ->assertRedirect();

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        // La commission suit le taux fige (10 %), pas le taux global (20 %).
        $this->assertSame(1000.0, (float) $paiement->commission);
        $this->assertSame(9000.0, (float) $paiement->montant_net);
    }

    public function test_a_direct_payment_carries_no_commission(): void
    {
        Setting::create(['key' => 'commission_plateforme', 'value' => '10']);

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 10000, 'duree_minutes' => 60]);

        $this->reserver($client, $prestataire, $service, now()->addDay()->toDateString());

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'cash'])
            ->assertRedirect();

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        // Reglement au salon : la plateforme ne preleve aucune commission,
        // le professionnel garde la totalite du montant (spec §19, modele A).
        $this->assertSame(0.0, (float) $paiement->commission);
        $this->assertSame(10000.0, (float) $paiement->montant_net);
    }

    public function test_a_booking_on_a_closed_day_is_refused(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);

        $date = Carbon::parse(now()->addDay()->toDateString());
        $this->planning($prestataire, $date->dayOfWeekIso, '09:00', '18:00', ouvert: false);

        $this->reserver($client, $prestataire, $service, $date->toDateString())
            ->assertSessionHasErrors('date_rendez_vous');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_a_booking_is_refused_when_the_day_is_already_full(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['duree_minutes' => 60]);

        $date = Carbon::parse(now()->addDay()->toDateString());
        // Fenetre de deux heures : deux rendez-vous de 60 minutes la remplissent.
        $this->planning($prestataire, $date->dayOfWeekIso, '09:00', '11:00');

        $this->reserver($client, $prestataire, $service, $date->toDateString())
            ->assertRedirect(route('client.commandes'));

        $second = User::factory()->create(['role' => 'client']);
        $this->reserver($second, $prestataire, $service, $date->toDateString())
            ->assertRedirect(route('client.commandes'));

        // La journee est complete : une troisieme reservation est refusee.
        $troisieme = User::factory()->create(['role' => 'client']);
        $this->reserver($troisieme, $prestataire, $service, $date->toDateString())
            ->assertSessionHasErrors('date_rendez_vous');

        $this->assertSame(2, Commande::where('prestataire_id', $prestataire->id)->count());
    }

    public function test_the_client_can_cancel_a_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_EN_ATTENTE);

        $this->actingAs($client)
            ->patch(route('client.commandes.annuler', $commande))
            ->assertRedirect();

        $this->assertSame(Commande::STATUT_ANNULEE, $commande->fresh()->statut);
    }

    public function test_the_client_cannot_cancel_a_completed_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_TERMINEE);

        $this->actingAs($client)
            ->patch(route('client.commandes.annuler', $commande))
            ->assertForbidden();

        $this->assertSame(Commande::STATUT_TERMINEE, $commande->fresh()->statut);
    }

    public function test_another_client_cannot_cancel_somebody_elses_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $autre = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_EN_ATTENTE);

        $this->actingAs($autre)
            ->patch(route('client.commandes.annuler', $commande))
            ->assertForbidden();

        $this->assertSame(Commande::STATUT_EN_ATTENTE, $commande->fresh()->statut);
    }

    public function test_the_client_can_reschedule_a_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_CONFIRMEE);

        $nouvelleDate = now()->addDays(3)->toDateString();

        $this->actingAs($client)
            ->patch(route('client.commandes.reprogrammer', $commande), ['date_rendez_vous' => $nouvelleDate])
            ->assertRedirect();

        $this->assertSame($nouvelleDate, $commande->fresh()->date_rendez_vous->toDateString());
    }

    public function test_a_rescheduling_on_a_closed_day_is_refused(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_CONFIRMEE);

        $date = Carbon::parse(now()->addDays(3)->toDateString());
        $this->planning($prestataire, $date->dayOfWeekIso, '09:00', '18:00', ouvert: false);

        $this->actingAs($client)
            ->patch(route('client.commandes.reprogrammer', $commande), ['date_rendez_vous' => $date->toDateString()])
            ->assertSessionHasErrors('date_rendez_vous');

        $this->assertSame(
            $commande->fresh()->date_rendez_vous->toDateString(),
            now()->addDay()->toDateString(),
        );
    }

    public function test_the_professional_can_close_a_confirmed_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_CONFIRMEE);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.commandes.update', $commande), ['statut' => Commande::STATUT_TERMINEE])
            ->assertRedirect();

        $this->assertSame(Commande::STATUT_TERMINEE, $commande->fresh()->statut);
    }

    public function test_the_professional_cannot_skip_a_transition(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_EN_ATTENTE);

        // Une demande en attente ne peut pas etre cloturee directement.
        $this->actingAs($prestataire)
            ->patch(route('prestataire.commandes.update', $commande), ['statut' => Commande::STATUT_TERMINEE])
            ->assertStatus(409);

        $this->assertSame(Commande::STATUT_EN_ATTENTE, $commande->fresh()->statut);
    }

    public function test_the_client_orders_are_paginated(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        for ($index = 0; $index < 12; $index++) {
            $this->commande($client, $prestataire, Commande::STATUT_CONFIRMEE);
        }

        $this->actingAs($client)
            ->get(route('client.commandes'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Client/Commandes')
                ->has('commandes.data', 10)
                ->where('commandes.total', 12)
                ->where('commandes.last_page', 2),
            );
    }

    public function test_the_expired_subscriptions_are_closed_by_the_scheduled_command(): void
    {
        $prestataire = $this->prestataire();

        Abonnement::create([
            'prestataire_id' => $prestataire->id,
            'offre' => 'basic',
            'montant' => 5000,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now()->subMonth(),
            'fin' => now()->subDay(),
        ]);

        Abonnement::create([
            'prestataire_id' => $prestataire->id,
            'offre' => 'pro',
            'montant' => 10000,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now()->subDay(),
            'fin' => now()->addMonth(),
        ]);

        $this->artisan('karimcut:expire-abonnements')->assertSuccessful();

        $this->assertSame(
            1,
            Abonnement::where('statut', Abonnement::STATUT_EXPIRE)->count(),
        );
        $this->assertSame(
            1,
            Abonnement::where('statut', Abonnement::STATUT_ACTIF)->count(),
        );
    }

    public function test_the_free_plan_limits_the_number_of_services(): void
    {
        $prestataire = $this->prestataire();

        // L'offre gratuite autorise cinq prestations.
        for ($index = 0; $index < 5; $index++) {
            $this->service($prestataire);
        }

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.store'), [
                'nom_service' => 'Prestation hors quota',
                'prix' => 3000,
                'duree_minutes' => 30,
                'type_service' => 'salon',
            ])
            ->assertSessionHasErrors('nom_service');

        $this->assertSame(5, $prestataire->services()->count());
    }

    public function test_a_paid_plan_allows_more_services(): void
    {
        $prestataire = $this->prestataire();

        Abonnement::create([
            'prestataire_id' => $prestataire->id,
            'offre' => 'basic',
            'montant' => 5000,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now(),
            'fin' => now()->addMonth(),
        ]);

        for ($index = 0; $index < 5; $index++) {
            $this->service($prestataire);
        }

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.store'), [
                'nom_service' => 'Prestation supplementaire',
                'prix' => 3000,
                'duree_minutes' => 30,
                'type_service' => 'salon',
            ])
            ->assertRedirect();

        $this->assertSame(6, $prestataire->services()->count());
    }

    public function test_a_command_cannot_carry_two_payments(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, Commande::STATUT_CONFIRMEE);

        Paiement::create([
            'commande_id' => $commande->id,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 3000,
            'commission' => 150,
            'montant_net' => 2850,
            'moyen_paiement' => 'cash',
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-000001-ABCDEFGH',
        ]);

        $this->expectException(QueryException::class);

        DB::table('paiements')->insert([
            'commande_id' => $commande->id,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 3000,
            'commission' => 150,
            'montant_net' => 2850,
            'moyen_paiement' => 'cash',
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-000001-IJKLMNOP',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function commande(User $client, User $prestataire, string $statut): Commande
    {
        return Commande::create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'duree_minutes' => 60,
            'lieu_prestation' => 'salon',
            'montant' => 3000,
            'frais_deplacement' => 0,
            'montant_total' => 3000,
            'commission_plateforme' => 150,
            'taux_commission' => 5,
            'date_rendez_vous' => now()->addDay(),
            'statut' => $statut,
        ]);
    }
}
