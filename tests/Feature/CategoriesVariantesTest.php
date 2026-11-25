<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\Commande;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Chantier 3 — categories et variantes de prestations (spec §6, §7).
 *
 * §6 : chaque prestation porte une categorie (taxonomie globale geree par le
 * Super Admin) et un statut actif / inactif. Une prestation inactive reste
 * dans le catalogue du professionnel mais n'est plus proposee aux clients.
 *
 * §7 : une prestation peut proposer plusieurs variantes, chacune avec son
 * propre prix et sa propre duree. Le prix et la duree retenus sont
 * recalcules par le serveur : le navigateur ne peut pas les fixer.
 *
 * Les regles de securite verifiees ici :
 *
 *  - un professionnel ne gere que les variantes de ses propres prestations ;
 *  - seule la Super Administration gere les categories ;
 *  - une categorie portee par des prestations ne peut pas etre supprimee.
 */
class CategoriesVariantesTest extends TestCase
{
    use RefreshDatabase;

    private function prestataire(bool $valide = true): User
    {
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => $valide ? 'valide' : 'en_attente',
        ]);

        return $prestataire->fresh();
    }

    private function service(User $prestataire, array $attributs = []): Service
    {
        return Service::factory()->create(array_merge([
            'prestataire_id' => $prestataire->id,
            'nom_service' => 'Coupe classique',
            'prix' => 5000,
            'duree_minutes' => 60,
            'type_service' => 'salon',
        ], $attributs));
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function categorie(array $attributs = []): Categorie
    {
        return Categorie::factory()->create(array_merge([
            'nom' => 'Coupe femme',
            'actif' => true,
            'ordre' => 0,
        ], $attributs));
    }

    // ------------------------------------------------------------------
    // §7 — Variantes de prestation
    // ------------------------------------------------------------------

    public function test_a_provider_can_add_a_variant_to_their_own_service(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $service), [
                'nom' => 'Coupe longue',
                'description' => 'Cheveux longs',
                'prix' => 7500,
                'duree_minutes' => 90,
                'actif' => true,
            ])
            ->assertRedirect();

        $variante = ServiceVariant::where('service_id', $service->id)->firstOrFail();

        $this->assertSame('Coupe longue', $variante->nom);
        $this->assertSame(7500.0, (float) $variante->prix);
        $this->assertSame(90, $variante->duree_minutes);
        $this->assertTrue($variante->actif);
    }

    public function test_a_provider_cannot_add_a_variant_to_another_professionals_service(): void
    {
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $service = $this->service($autre);

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $service), [
                'nom' => 'Coupe longue',
                'prix' => 7500,
                'duree_minutes' => 90,
            ])
            ->assertNotFound();

        $this->assertSame(0, ServiceVariant::count());
    }

    public function test_a_provider_cannot_update_a_variant_of_another_professional(): void
    {
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $variante = ServiceVariant::factory()->create([
            'service_id' => $this->service($autre)->id,
            'nom' => 'Coupe longue',
            'prix' => 7500,
            'duree_minutes' => 90,
        ]);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.variantes.update', $variante), [
                'nom' => 'Pirate',
                'prix' => 1,
                'duree_minutes' => 10,
            ])
            ->assertNotFound();

        $this->assertSame('Coupe longue', $variante->fresh()->nom);
        $this->assertSame(7500.0, (float) $variante->fresh()->prix);
    }

    public function test_a_provider_cannot_delete_a_variant_of_another_professional(): void
    {
        $prestataire = $this->prestataire();
        $autre = $this->prestataire();
        $variante = ServiceVariant::factory()->create([
            'service_id' => $this->service($autre)->id,
            'nom' => 'Coupe longue',
            'prix' => 7500,
            'duree_minutes' => 90,
        ]);

        $this->actingAs($prestataire)
            ->delete(route('prestataire.variantes.destroy', $variante))
            ->assertNotFound();

        $this->assertSame(1, ServiceVariant::count());
    }

    public function test_two_variants_of_the_same_service_cannot_share_the_same_name(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $service), [
                'nom' => 'Coupe longue',
                'prix' => 7500,
                'duree_minutes' => 90,
            ])
            ->assertRedirect();

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $service), [
                'nom' => 'Coupe longue',
                'prix' => 8000,
                'duree_minutes' => 90,
            ])
            ->assertSessionHasErrors('nom');

        $this->assertSame(1, ServiceVariant::count());
    }

    public function test_the_same_variant_name_can_be_used_on_another_service(): void
    {
        $prestataire = $this->prestataire();
        $premiere = $this->service($prestataire, ['nom_service' => 'Coupe femme']);
        $seconde = $this->service($prestataire, ['nom_service' => 'Coupe homme']);

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $premiere), [
                'nom' => 'Classique',
                'prix' => 7500,
                'duree_minutes' => 90,
            ])
            ->assertRedirect();

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.variantes.store', $seconde), [
                'nom' => 'Classique',
                'prix' => 6000,
                'duree_minutes' => 45,
            ])
            ->assertRedirect();

        $this->assertSame(2, ServiceVariant::count());
    }

    public function test_a_provider_can_deactivate_a_variant(): void
    {
        $prestataire = $this->prestataire();
        $variante = ServiceVariant::factory()->create([
            'service_id' => $this->service($prestataire)->id,
            'nom' => 'Coupe longue',
            'prix' => 7500,
            'duree_minutes' => 90,
            'actif' => true,
        ]);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.variantes.update', $variante), [
                'nom' => 'Coupe longue',
                'prix' => 7500,
                'duree_minutes' => 90,
                'actif' => false,
            ])
            ->assertRedirect();

        $this->assertFalse($variante->fresh()->actif);
    }

    public function test_the_provider_catalogue_lists_the_variants_of_each_service(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $variante = ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe longue',
            'prix' => 7500,
            'duree_minutes' => 90,
            'actif' => true,
        ]);

        $this->actingAs($prestataire)
            ->get(route('prestataire.services'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Services')
                ->has('services.data', 1)
                ->where('services.data.0.variantes', fn ($variantes) => count($variantes) === 1)
                ->where('services.data.0.variantes.0.nom', 'Coupe longue')
                ->where('services.data.0.variantes.0.duree', 90),
            );
    }

    // ------------------------------------------------------------------
    // §6 — Categories de prestation (taxonomie globale)
    // ------------------------------------------------------------------

    public function test_the_super_admin_can_create_a_category(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('super-admin.categories.store'), [
                'nom' => 'Coupe femme',
                'description' => 'Prestations cheveux longs',
                'ordre' => 2,
                'actif' => true,
            ])
            ->assertRedirect();

        $categorie = Categorie::where('nom', 'Coupe femme')->firstOrFail();

        $this->assertSame(2, $categorie->ordre);
        $this->assertTrue($categorie->actif);
    }

    public function test_a_non_super_admin_cannot_create_a_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('super-admin.categories.store'), [
                'nom' => 'Coupe femme',
                'actif' => true,
            ])
            ->assertForbidden();

        $this->assertSame(0, Categorie::count());
    }

    public function test_two_categories_cannot_share_the_same_name(): void
    {
        $this->categorie(['nom' => 'Coupe femme']);

        $this->actingAs($this->superAdmin())
            ->post(route('super-admin.categories.store'), [
                'nom' => 'Coupe femme',
                'actif' => true,
            ])
            ->assertSessionHasErrors('nom');

        $this->assertSame(1, Categorie::count());
    }

    public function test_the_super_admin_can_rename_a_category(): void
    {
        $categorie = $this->categorie(['nom' => 'Coupe femme']);

        $this->actingAs($this->superAdmin())
            ->patch(route('super-admin.categories.update', $categorie), [
                'nom' => 'Cheveux',
                'description' => 'Renommee',
                'ordre' => 1,
                'actif' => false,
            ])
            ->assertRedirect();

        $categorie = $categorie->fresh();

        $this->assertSame('Cheveux', $categorie->nom);
        $this->assertFalse($categorie->actif);
    }

    public function test_a_category_with_services_cannot_be_deleted(): void
    {
        $prestataire = $this->prestataire();
        $categorie = $this->categorie();
        $this->service($prestataire, ['category_id' => $categorie->id]);

        $this->actingAs($this->superAdmin())
            ->delete(route('super-admin.categories.destroy', $categorie))
            ->assertSessionHasErrors('categorie');

        $this->assertSame(1, Categorie::count());
    }

    public function test_a_category_without_services_can_be_deleted(): void
    {
        $categorie = $this->categorie();

        $this->actingAs($this->superAdmin())
            ->delete(route('super-admin.categories.destroy', $categorie))
            ->assertRedirect();

        $this->assertSame(0, Categorie::count());
    }

    public function test_the_categories_page_lists_the_services_of_each_category(): void
    {
        $prestataire = $this->prestataire();
        $categorie = $this->categorie(['nom' => 'Coupe femme']);
        $this->service($prestataire, ['category_id' => $categorie->id]);

        $this->actingAs($this->superAdmin())
            ->get(route('super-admin.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('SuperAdmin/Categories')
                ->has('categories', 1)
                ->where('categories.0.nom', 'Coupe femme')
                ->where('categories.0.services', 1),
            );
    }

    // ------------------------------------------------------------------
    // §6 — Categorie et statut d'une prestation
    // ------------------------------------------------------------------

    public function test_a_provider_can_set_the_category_and_the_status_of_a_service(): void
    {
        $prestataire = $this->prestataire();
        $categorie = $this->categorie();
        $service = $this->service($prestataire);

        $this->actingAs($prestataire)
            ->patch(route('prestataire.services.update', $service), [
                'nom_service' => 'Coupe classique',
                'prix' => 5000,
                'duree_minutes' => 60,
                'type_service' => 'salon',
                'category_id' => $categorie->id,
                'statut' => 'inactif',
            ])
            ->assertRedirect();

        $service = $service->fresh();

        $this->assertSame($categorie->id, $service->category_id);
        $this->assertSame('inactif', $service->statut);
        $this->assertFalse($service->estActive());
    }

    public function test_a_service_created_without_status_stays_active(): void
    {
        $prestataire = $this->prestataire();

        $this->actingAs($prestataire)
            ->post(route('prestataire.services.store'), [
                'nom_service' => 'Coupe classique',
                'prix' => 5000,
                'duree_minutes' => 60,
                'type_service' => 'salon',
            ])
            ->assertRedirect();

        $service = Service::where('prestataire_id', $prestataire->id)->firstOrFail();

        $this->assertSame('actif', $service->statut);
        $this->assertNull($service->category_id);
    }

    public function test_an_inactive_service_stays_in_the_provider_catalogue(): void
    {
        $prestataire = $this->prestataire();
        $this->service($prestataire, ['statut' => 'inactif']);

        $this->actingAs($prestataire)
            ->get(route('prestataire.services'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Services')
                ->has('services.data', 1)
                ->where('services.data.0.statut', 'inactif'),
            );
    }

    public function test_an_inactive_service_is_hidden_from_the_clients(): void
    {
        $prestataire = $this->prestataire(true);
        $this->service($prestataire, ['nom_service' => 'Coupe active']);
        $this->service($prestataire, ['nom_service' => 'Coupe retiree', 'statut' => 'inactif']);

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->get(route('client.prestataire.reserver', $prestataire))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Reservation')
                ->has('services', 1)
                ->where('services.0.nom', 'Coupe active'),
            );
    }

    public function test_an_inactive_service_cannot_be_booked(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['statut' => 'inactif']);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('service_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_an_inactive_service_is_hidden_from_the_public_search(): void
    {
        $prestataire = $this->prestataire(true);
        $this->service($prestataire, ['statut' => 'inactif']);

        $this->get(route('client.recherche'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Rechercher')
                ->has('prestataires.data', 0),
            );
    }

    // ------------------------------------------------------------------
    // §7 — Reservation avec une variante
    // ------------------------------------------------------------------

    public function test_a_booking_with_a_variant_uses_the_price_and_the_duration_of_the_variant(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000, 'duree_minutes' => 60]);
        $variante = ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe longue',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => true,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'service_variant_id' => $variante->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // Le serveur impose le prix et la duree de la variante.
        $this->assertSame(9000.0, (float) $commande->montant);
        $this->assertSame(9000.0, (float) $commande->montant_total);
        $this->assertSame(120, $commande->duree_minutes);

        // La variante retenue est figee sur la commande.
        $this->assertSame($variante->id, $commande->service_variant_id);
        $this->assertSame('Coupe longue', $commande->nom_variante);
    }

    public function test_a_booking_without_a_variant_keeps_the_price_of_the_service(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire, ['prix' => 5000, 'duree_minutes' => 60]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        $this->assertSame(5000.0, (float) $commande->montant);
        $this->assertSame(60, $commande->duree_minutes);
        $this->assertNull($commande->service_variant_id);
        $this->assertNull($commande->nom_variante);
    }

    public function test_a_booking_with_an_inactive_variant_is_refused(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $variante = ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe longue',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => false,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'service_variant_id' => $variante->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('service_variant_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_a_booking_with_a_variant_of_another_service_is_refused(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $autreService = $this->service($prestataire, ['nom_service' => 'Autre prestation']);
        $variante = ServiceVariant::factory()->create([
            'service_id' => $autreService->id,
            'nom' => 'Coupe longue',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => true,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'service_variant_id' => $variante->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('service_variant_id');

        $this->assertSame(0, Commande::where('client_id', $client->id)->count());
    }

    public function test_the_booking_page_only_offers_the_active_variants(): void
    {
        $prestataire = $this->prestataire(true);
        $service = $this->service($prestataire);
        ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe longue',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => true,
        ]);
        ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe retiree',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => false,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->get(route('client.prestataire.reserver', $prestataire))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Reservation')
                ->has('services.0.variantes', 1)
                ->where('services.0.variantes.0.nom', 'Coupe longue'),
            );
    }

    public function test_the_label_of_a_deleted_variant_stays_frozen_on_the_order(): void
    {
        $prestataire = $this->prestataire();
        $service = $this->service($prestataire);
        $variante = ServiceVariant::factory()->create([
            'service_id' => $service->id,
            'nom' => 'Coupe longue',
            'prix' => 9000,
            'duree_minutes' => 120,
            'actif' => true,
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $prestataire), [
                'service_id' => $service->id,
                'service_variant_id' => $variante->id,
                'date_rendez_vous' => now()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('client.commandes'));

        $this->actingAs($prestataire)
            ->delete(route('prestataire.variantes.destroy', $variante))
            ->assertRedirect();

        $commande = Commande::where('client_id', $client->id)->firstOrFail();

        // Le libelle fige reste lisible ; la reference devient nulle.
        $this->assertSame('Coupe longue', $commande->nom_variante);
        $this->assertNull($commande->service_variant_id);
    }

    // ------------------------------------------------------------------
    // §6 — Filtre par categorie dans la recherche publique
    // ------------------------------------------------------------------

    public function test_the_search_can_be_filtered_by_category(): void
    {
        $categorieFemme = $this->categorie(['nom' => 'Coupe femme']);
        $categorieHomme = $this->categorie(['nom' => 'Coupe homme']);

        $prestataireFemme = $this->prestataire(true);
        $this->service($prestataireFemme, ['category_id' => $categorieFemme->id]);

        $prestataireHomme = $this->prestataire(true);
        $this->service($prestataireHomme, ['category_id' => $categorieHomme->id]);

        $this->get(route('client.recherche', ['categorie' => $categorieFemme->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Rechercher')
                ->has('prestataires.data', 1)
                ->where('prestataires.data.0.id', $prestataireFemme->id)
                ->where('filters.categorie', $categorieFemme->id),
            );
    }

    public function test_the_search_offers_the_active_categories_only(): void
    {
        $active = $this->categorie(['nom' => 'Coupe femme']);
        $this->categorie(['nom' => 'Retiree', 'actif' => false]);

        $this->get(route('client.recherche'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Rechercher')
                ->has('categories', 1)
                ->where('categories.0.id', $active->id),
            );
    }
}
