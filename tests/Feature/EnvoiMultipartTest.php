<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Envoi des formulaires contenant des fichiers.
 *
 * Contrainte PHP : le corps d'une requete `multipart/form-data` n'est analyse
 * que pour les requetes POST. Un PATCH multipart arrive donc vide au
 * serveur, et la validation signale « champ obligatoire » sur tous les
 * champs obligatoires alors que la saisie a bien ete faite.
 *
 * La forme correcte est un POST avec le champ `_method` (method spoofing
 * Laravel). Ces tests verrouillent cette forme et le garde-fou qui refuse
 * l'autre.
 */
class EnvoiMultipartTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PNG 1x1 valide : la verification des fichiers du serveur s'appuie sur
     * `getimagesize()`, qui ne depend pas de l'extension GD (absente de
     * l'environnement de test).
     */
    private function imageFausse(string $nom = 'photo.png'): UploadedFile
    {
        $contenu = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($nom, $contenu);
    }

    private function prestataire(): User
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => 'valide',
        ]);

        return $prestataire->fresh();
    }

    public function test_la_fiche_du_salon_se_met_a_jour_avec_un_envoi_post_et_method_override(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $reponse = $this->actingAs($prestataire)->post(route('prestataire.profil.update'), [
            '_method' => 'PATCH',
            'nom_salon' => 'Salon Élégance',
            'type_professionnel' => 'coiffeuse',
            'ville' => 'Douala',
            'quartier' => 'Bonapriso',
            'accepte_domicile' => '1',
            'photo_vitrine' => $this->imageFausse('couverture.png'),
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prestataires_profiles', [
            'user_id' => $prestataire->id,
            'nom_salon' => 'Salon Élégance',
            'type_professionnel' => 'coiffeuse',
            'ville' => 'Douala',
            'accepte_domicile' => 1,
        ]);

        $photo = $prestataire->prestataireProfile->fresh()->photo_vitrine;
        $this->assertNotNull($photo);
        $this->assertTrue(Storage::disk('public')->exists($photo), 'La photo du salon doit etre enregistree sur le disque public.');
    }

    public function test_un_envoi_multipart_patch_est_refuse_avec_un_message_explicite(): void
    {
        $prestataire = $this->prestataire();

        $reponse = $this->actingAs($prestataire)->call(
            'PATCH',
            route('prestataire.profil.update'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'multipart/form-data; boundary=----Test']
        );

        $reponse->assertStatus(405);
        $this->assertStringContainsString('_method', $reponse->getContent());
    }

    public function test_la_fiche_du_salon_se_met_a_jour_sans_fichier(): void
    {
        $prestataire = $this->prestataire();

        $reponse = $this->actingAs($prestataire)->patch(route('prestataire.profil.update'), [
            'nom_salon' => 'Salon Nom',
            'type_professionnel' => 'barbier',
            'ville' => 'Yaoundé',
            'accepte_domicile' => '0',
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prestataires_profiles', [
            'user_id' => $prestataire->id,
            'nom_salon' => 'Salon Nom',
            'ville' => 'Yaoundé',
            'accepte_domicile' => 0,
        ]);
    }

    public function test_une_case_a_cocher_non_cochee_n_est_pas_une_erreur(): void
    {
        $prestataire = $this->prestataire();

        $reponse = $this->actingAs($prestataire)->patch(route('prestataire.profil.update'), [
            'nom_salon' => 'Salon Nom',
            'type_professionnel' => 'coiffeur',
            'ville' => 'Kribi',
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prestataires_profiles', [
            'user_id' => $prestataire->id,
            'accepte_domicile' => 0,
        ]);
    }

    public function test_un_employe_peut_etre_modifie_avec_une_photo(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();
        $service = Service::factory()->create(['prestataire_id' => $prestataire->id]);
        $employe = Employee::factory()->create([
            'prestataire_id' => $prestataire->id,
            'nom' => 'Ancien Nom',
        ]);

        $reponse = $this->actingAs($prestataire)->post(route('prestataire.employes.update', $employe), [
            '_method' => 'PATCH',
            'nom' => 'Nouveau Nom',
            'poste' => 'Coiffeuse',
            'statut' => 'actif',
            'services' => [$service->id],
            'photo' => $this->imageFausse('employe.png'),
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $employe = $employe->fresh();
        $this->assertSame('Nouveau Nom', $employe->nom);
        $this->assertNotNull($employe->photo);
        $this->assertTrue(
            Storage::disk('public')->exists($employe->photo),
            'La photo de l\'employe doit etre enregistree sur le disque public.'
        );
    }
}
