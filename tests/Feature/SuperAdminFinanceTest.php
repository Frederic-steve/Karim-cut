<?php

namespace Tests\Feature;

use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_real_financial_metrics_and_can_update_global_commission(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $client = User::factory()->create(['role' => 'client']);
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::create([
            'user_id' => $provider->id,
            'statut_validation' => 'en_attente',
        ]);
        Paiement::create([
            'client_id' => $client->id,
            'prestataire_id' => $provider->id,
            'montant' => 10000,
            'commission' => 500,
            'montant_net' => 9500,
            'moyen_paiement' => 'mobile_money',
            'canal' => Paiement::CANAL_COLLECTEUR,
            'statut' => 'payé',
            'reference' => 'KC-TEST-1',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Dashboard')
                ->where('commissionRate', 5)
                ->where('stats.0.value', '1')
                ->where('stats.1.value', '1')
                ->where('stats.2.value', '1')
                ->where('stats.4.value', '10 000 FCFA')
                ->where('stats.5.value', '500 FCFA')
                ->where('stats.6.value', '0 FCFA')
                ->where('recentPayments.0.reference', 'KC-TEST-1'));

        $this->patch(route('super-admin.commission.update'), ['commission' => 7.5])
            ->assertRedirect();

        $this->assertSame('7.5', Setting::valueFor('commission_plateforme'));
        $this->assertSame(7.5, Setting::numericFor('commission_plateforme'));
    }

    public function test_non_super_admin_cannot_change_global_commission(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->patch(route('super-admin.commission.update'), ['commission' => 7.5])
            ->assertForbidden();
    }
}
