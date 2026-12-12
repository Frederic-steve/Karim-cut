<?php

namespace Tests\Feature;

use App\Models\Paiement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminPaiementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_follow_the_payments_and_the_commissions(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        Paiement::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 10000,
            'commission' => 500,
            'montant_net' => 9500,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-TEST-9',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Paiements')
                ->has('paiements.data', 1)
                ->where('paiements.data.0.reference', 'KC-TEST-9')
                // Reglement au salon : la plateforme n'a rien preleve, le
                // professionnel a garde la totalite du montant (spec §19).
                ->where('paiements.data.0.commission', '0 FCFA')
                ->where('paiements.data.0.net', '10 000 FCFA')
                ->where('summary.transactions', '1')
                ->where('summary.montant', '10 000 FCFA')
                // Le paiement n'est pas passe par le collecteur : rien n'a ete
                // encaisse par la plateforme.
                ->where('summary.montant_encaisse', '0 FCFA')
                ->where('summary.commissions_encaissees', '0 FCFA')
                ->where('summary.reglements_salon', '10 000 FCFA')
            );
    }

    public function test_super_admin_sees_the_commissions_split_by_canal(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        // Collecteur : l'argent est passe par la plateforme.
        Paiement::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 10000,
            'commission' => 500,
            'montant_net' => 9500,
            'canal' => Paiement::CANAL_COLLECTEUR,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-COLLECTEUR',
        ]);

        // Direct : reglement au salon, l'argent est reste chez le professionnel.
        Paiement::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'montant' => 4000,
            'commission' => 200,
            'montant_net' => 3800,
            'canal' => Paiement::CANAL_DIRECT,
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-DIRECT',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.paiements'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Paiements')
                ->where('summary.transactions', '2')
                ->where('summary.montant', '14 000 FCFA')
                ->where('summary.montant_encaisse', '10 000 FCFA')
                ->where('summary.commissions_encaissees', '500 FCFA')
                // Le reglement au salon apparait dans son propre volume :
                // ce n'est pas une commission a recouvrer (spec §19).
                ->where('summary.reglements_salon', '4 000 FCFA')
            );
    }

    public function test_the_payment_list_can_be_filtered_by_status(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        Paiement::factory()->create([
            'statut' => Paiement::STATUT_PAYE,
            'reference' => 'KC-ENCAISSE',
        ]);
        Paiement::factory()->create([
            'statut' => Paiement::STATUT_EN_ATTENTE,
            'reference' => 'KC-EN-ATTENTE',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.paiements', ['statut' => 'encaisse']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('paiements.data', 1)
                ->where('paiements.data.0.reference', 'KC-ENCAISSE')
            );
    }

    public function test_a_non_super_admin_cannot_follow_the_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('super-admin.paiements'))
            ->assertForbidden();
    }
}
