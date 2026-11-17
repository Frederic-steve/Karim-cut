<?php

namespace Tests\Feature;

use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrestataireValidationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_public_profile_is_hidden_until_the_super_admin_validates_the_professional(): void
    {
        $prestataire = $this->prestataire('attente@example.test');
        $client = User::factory()->create(['role' => 'client']);

        $this->get(route('client.prestataire.show', $prestataire->id))->assertNotFound();

        // La page de reservation est protegee par le middleware « auth » :
        // un visiteur est redirige, un client connecte obtient bien un 404.
        $this->actingAs($client)
            ->get(route('client.prestataire.reserver', $prestataire->id))
            ->assertNotFound();
    }

    public function test_professional_can_preview_their_own_public_profile_without_validation(): void
    {
        $prestataire = $this->prestataire('apercu@example.test');
        Service::factory()->create(['prestataire_id' => $prestataire->id, 'nom_service' => 'Coupe 3 niveaux']);

        $this->actingAs($prestataire)
            ->get(route('prestataire.profil.apercu'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Apercu')
                ->where('statut_validation', 'en_attente')
                ->where('prestataire.nom', 'Studio apercu')
                ->has('prestataire.services', 1)
                ->where('prestataire.services.0.nom', 'Coupe 3 niveaux'));
    }

    public function test_a_client_cannot_open_the_private_preview_of_another_professional(): void
    {
        $prestataire = $this->prestataire('prive@example.test');
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get(route('prestataire.profil.apercu'))->assertForbidden();
    }

    public function test_super_admin_validation_publishes_the_profile_and_notifies_the_professional(): void
    {
        $prestataire = $this->prestataire('valide@example.test');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.professionnels.validation', $prestataire->id), [
                'statut_validation' => 'valide',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('prestataires_profiles', [
            'user_id' => $prestataire->id,
            'statut_validation' => 'valide',
        ]);

        $this->assertDatabaseCount('notifications', 1);
        $this->assertNotNull(
            $prestataire->fresh()->notifications()->first()
        );

        $this->get(route('client.prestataire.show', $prestataire->id))->assertOk();
    }

    public function test_a_profile_cannot_be_validated_twice(): void
    {
        $prestataire = $this->prestataire('deja-valide@example.test', 'valide');
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.professionnels.validation', $prestataire->id), [
                'statut_validation' => 'valide',
            ])
            ->assertStatus(409);
    }
}
