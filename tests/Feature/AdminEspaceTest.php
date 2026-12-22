<?php

namespace Tests\Feature;

use App\Models\PrestataireProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Espace administrateur : les pages doivent s'ouvrir meme si un
 * professionnel n'a encore recu aucun avis (erreur 500 corrigee).
 */
class AdminEspaceTest extends TestCase
{
    use RefreshDatabase;

    private function adminAvecProfessionnelSansAvis(): User
    {
        $professionnel = User::factory()->create(['role' => 'prestataire']);

        PrestataireProfile::create([
            'user_id' => $professionnel->id,
            'nom_salon' => 'Salon sans avis',
            'type_professionnel' => 'barbier',
            'ville' => 'Douala',
            'statut_validation' => 'valide',
        ]);

        return User::factory()->create(['role' => 'admin']);
    }

    public function test_le_tableau_de_bord_s_ouvre_avec_un_professionnel_sans_avis(): void
    {
        $this->actingAs($this->adminAvecProfessionnelSansAvis())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Dashboard')
                ->where('prestataires.0.note', null)
                ->where('prestataires.0.nombre_avis', 0));
    }

    public function test_l_annuaire_s_ouvre_avec_un_professionnel_sans_avis(): void
    {
        $this->actingAs($this->adminAvecProfessionnelSansAvis())
            ->get(route('admin.prestataires'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Prestataires')
                ->where('prestataires.data.0.note', null));
    }
}
