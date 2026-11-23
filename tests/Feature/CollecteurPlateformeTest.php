<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Setting;
use App\Models\User;
use App\Models\Virement;
use App\Notifications\CollecteurPaiementNotification;
use App\Notifications\ReversementEffectueNotification;
use App\Notifications\ReversementEnAttenteNotification;
use App\Support\ReglagesPlateforme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Collecteur de paiements de la plateforme (vague C, point 5).
 *
 * Le client regle sa commande sur le numero Mobile Money de la plateforme :
 * la commission est prelevee automatiquement et le net est prepare en
 * reversement vers le compte du professionnel.
 */
class CollecteurPlateformeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Active un numero de collecte Orange Money.
     */
    private function configurerCollecteur(string $numero = '650123456'): void
    {
        Setting::create([
            'key' => ReglagesPlateforme::CLE_NUMERO_ORANGE_MONEY,
            'value' => $numero,
        ]);
    }

    /**
     * Commande de 10 000 FCFA avec 10 % de commission fige.
     */
    private function commandePayable(User $client, User $prestataire): Commande
    {
        return Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant_total' => 10000,
            'taux_commission' => 10,
            'statut' => Commande::STATUT_EN_ATTENTE,
        ]);
    }

    public function test_the_client_can_pay_through_the_collector(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire', 'phone' => '699887766']);
        $commande = $this->commandePayable($client, $prestataire);

        $response = $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP260723.1234.A12345',
                'confirmation' => '1',
            ]);

        $response->assertRedirect(route('client.paiements'));
        $response->assertSessionHas('success');

        // Le paiement est enregistre avec le canal « collecteur », un statut
        // et une reference generes par le serveur.
        $this->assertDatabaseHas('paiements', [
            'commande_id' => $commande->id,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 10000,
            'commission' => 1000,
            'montant_net' => 9000,
            'canal' => Paiement::CANAL_COLLECTEUR,
            'moyen_paiement' => 'orange_money',
            'statut' => Paiement::STATUT_PAYE,
            'reference_transaction' => 'MP260723.1234.A12345',
        ]);

        // Le reversement du net est prepare immediatement.
        $this->assertDatabaseHas('virements', [
            'prestataire_id' => $prestataire->id,
            'montant' => 9000,
            'commission' => 1000,
            'numero_destinataire' => '699887766',
            'statut' => Virement::STATUT_A_VIRER,
        ]);

        // La commande passe en « confirmee ».
        $this->assertSame(Commande::STATUT_CONFIRMEE, $commande->fresh()->statut);
    }

    public function test_the_amount_and_the_commission_are_computed_by_the_server(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        // Le navigateur tente d'imposer un montant et une commission : ils
        // sont ignores, seul le taux fige sur la commande compte.
        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-FAUX-MONTANT',
                'confirmation' => '1',
                'montant' => 1,
                'commission' => 0,
                'montant_net' => 10000,
            ])
            ->assertRedirect(route('client.paiements'));

        $this->assertDatabaseHas('paiements', [
            'commande_id' => $commande->id,
            'montant' => 10000,
            'commission' => 1000,
            'montant_net' => 9000,
        ]);
    }

    public function test_the_client_cannot_choose_a_channel_without_a_configured_number(): void
    {
        // Aucun numero de collecte configure : le canal n'est pas propose.
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('paiements', 0);
        $this->assertDatabaseCount('virements', 0);
    }

    public function test_the_client_cannot_use_a_channel_that_is_not_proposed(): void
    {
        // Seul Orange Money est configure : MTN MoMo n'est pas accepte.
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'mtn_momo',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertSessionHasErrors('canal');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_the_reference_of_the_transaction_is_required(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'confirmation' => '1',
            ])
            ->assertSessionHasErrors('reference_transaction');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_the_client_cannot_pay_the_order_of_somebody_else(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $autreClient = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($autreClient, $prestataire);

        $this->actingAs($client)
            ->get(route('client.commandes.paiement.collecteur.create', $commande->id))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_a_command_that_already_has_a_payment_cannot_be_paid_again(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        Paiement::factory()->create([
            'commande_id' => $commande->id,
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 10000,
            'commission' => 1000,
            'montant_net' => 9000,
            'statut' => Paiement::STATUT_PAYE,
        ]);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('paiements', 1);
        $this->assertDatabaseCount('virements', 0);
    }

    public function test_a_cancelled_command_cannot_be_paid(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);
        $commande->update(['statut' => Commande::STATUT_ANNULEE]);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('paiements', 0);
    }

    public function test_the_professional_and_the_super_admin_are_notified(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        Notification::fake();

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ])
            ->assertRedirect(route('client.paiements'));

        Notification::assertSentTo($prestataire, ReversementEnAttenteNotification::class);
        Notification::assertSentTo($superAdmin, CollecteurPaiementNotification::class);
    }

    public function test_the_collector_payment_page_shows_the_collector_numbers(): void
    {
        $this->configurerCollecteur('650123456');

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->get(route('client.commandes.paiement.collecteur.create', $commande->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Paiement')
                ->has('canaux', 1)
                ->where('canaux.0.value', 'orange_money')
                ->where('canaux.0.numero', '650123456')
                ->where('montant', '10 000 FCFA')
                ->where('commission', '1 000 FCFA')
                ->where('montant_net', '9 000 FCFA')
                ->where('taux_commission', 10)
            );
    }

    public function test_the_super_admin_can_follow_the_reversements(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.reversements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Reversements')
                ->has('virements.data', 1)
                ->where('virements.data.0.montant', '9 000 FCFA')
                ->where('virements.data.0.commission', '1 000 FCFA')
                ->where('virements.data.0.statut', Virement::STATUT_A_VIRER)
                ->where('virements.data.0.statut_libelle', 'À virer')
                ->where('summary.a_virer', '9 000 FCFA')
                ->where('summary.a_virer_count', '1')
            );
    }

    public function test_the_super_admin_can_mark_a_reversement_as_transferred(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire', 'phone' => '699887766']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $virement = Virement::query()->firstOrFail();

        Notification::fake();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reversements.update', $virement->id), [
                'statut' => Virement::STATUT_VIRE,
            ])
            ->assertSessionHas('success');

        $virement->refresh();

        $this->assertSame(Virement::STATUT_VIRE, $virement->statut);
        $this->assertNotNull($virement->date_virement);

        Notification::assertSentTo($prestataire, ReversementEffectueNotification::class);
    }

    public function test_a_reversement_cannot_be_marked_as_transferred_twice(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $virement = Virement::query()->firstOrFail();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reversements.update', $virement->id), [
                'statut' => Virement::STATUT_VIRE,
            ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reversements.update', $virement->id), [
                'statut' => Virement::STATUT_VIRE,
            ])
            ->assertSessionHas('error');
    }

    public function test_a_reversement_without_a_destination_number_is_refused(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        // Le professionnel n'a aucun numero Mobile Money connu.
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $virement = Virement::query()->firstOrFail();

        $this->assertNull($virement->numero_destinataire);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reversements.update', $virement->id), [
                'statut' => Virement::STATUT_VIRE,
            ])
            ->assertSessionHas('error');

        $this->assertSame(Virement::STATUT_A_VIRER, $virement->fresh()->statut);
    }

    public function test_the_super_admin_can_complete_the_destination_number(): void
    {
        $this->configurerCollecteur();

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $virement = Virement::query()->firstOrFail();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.reversements.update', $virement->id), [
                'statut' => Virement::STATUT_VIRE,
                'numero_destinataire' => '699 88 77 66',
            ])
            ->assertSessionHas('success');

        $virement->refresh();

        $this->assertSame(Virement::STATUT_VIRE, $virement->statut);
        $this->assertSame('699887766', $virement->numero_destinataire);
    }

    public function test_a_non_super_admin_cannot_follow_the_reversements(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('super-admin.reversements'))
            ->assertForbidden();
    }

    public function test_the_professional_sees_the_reversement_status(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Paiements')
                ->has('paiements.data', 1)
                ->where('paiements.data.0.virement_statut', Virement::STATUT_A_VIRER)
                ->where('paiements.data.0.virement_libelle', 'À virer')
                ->where('paiements.data.0.canal', 'Via la plateforme')
            );
    }

    public function test_the_client_sees_the_collecteur_channel_on_their_payments(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        $this->actingAs($client)
            ->get(route('client.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Paiements')
                ->has('paiements.data', 1)
                ->where('paiements.data.0.canal', 'Via la plateforme')
                ->where('paiements.data.0.canal_brut', Paiement::CANAL_COLLECTEUR)
            );
    }

    public function test_the_salon_phone_number_is_used_as_the_reversement_destination(): void
    {
        $this->configurerCollecteur();

        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire', 'phone' => '600000000']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'telephone_salon' => '690 11 22 33',
        ]);

        $commande = $this->commandePayable($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.collecteur.store', $commande->id), [
                'canal' => 'orange_money',
                'reference_transaction' => 'MP-REF-1234',
                'confirmation' => '1',
            ]);

        // Le numero du salon est prioritaire sur celui du compte.
        $this->assertDatabaseHas('virements', [
            'numero_destinataire' => '690112233',
        ]);
    }
}
