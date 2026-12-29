<?php

namespace Tests\Feature;

use App\Contracts\PasserelleMobileMoney;
use App\Models\Abonnement;
use App\Models\PaiementAbonnement;
use App\Models\User;
use App\Support\MobileMoney\ConfirmationPaiement;
use App\Support\MobileMoney\PaiementRefuse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Passerelle de test : aucune requete reseau.
 */
class PasserelleDeTest implements PasserelleMobileMoney
{
    public static bool $refuser = false;

    /** @var list<string> */
    public static array $numeros = [];

    public function demanderPaiement(PaiementAbonnement $paiement, string $numero): string
    {
        if (self::$refuser) {
            throw new PaiementRefuse('refus de test');
        }

        self::$numeros[] = $numero;

        return 'FOURNISSEUR-'.$paiement->id;
    }

    public function lireConfirmation(Request $request): ?ConfirmationPaiement
    {
        if ($request->header('X-Signature') !== 'secret-de-test') {
            return null;
        }

        return new ConfirmationPaiement(
            reference: (string) $request->input('reference'),
            reussi: $request->input('statut') === 'SUCCESS',
            montant: (int) $request->input('montant'),
            referenceFournisseur: $request->input('transaction'),
        );
    }
}

/**
 * Paiement automatique des abonnements (Mobile Money).
 */
class PaiementAbonnementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        PasserelleDeTest::$refuser = false;
        PasserelleDeTest::$numeros = [];
    }

    private function activerPasserelle(): void
    {
        config([
            'mobile_money.actif' => true,
            'mobile_money.fournisseur' => 'test',
            'mobile_money.passerelles' => ['test' => PasserelleDeTest::class],
        ]);
    }

    private function lancer(User $prestataire, array $donnees = []): TestResponse
    {
        return $this->actingAs($prestataire)->post(route('prestataire.abonnements.paiement'), array_merge([
            'offre' => 'pro',
            'operateur' => 'mtn_momo',
            'numero' => '6 77 12 34 56',
        ], $donnees));
    }

    private function confirmer(PaiementAbonnement $paiement, array $donnees = [], string $signature = 'secret-de-test'): TestResponse
    {
        return $this->withHeader('X-Signature', $signature)->postJson(route('mobile-money.notification'), array_merge([
            'reference' => $paiement->reference,
            'statut' => 'SUCCESS',
            'montant' => $paiement->montant,
            'transaction' => 'MTN-1',
        ], $donnees));
    }

    public function test_sans_compte_marchand_le_paiement_automatique_est_indisponible(): void
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $this->lancer($prestataire)->assertNotFound();
        $this->postJson(route('mobile-money.notification'), [])->assertNotFound();

        $this->actingAs($prestataire)->get(route('prestataire.abonnements'))
            ->assertInertia(fn (Assert $page) => $page->where('paiementAutomatique', false)->where('paiementEnCours', null));

        $this->assertDatabaseCount('abonnements', 0);
    }

    public function test_le_paiement_est_demande_au_prix_du_serveur_sans_activer_l_abonnement(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $this->lancer($prestataire, ['montant' => 1])->assertRedirect()->assertSessionHas('success');

        $abonnement = Abonnement::sole();
        $paiement = PaiementAbonnement::sole();

        $this->assertSame('en_attente', $abonnement->statut);
        $this->assertSame(5000, $abonnement->montant);
        $this->assertSame(5000, $paiement->montant);
        $this->assertSame(['237677123456'], PasserelleDeTest::$numeros);
        $this->assertSame(str_repeat('•', 10).'56', $paiement->numero_masque);
        $this->assertSame('FOURNISSEUR-'.$paiement->id, $paiement->reference_fournisseur);
    }

    public function test_la_confirmation_active_l_abonnement_une_seule_fois(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $ancien = Abonnement::factory()->create(['prestataire_id' => $prestataire->id, 'offre' => 'free', 'montant' => 0, 'statut' => 'actif']);
        $this->lancer($prestataire);
        $paiement = PaiementAbonnement::sole();

        $this->confirmer($paiement)->assertOk();
        $this->confirmer($paiement)->assertOk();

        $abonnement = $paiement->abonnement->fresh();
        $this->assertSame('actif', $abonnement->statut);
        $this->assertTrue($abonnement->fin->isSameDay(now()->addMonth()));
        $this->assertSame('reussi', $paiement->fresh()->statut);
        $this->assertSame('expire', $ancien->fresh()->statut);
        $this->assertSame(1, $prestataire->notifications()->count());
    }

    public function test_une_confirmation_non_signee_est_refusee(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->lancer($prestataire);
        $paiement = PaiementAbonnement::sole();

        $this->confirmer($paiement, [], 'faux')->assertForbidden();

        $this->assertSame('en_attente', $paiement->abonnement->fresh()->statut);
    }

    public function test_un_montant_different_n_active_rien(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->lancer($prestataire);
        $paiement = PaiementAbonnement::sole();

        $this->confirmer($paiement, ['montant' => 100])->assertOk();

        $this->assertSame('echoue', $paiement->fresh()->statut);
        $this->assertSame('refuse', $paiement->abonnement->fresh()->statut);
    }

    public function test_un_paiement_echoue_n_active_rien(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->lancer($prestataire);
        $paiement = PaiementAbonnement::sole();

        $this->confirmer($paiement, ['statut' => 'FAILED'])->assertOk();

        $this->assertSame('refuse', $paiement->abonnement->fresh()->statut);
    }

    public function test_un_refus_du_fournisseur_permet_de_recommencer(): void
    {
        $this->activerPasserelle();
        PasserelleDeTest::$refuser = true;
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $this->lancer($prestataire)->assertSessionHasErrors('numero');

        $this->assertDatabaseCount('abonnements', 0);
        $this->assertDatabaseCount('paiements_abonnement', 0);
    }

    public function test_un_numero_invalide_ou_une_offre_gratuite_sont_refuses(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $this->lancer($prestataire, ['numero' => '12345'])->assertSessionHasErrors('numero');
        $this->lancer($prestataire, ['offre' => 'free'])->assertSessionHasErrors('offre');

        $this->assertDatabaseCount('abonnements', 0);
    }

    public function test_une_demande_en_attente_bloque_une_seconde_demande(): void
    {
        $this->activerPasserelle();
        $prestataire = User::factory()->create(['role' => 'prestataire']);

        $this->lancer($prestataire);
        $this->lancer($prestataire, ['offre' => 'premium'])->assertSessionHasErrors('offre');

        $this->assertDatabaseCount('abonnements', 1);
    }

    public function test_seul_un_prestataire_peut_lancer_un_paiement(): void
    {
        $this->activerPasserelle();
        $client = User::factory()->create(['role' => 'client']);

        $this->lancer($client)->assertForbidden();
    }
}
