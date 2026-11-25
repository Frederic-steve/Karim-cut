<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\PrestataireProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Chantier 4 — vagues 1a : favoris du client (spec §33).
 *
 * Couvre l'ajout, l'idempotence, le retrait, l'isolation entre clients et
 * l'accès des non-clients.
 */
class FavorisTest extends TestCase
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

    public function test_un_client_peut_mettre_un_professionnel_en_favori(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        $this->actingAs($client)
            ->post(route('client.favoris.store', $prestataire))
            ->assertRedirect();

        $this->assertSame(1, Favorite::where('user_id', $client->id)->count());
        $this->assertDatabaseHas('favorites', [
            'user_id' => $client->id,
            'prestataire_id' => $prestataire->id,
        ]);
    }

    public function test_ajouter_deux_fois_le_meme_professionnel_ne_cree_pas_de_doublon(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));
        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));

        $this->assertSame(1, Favorite::where('user_id', $client->id)->count());
    }

    public function test_un_client_peut_retirer_un_professionnel_de_ses_favoris(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));

        $this->actingAs($client)
            ->delete(route('client.favoris.destroy', $prestataire))
            ->assertRedirect();

        $this->assertSame(0, Favorite::where('user_id', $client->id)->count());
    }

    public function test_un_client_ne_voit_que_ses_propres_favoris(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $autreClient = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));

        // Le favori appartient au premier client.
        $this->assertSame(1, $client->favoris()->count());
        $this->assertSame(0, $autreClient->favoris()->count());

        // Retirer le favori de l'autre client ne supprime pas celui du premier.
        $this->actingAs($autreClient)
            ->delete(route('client.favoris.destroy', $prestataire))
            ->assertRedirect();

        $this->assertSame(1, Favorite::where('user_id', $client->id)->count());
    }

    public function test_un_client_ne_peut_pas_mettre_un_non_professionnel_en_favori(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $autreClient = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.favoris.store', $autreClient))
            ->assertNotFound();

        $this->assertSame(0, Favorite::count());
    }

    public function test_un_professionnel_non_valide_ne_peut_pas_etre_mis_en_favori(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => 'en_attente',
        ]);

        $this->actingAs($client)
            ->post(route('client.favoris.store', $prestataire->fresh()))
            ->assertNotFound();

        $this->assertSame(0, Favorite::count());
    }

    public function test_un_visiteur_ne_peut_pas_gerer_ses_favoris(): void
    {
        $prestataire = $this->prestataire();

        $this->post(route('client.favoris.store', $prestataire))->assertRedirect(route('login'));
        $this->delete(route('client.favoris.destroy', $prestataire))->assertRedirect(route('login'));
        $this->get(route('client.favoris'))->assertRedirect(route('login'));
    }

    public function test_un_prestataire_ne_peut_pas_utiliser_les_favoris_du_client(): void
    {
        $prestataire = $this->prestataire();

        $this->actingAs($prestataire)->get(route('client.favoris'))->assertForbidden();
        $this->actingAs($prestataire)->post(route('client.favoris.store', $prestataire))->assertForbidden();
    }

    public function test_la_page_des_favoris_liste_les_professionnels_du_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));

        $this->actingAs($client)
            ->get(route('client.favoris'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Client/Favoris')
                ->has('favoris.data', 1)
                ->where('favoris.data.0.prestataire.id', $prestataire->id)
            );
    }

    public function test_la_fiche_publique_indique_si_le_professionnel_est_en_favori(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $prestataire = $this->prestataire();

        // Avant ajout : le professionnel n'est pas en favori.
        $this->actingAs($client)
            ->get(route('client.prestataire.show', $prestataire))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('est_favori', false));

        $this->actingAs($client)->post(route('client.favoris.store', $prestataire));

        // Apres ajout : le bouton favori se met a jour.
        $this->actingAs($client)
            ->get(route('client.prestataire.show', $prestataire))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('est_favori', true));
    }

    public function test_un_visiteur_voit_la_fiche_publique_sans_favori(): void
    {
        $prestataire = $this->prestataire();

        // La fiche publique est accessible sans connexion : le bouton
        // « favori » doit alors rester inactif, sans erreur.
        $this->get(route('client.prestataire.show', $prestataire))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('est_favori', false));
    }
}
