<?php

namespace Tests\Feature;

use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Illustrations des prestations.
 *
 * Chaque prestation peut porter une image d'illustration (resultat attendu,
 * coiffure, soin...). Elle est stockee sur le disque `public`, affichee sur la
 * fiche publique, l'apercu prive et la page d'accueil.
 *
 * Ces tests verrouillent :
 * - l'enregistrement, le remplacement et le retrait de l'illustration ;
 * - le refus d'un fichier qui n'est pas une image ;
 * - l'isolation entre professionnels ;
 * - la suppression du fichier lors de la suppression de la prestation.
 */
class IllustrationsPrestationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * PNG 1x1 valide : la verification des fichiers s'appuie sur
     * `getimagesize()`, qui ne depend pas de l'extension GD (absente de
     * l'environnement de test).
     */
    private function imageFausse(string $nom = 'illustration.png'): UploadedFile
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

    public function test_une_prestation_peut_recevoir_une_illustration(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $reponse = $this->actingAs($prestataire)->post(route('prestataire.services.store'), [
            'nom_service' => 'Coupe femme',
            'description' => 'Coupe et brushing',
            'prix' => 15000,
            'duree_minutes' => 45,
            'type_service' => 'salon',
            'image' => $this->imageFausse(),
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $service = Service::firstOrFail();

        $this->assertNotNull($service->image);
        $this->assertStringStartsWith('prestataires/'.$prestataire->id.'/prestations/'.$service->id, $service->image);
        $this->assertTrue(
            Storage::disk('public')->exists($service->image),
            'L\'illustration doit etre enregistree sur le disque public.'
        );
    }

    public function test_une_illustration_est_remplacee_et_l_ancien_fichier_supprime(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $service = Service::factory()->create(['prestataire_id' => $prestataire->id]);
        $ancien = 'prestataires/'.$prestataire->id.'/prestations/'.$service->id.'/ancienne.png';
        Storage::disk('public')->put($ancien, 'image');
        $service->update(['image' => $ancien]);

        $reponse = $this->actingAs($prestataire)->patch(route('prestataire.services.update', $service), [
            'nom_service' => $service->nom_service,
            'prix' => (int) $service->prix,
            'duree_minutes' => $service->duree_minutes,
            'type_service' => 'salon',
            'image' => $this->imageFausse('nouvelle.png'),
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $service = $service->fresh();

        $this->assertNotSame($ancien, $service->image);
        $this->assertTrue(Storage::disk('public')->exists($service->image));
        $this->assertFalse(
            Storage::disk('public')->exists($ancien),
            'L\'ancienne illustration doit etre supprimee du disque.'
        );
    }

    public function test_l_illustration_peut_etre_retiree_sans_toucher_autre_chose(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $service = Service::factory()->create(['prestataire_id' => $prestataire->id]);
        $chemin = 'prestataires/'.$prestataire->id.'/prestations/'.$service->id.'/illustration.png';
        Storage::disk('public')->put($chemin, 'image');
        $service->update(['image' => $chemin]);

        $reponse = $this->actingAs($prestataire)->patch(route('prestataire.services.update', $service), [
            'nom_service' => $service->nom_service,
            'prix' => (int) $service->prix,
            'duree_minutes' => $service->duree_minutes,
            'type_service' => 'salon',
            'supprimer_image' => '1',
        ]);

        $reponse->assertRedirect();
        $reponse->assertSessionHasNoErrors();

        $this->assertNull($service->fresh()->image);
        $this->assertFalse(Storage::disk('public')->exists($chemin));
    }

    public function test_un_fichier_qui_n_est_pas_une_image_est_refuse(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $faux = UploadedFile::fake()->createWithContent('script.php', '<?php echo "ceci nest pas une image";');

        $reponse = $this->actingAs($prestataire)->post(route('prestataire.services.store'), [
            'nom_service' => 'Coupe femme',
            'prix' => 15000,
            'duree_minutes' => 45,
            'type_service' => 'salon',
            'image' => $faux,
        ]);

        $reponse->assertSessionHasErrors('image');
        $this->assertSame(0, Service::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_un_professionnel_ne_peut_pas_toucher_l_illustration_d_un_autre_salon(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();
        $autre = User::factory()->create(['role' => 'prestataire']);
        $service = Service::factory()->create(['prestataire_id' => $autre->id]);

        $reponse = $this->actingAs($prestataire)->patch(route('prestataire.services.update', $service), [
            'nom_service' => 'Service vole',
            'prix' => 1000,
            'duree_minutes' => 30,
            'type_service' => 'salon',
            'image' => $this->imageFausse(),
        ]);

        $reponse->assertNotFound();
        $this->assertNull($service->fresh()->image);
    }

    public function test_la_suppression_d_une_prestation_supprime_son_illustration(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $service = Service::factory()->create(['prestataire_id' => $prestataire->id]);
        $chemin = 'prestataires/'.$prestataire->id.'/prestations/'.$service->id.'/illustration.png';
        Storage::disk('public')->put($chemin, 'image');
        $service->update(['image' => $chemin]);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.services.destroy', $service))
            ->assertRedirect();

        $this->assertSame(0, Service::count());
        $this->assertFalse(
            Storage::disk('public')->exists($chemin),
            'L\'illustration doit etre supprimee avec la prestation.'
        );
    }

    public function test_la_fiche_publique_expose_l_illustration_de_la_prestation(): void
    {
        Storage::fake('public');
        $prestataire = $this->prestataire();

        $service = Service::factory()->create(['prestataire_id' => $prestataire->id]);
        $chemin = 'prestataires/'.$prestataire->id.'/prestations/'.$service->id.'/illustration.png';
        Storage::disk('public')->put($chemin, 'image');
        $service->update(['image' => $chemin]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.profil.apercu'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('prestataire.services.0.image', fn ($valeur) => is_string($valeur) && str_contains($valeur, $chemin))
            );

        // Sans illustration, la fiche reste valide : l'image vaut null.
        $service->update(['image' => null]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.profil.apercu'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('prestataire.services.0.image', null)
            );
    }
}
