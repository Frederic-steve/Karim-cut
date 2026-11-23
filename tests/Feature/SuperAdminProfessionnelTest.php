<?php

namespace Tests\Feature;

use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuperAdminProfessionnelTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function prestataire(string $email, string $statut = 'en_attente'): User
    {
        $prestataire = User::factory()->create(['role' => 'prestataire', 'email' => $email]);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => $statut,
            'nom_salon' => 'Studio '.str($email)->before('@')->toString(),
            'ville' => 'Douala',
        ]);

        return $prestataire->fresh();
    }

    public function test_super_admin_can_list_the_professionals(): void
    {
        $superAdmin = $this->superAdmin();
        $this->prestataire('a@example.test');
        $this->prestataire('b@example.test', 'valide');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.professionnels.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Professionnels')
                ->has('professionnels.data', 2)
                ->where('summary.total', '2')
                ->where('summary.en_attente', '1')
                ->where('summary.valides', '1')
            );
    }

    public function test_the_professional_list_can_be_filtered_by_status(): void
    {
        $superAdmin = $this->superAdmin();
        $this->prestataire('attente@example.test');
        $this->prestataire('valide@example.test', 'valide');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.professionnels.index', ['statut' => 'en_attente']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('professionnels.data', 1)
                ->where('professionnels.data.0.email', 'attente@example.test')
                ->where('filters.statut', 'en_attente')
            );
    }

    public function test_super_admin_can_consult_the_full_professional_sheet_before_validating(): void
    {
        $superAdmin = $this->superAdmin();
        $prestataire = $this->prestataire('fiche@example.test');
        Service::factory()->create([
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe 3 niveaux',
            'prix' => 5000,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.professionnels.show', $prestataire->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Professionnel')
                ->where('professionnel.id', $prestataire->id)
                ->where('professionnel.nom', 'Studio fiche')
                ->where('professionnel.ville', 'Douala')
                ->where('professionnel.statut', 'en_attente')
                ->where('professionnel.email', 'fiche@example.test')
                ->has('services', 1)
                ->where('services.0.nom', 'Coupe 3 niveaux')
                ->where('services.0.prix', '5 000 FCFA')
                ->has('points_a_completer')
                ->where('points_a_completer', fn ($points) => collect($points)->contains('Quartier non renseigné'))
            );
    }

    public function test_the_sheet_reports_the_missing_information(): void
    {
        $superAdmin = $this->superAdmin();
        $prestataire = $this->prestataire('vide@example.test');

        $this->actingAs($superAdmin)
            ->get(route('super-admin.professionnels.show', $prestataire->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('points_a_completer', fn ($points) => collect($points)->contains('Aucune prestation enregistrée')
                    && collect($points)->contains('Photo de vitrine manquante'))
            );
    }

    public function test_a_client_cannot_consult_the_professional_sheet(): void
    {
        $prestataire = $this->prestataire('prive@example.test');
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get(route('super-admin.professionnels.show', $prestataire->id))
            ->assertForbidden();
    }

    public function test_the_sheet_of_a_client_account_does_not_exist(): void
    {
        $superAdmin = $this->superAdmin();
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($superAdmin)
            ->get(route('super-admin.professionnels.show', $client->id))
            ->assertNotFound();
    }
}
