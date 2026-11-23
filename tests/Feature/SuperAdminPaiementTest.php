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
                ->where('paiements.data.0.commission', '500 FCFA')
                ->where('paiements.data.0.net', '9 500 FCFA')
                ->where('summary.transactions', '1')
                ->where('summary.montant', '10 000 FCFA')
                ->where('summary.commissions', '500 FCFA')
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
