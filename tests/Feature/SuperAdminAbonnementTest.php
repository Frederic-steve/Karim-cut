<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\User;
use App\Notifications\AbonnementModifieNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SuperAdminAbonnementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_extends_an_active_subscription(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'offre' => 'pro',
            'montant' => 10000,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now()->subDays(10),
            'fin' => now()->addDays(20),
        ]);

        Notification::fake();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.prolonger', $subscription), ['mois' => 3])
            ->assertRedirect()
            ->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame('actif', $subscription->statut);
        // La periode est poussee de trois mois, le tarif reste inchange.
        $this->assertSame(10000, (int) $subscription->montant);
        $this->assertSame(
            now()->addDays(20)->addMonths(3)->format('Y-m-d'),
            $subscription->fin->format('Y-m-d')
        );

        Notification::assertSentTo($provider, AbonnementModifieNotification::class);
    }

    public function test_extension_is_rejected_for_a_pending_subscription(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'statut' => Abonnement::STATUT_EN_ATTENTE,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.prolonger', $subscription), ['mois' => 3])
            ->assertStatus(409);

        $this->assertSame(Abonnement::STATUT_EN_ATTENTE, $subscription->fresh()->statut);
    }

    public function test_free_subscription_cannot_be_extended(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'offre' => 'free',
            'montant' => 0,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now()->subMonth(),
            'fin' => null,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.prolonger', $subscription), ['mois' => 3])
            ->assertStatus(409);

        $this->assertNull($subscription->fresh()->fin);
    }

    public function test_extension_duration_is_bounded(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'statut' => Abonnement::STATUT_ACTIF,
            'fin' => now()->addMonth(),
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.prolonger', $subscription), ['mois' => 36])
            ->assertSessionHasErrors('mois');
    }

    public function test_super_admin_changes_the_plan_and_the_server_recomputes_the_amount(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'offre' => 'basic',
            'montant' => 5000,
            'statut' => Abonnement::STATUT_ACTIF,
            'debut' => now()->subDays(5),
            'fin' => now()->addDays(25),
        ]);

        Notification::fake();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.formule', $subscription), [
                'offre' => 'premium',
                // Le montant envoye par le navigateur est ignore.
                'montant' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame('premium', $subscription->offre);
        $this->assertSame(20000, (int) $subscription->montant);
        $this->assertSame('actif', $subscription->statut);
        $this->assertSame(now()->format('Y-m-d'), $subscription->debut->format('Y-m-d'));
        $this->assertSame(now()->addMonth()->format('Y-m-d'), $subscription->fin->format('Y-m-d'));

        Notification::assertSentTo($provider, AbonnementModifieNotification::class);
    }

    public function test_changing_to_the_same_plan_is_refused(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'offre' => 'pro',
            'statut' => Abonnement::STATUT_ACTIF,
            'fin' => now()->addMonth(),
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.formule', $subscription), ['offre' => 'pro'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('pro', $subscription->fresh()->offre);
    }

    public function test_unknown_plan_is_rejected(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $provider->id,
            'offre' => 'pro',
            'statut' => Abonnement::STATUT_ACTIF,
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.abonnements.formule', $subscription), ['offre' => 'platinum'])
            ->assertSessionHasErrors('offre');
    }

    public function test_a_professional_cannot_extend_or_change_a_subscription(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $other = User::factory()->create(['role' => 'prestataire']);

        $subscription = Abonnement::factory()->create([
            'prestataire_id' => $other->id,
            'statut' => Abonnement::STATUT_ACTIF,
            'fin' => now()->addMonth(),
        ]);

        $this->actingAs($provider)
            ->patch(route('super-admin.abonnements.prolonger', $subscription), ['mois' => 3])
            ->assertForbidden();

        $this->actingAs($provider)
            ->patch(route('super-admin.abonnements.formule', $subscription), ['offre' => 'premium'])
            ->assertForbidden();
    }
}
