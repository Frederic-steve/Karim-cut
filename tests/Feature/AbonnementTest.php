<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AbonnementTest extends TestCase
{
    use RefreshDatabase;

    public function test_paid_subscription_uses_server_price_and_waits_for_admin_validation(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);

        $this->actingAs($provider)
            ->post(route('prestataire.abonnements.store'), [
                'offre' => 'pro',
                'moyen_paiement' => 'orange_money',
                'reference_paiement' => 'OM-123456',
                'montant' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('abonnements', [
            'prestataire_id' => $provider->id,
            'offre' => 'pro',
            'montant' => 10000,
            'statut' => 'en_attente',
            'reference_paiement' => 'OM-123456',
            'debut' => null,
        ]);
    }

    public function test_free_subscription_is_activated_immediately(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);

        $this->actingAs($provider)
            ->post(route('prestataire.abonnements.store'), ['offre' => 'free'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('abonnements', [
            'prestataire_id' => $provider->id,
            'offre' => 'free',
            'montant' => 0,
            'statut' => 'actif',
        ]);
    }

    public function test_only_super_admin_can_approve_a_paid_subscription(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $subscription = Abonnement::factory()->create(['prestataire_id' => $provider->id]);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.update', $subscription), ['statut' => 'actif'])
            ->assertRedirect();

        $subscription->refresh();
        $this->assertSame('actif', $subscription->statut);
        $this->assertSame($superAdmin->id, $subscription->valide_par);
        $this->assertNotNull($subscription->debut);
        $this->assertSame(now()->addMonth()->format('Y-m-d'), $subscription->fin->format('Y-m-d'));

        $this->actingAs($provider)
            ->patch(route('super-admin.abonnements.update', $subscription), ['statut' => 'refuse'])
            ->assertForbidden();
    }
}
