<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Paiement;
use App\Models\PrestataireProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chantier 1 — durcissement de la sécurité.
 *
 * Couvre les règles qui ne doivent pas reposer sur le navigateur :
 * statut et référence du paiement, moyen de paiement, réécriture d'un
 * paiement, commande annulée, plafond des frais de déplacement, rôle inconnu,
 * en-têtes de sécurité et limitation de débit.
 */
class SecurityHardeningTest extends TestCase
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

    private function commande(User $client, User $prestataire, string $statut = 'en_attente'): Commande
    {
        return Commande::create([
            'client_id' => $client->id,
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'lieu_prestation' => 'salon',
            'montant' => 3000,
            'frais_deplacement' => 0,
            'montant_total' => 3000,
            'commission_plateforme' => 0,
            'date_rendez_vous' => now()->addDay(),
            'statut' => $statut,
        ]);
    }

    public function test_the_browser_cannot_choose_the_payment_status(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), [
                'moyen_paiement' => 'mobile_money',
                'statut' => 'en_attente',
                'reference' => 'FAKE-REFERENCE-0001',
            ])
            ->assertRedirect();

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        // Le statut est impose par le serveur.
        $this->assertSame(Paiement::STATUT_PAYE, $paiement->statut);

        // La reference est generee par le serveur, pas reprise du navigateur.
        $this->assertNotSame('FAKE-REFERENCE-0001', $paiement->reference);
        $this->assertStringStartsWith('KC-', $paiement->reference);
    }

    public function test_the_payment_amount_comes_from_the_server(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), [
                'moyen_paiement' => 'mobile_money',
                'montant' => 1,
                'montant_total' => 1,
                'commission' => 0,
                'montant_net' => 1,
            ])
            ->assertRedirect();

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();

        $this->assertSame(3000.0, (float) $paiement->montant);
        // Reglement au salon : la plateforme ne preleve rien (spec §19).
        $this->assertSame(0.0, (float) $paiement->commission);
        $this->assertSame(3000.0, (float) $paiement->montant_net);
    }

    public function test_an_unknown_payment_method_is_rejected(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'bitcoin'])
            ->assertSessionHasErrors('moyen_paiement');

        $this->assertSame(0, Paiement::where('commande_id', $commande->id)->count());
    }

    public function test_an_existing_payment_is_never_rewritten(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire);

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'mobile_money'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $premier = Paiement::where('commande_id', $commande->id)->firstOrFail();

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'cash'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Paiement::where('commande_id', $commande->id)->count());

        $paiement = Paiement::where('commande_id', $commande->id)->firstOrFail();
        $this->assertSame($premier->reference, $paiement->reference);
        $this->assertSame($premier->montant, $paiement->montant);
        $this->assertSame('mobile_money', $paiement->moyen_paiement);
    }

    public function test_a_cancelled_booking_cannot_be_paid_and_keeps_its_status(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, 'annulee');

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'mobile_money'])
            ->assertForbidden();

        $this->assertSame(0, Paiement::where('commande_id', $commande->id)->count());
        $this->assertSame('annulee', $commande->fresh()->statut);
    }

    public function test_a_booking_already_confirmed_is_not_downgraded_by_a_payment(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, 'terminee');

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'mobile_money'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('terminee', $commande->fresh()->statut);
    }

    public function test_an_outsider_cannot_record_a_payment(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire);
        $outsider = User::factory()->create(['role' => 'client']);

        $this->actingAs($outsider)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'mobile_money'])
            ->assertForbidden();

        $this->assertSame(0, Paiement::where('commande_id', $commande->id)->count());
    }

    public function test_a_user_without_a_valid_role_is_refused(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $user->forceFill(['role' => 'role_inconnu'])->save();

        $this->actingAs($user)
            ->get(route('client.dashboard'))
            ->assertForbidden();
    }

    public function test_the_travel_fee_is_capped(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $prestataire->services()->create([
            'nom_service' => 'Coupe classique',
            'prix' => 3000,
            'duree_minutes' => 30,
            'type_service' => 'salon',
        ]);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
                'frais_deplacement' => 5000000,
            ])
            ->assertSessionHasErrors('frais_deplacement');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_the_total_amount_is_recomputed_by_the_server(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $service = $prestataire->services()->create([
            'nom_service' => 'Coupe classique',
            'prix' => 3000,
            'duree_minutes' => 30,
            'type_service' => 'salon',
        ]);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
                'frais_deplacement' => 2000,
                'montant_total' => 999999,
            ])
            ->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();
        $this->assertSame(3000.0, (float) $commande->montant);
        $this->assertSame(2000.0, (float) $commande->frais_deplacement);
        $this->assertSame(5000.0, (float) $commande->montant_total);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString(
            "default-src 'self'",
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    /**
     * Une réponse servie à un utilisateur connecté ne doit pas être
     * conservée par le navigateur (ni cache HTTP, ni « bfcache ») : après une
     * déconnexion, un retour arrière ne doit pas pouvoir réafficher une page
     * qui contenait le compte connecté.
     */
    public function test_authenticated_pages_are_not_kept_in_the_browser_cache(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $response = $this->actingAs($client)->get('/');

        // Symfony réordonne les directives : seule leur présence est vérifiée.
        $cacheControl = (string) $response->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    /**
     * Les pages publiques restent, elles, admissibles au cache du
     * navigateur : la protection ne concerne que les réponses authentifiées.
     */
    public function test_public_pages_can_still_be_cached_by_the_browser(): void
    {
        $response = $this->get('/');

        $this->assertStringNotContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control')
        );
    }

    /**
     * Le serveur de developpement Vite doit etre autorise par la CSP, sinon
     * ses scripts sont bloques et la page s'affiche en blanc.
     *
     * Deux pieges sont coves :
     *  - l'hote reel du serveur (lu dans `public/hot`) doit etre autorise ;
     *  - une adresse IPv6 litterale (`http://[::1]:5173`) est REJETEE par les
     *    navigateurs comme source de CSP : elle ne doit donc pas etre ajoutee.
     */
    public function test_the_csp_allows_the_vite_development_server(): void
    {
        // Les origines du serveur de developpement ne sont autorisees qu'en
        // environnement `local` : la suite tourne en `testing`.
        $this->app['env'] = 'local';

        $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('script-src', $csp);
        $this->assertStringContainsString('http://127.0.0.1:5173', $csp);
        $this->assertStringContainsString('http://localhost:5173', $csp);

        // Une origine IPv6 litterale n'est pas une source CSP valide.
        $this->assertStringNotContainsString('[::1]', $csp);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($tentative = 1; $tentative <= 5; $tentative++) {
            $this->post(route('register'), [
                'name' => 'Client '.$tentative,
                'email' => "client{$tentative}@example.test",
                'account_type' => 'client',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ]);
        }

        // La 6e tentative est bloquee par le limiteur de debit.
        $this->post(route('register'), [
            'name' => 'Client 6',
            'email' => 'client6@example.test',
            'account_type' => 'client',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertStatus(429);

        $this->assertSame(5, User::where('email', 'like', 'client%@example.test')->count());
    }

    public function test_recording_a_payment_confirms_a_pending_booking(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();
        $commande = $this->commande($client, $prestataire, 'en_attente');

        $this->actingAs($client)
            ->post(route('client.commandes.paiement.store', $commande), ['moyen_paiement' => 'cash'])
            ->assertRedirect();

        // L'ecriture du paiement et le passage de la commande a l'etat
        // « confirmee » forment un tout : si l'ecriture echoue, la commande
        // n'est pas modifiee.
        $this->assertSame('confirmee', $commande->fresh()->statut);
        $this->assertSame(1, Paiement::where('commande_id', $commande->id)->count());
    }
}
