<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Models\Message;
use App\Models\PrestataireProfile;
use App\Models\Service;
use App\Models\User;
use App\Support\Libelle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketplaceUserFlowsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Image PNG reellement decodable (1x1 pixel).
     *
     * Le controleur verifie le type MIME reel et la decodabilite du fichier :
     * un faux fichier vide serait refuse.
     */
    private function imageValide(string $nom): UploadedFile
    {
        $contenu = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        return UploadedFile::fake()->createWithContent($nom, $contenu);
    }

    public function test_registration_distinguishes_clients_from_professionals_and_returns_to_login(): void
    {
        $this->post(route('register'), [
            'name' => 'Aline Client',
            'email' => 'aline@example.test',
            'account_type' => 'client',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'aline@example.test', 'role' => 'client']);

        $this->post(route('register'), [
            'name' => 'Studio Aline',
            'email' => 'studio@example.test',
            'account_type' => 'prestataire',
            'type_professionnel' => 'coiffeuse',
            'accepte_domicile' => true,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('login'));

        $provider = User::where('email', 'studio@example.test')->firstOrFail();
        $this->assertGuest();
        $this->assertDatabaseHas('prestataires_profiles', [
            'user_id' => $provider->id,
            'type_professionnel' => 'coiffeuse',
            'accepte_domicile' => 1,
        ]);
    }

    public function test_login_redirects_each_role_to_its_dashboard(): void
    {
        $client = User::factory()->create(['email' => 'client-login@example.test', 'role' => 'client']);
        $this->post(route('login'), ['email' => $client->email, 'password' => 'password'])
            ->assertRedirect(route('client.dashboard'));

        Auth::logout();
        $provider = User::factory()->create(['email' => 'provider-login@example.test', 'role' => 'prestataire']);
        $this->post(route('login'), ['email' => $provider->email, 'password' => 'password'])
            ->assertRedirect(route('prestataire.dashboard'));
    }

    public function test_client_search_filters_by_service_location_and_maximum_price(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire', 'adresse' => 'Douala Bonamoussadi']);
        PrestataireProfile::factory()->create([
            'user_id' => $provider->id,
            'statut_validation' => 'valide',
            'type_professionnel' => 'barbier',
            'accepte_domicile' => true,
        ]);
        Service::factory()->create([
            'prestataire_id' => $provider->id,
            'nom_service' => 'Coupe domicile',
            'prix' => 4000,
            'type_service' => 'domicile',
        ]);
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->get(route('client.recherche', ['q' => 'Coupe', 'ville' => 'Douala', 'lieu' => 'domicile', 'prix_max' => 5000]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Rechercher')
                ->where('prestataires.data.0.id', $provider->id)
                ->where('prestataires.data.0.services.0.prix', 4000));
    }

    public function test_guest_can_browse_and_view_a_provider_profile_before_signing_in_to_book(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $provider->id,
            'statut_validation' => 'valide',
            'type_professionnel' => 'barbier',
        ]);
        Service::factory()->create(['prestataire_id' => $provider->id, 'nom_service' => 'Dégradé']);

        $this->get(route('client.recherche'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Client/Rechercher'));

        $this->get(route('client.prestataire.show', $provider))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/PrestataireProfil')
                ->where('prestataire.type_professionnel', 'barbier'));

        $this->get(route('client.prestataire.reserver', $provider))
            ->assertRedirect(route('login'));
    }

    public function test_home_booking_uses_service_price_and_requires_the_address(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $provider->id,
            'accepte_domicile' => true,
            'statut_validation' => 'valide',
        ]);
        $service = Service::factory()->create([
            'prestataire_id' => $provider->id,
            'prix' => 4500,
            'type_service' => 'domicile',
        ]);
        $client = User::factory()->create(['role' => 'client']);
        $payload = [
            'service_id' => $service->id,
            'date_rendez_vous' => now()->addDay()->toDateString(),
            'frais_deplacement' => 500,
            'montant' => 1,
        ];

        $this->actingAs($client)
            ->post(route('client.prestataire.reserver.store', $provider), $payload)
            ->assertSessionHasErrors('adresse_rendez_vous');

        $this->post(route('client.prestataire.reserver.store', $provider), $payload + ['adresse_rendez_vous' => 'Douala, Bonamoussadi'])
            ->assertRedirect(route('client.commandes'));

        $this->assertDatabaseHas('commandes', [
            'client_id' => $client->id,
            'prestataire_id' => $provider->id,
            'montant' => 4500,
            'montant_total' => 5000,
            'lieu_prestation' => 'domicile',
            'adresse_rendez_vous' => 'Douala, Bonamoussadi',
            'statut' => 'en_attente',
        ]);
    }

    public function test_provider_can_manage_only_owned_services_and_decide_pending_bookings(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create(['user_id' => $provider->id]);
        $otherProvider = User::factory()->create(['role' => 'prestataire']);
        $service = Service::factory()->create(['prestataire_id' => $otherProvider->id]);

        $this->actingAs($provider)
            ->post(route('prestataire.services.store'), [
                'nom_service' => 'Coupe classique',
                'description' => 'Coupe et finition',
                'prix' => 3000,
                'duree_minutes' => 30,
                'type_service' => 'salon',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('services', ['prestataire_id' => $provider->id, 'nom_service' => 'Coupe classique']);
        $this->patch(route('prestataire.services.update', $service), ['nom_service' => 'Altéré', 'prix' => 1])
            ->assertNotFound();

        $booking = Commande::factory()->create(['prestataire_id' => $provider->id]);
        $this->patch(route('prestataire.commandes.update', $booking), ['statut' => 'confirmee'])->assertRedirect();
        $this->assertDatabaseHas('commandes', ['id' => $booking->id, 'statut' => 'confirmee']);
    }

    public function test_only_booking_participants_can_exchange_messages(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $provider = User::factory()->create(['role' => 'prestataire']);
        $booking = Commande::factory()->create(['client_id' => $client->id, 'prestataire_id' => $provider->id]);
        $outsider = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)
            ->post(route('client.messagerie.store', $booking), ['contenu' => 'Bonjour, confirmez-vous le rendez-vous ?'])
            ->assertRedirect();
        $message = Message::firstOrFail();

        $this->actingAs($outsider)->get(route('client.messagerie.show', $booking))->assertForbidden();
        $this->actingAs($provider)->get(route('prestataire.messagerie.show', $booking))->assertOk();
        $this->assertNotNull($message->fresh()->lu_le);
    }

    public function test_provider_can_save_opening_hours_for_each_weekday(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $schedule = collect(range(1, 7))->map(fn (int $weekday) => [
            'numero' => $weekday,
            'ouvert' => $weekday <= 5,
            'heure_debut' => $weekday <= 5 ? '09:00' : null,
            'heure_fin' => $weekday <= 5 ? '18:00' : null,
        ])->all();

        $this->actingAs($provider)
            ->patch(route('prestataire.planning.update'), ['horaires' => $schedule])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('disponibilites', [
            'prestataire_id' => $provider->id,
            'jour_semaine' => 1,
            'ouvert' => 1,
            'heure_debut' => '09:00',
            'heure_fin' => '18:00',
        ]);
        $this->assertDatabaseHas('disponibilites', [
            'prestataire_id' => $provider->id,
            'jour_semaine' => 7,
            'ouvert' => 0,
            'heure_debut' => null,
        ]);
    }

    public function test_provider_planning_page_loads_persisted_weekday_hours(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $provider->disponibilites()->create([
            'jour_semaine' => 1,
            'ouvert' => true,
            'heure_debut' => '08:30',
            'heure_fin' => '17:00',
        ]);

        $this->actingAs($provider)
            ->get(route('prestataire.planning'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Planning')
                ->where('days.0.jour', 'Lundi')
                ->where('days.0.ouvert', true)
                ->where('days.0.heure_debut', '08:30')
                ->where('days.0.heure_fin', '17:00')
                ->where('days.6.jour', 'Dimanche')
                ->where('days.6.ouvert', false));
    }

    public function test_provider_planning_page_lists_the_upcoming_appointments_of_the_week(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $client = User::factory()->create(['role' => 'client', 'name' => 'Awa Njoya']);
        $autre = User::factory()->create(['role' => 'client', 'name' => 'Ibrahima Sow']);

        // Un rendez-vous confirme demain, un autre en attente apres-demain,
        // et une prestation terminee qui ne doit plus occuper la journee.
        Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $provider->id,
            'nom_service' => 'Coupe homme',
            'date_rendez_vous' => now()->addDay()->setTime(10, 30),
            'statut' => Commande::STATUT_CONFIRMEE,
        ]);
        Commande::factory()->create([
            'client_id' => $autre->id,
            'prestataire_id' => $provider->id,
            'nom_service' => 'Taille de barbe',
            'date_rendez_vous' => now()->addDays(2)->setTime(15, 0),
            'statut' => Commande::STATUT_EN_ATTENTE,
        ]);
        Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $provider->id,
            'nom_service' => 'Brushing',
            'date_rendez_vous' => now()->addDay()->setTime(18, 0),
            'statut' => Commande::STATUT_TERMINEE,
        ]);

        $this->actingAs($provider)
            ->get(route('prestataire.planning'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Prestataire/Planning')
                ->has('agenda', 7)
                ->where('agenda.0.aujourdhui', true)
                // La prestation terminee ne figure pas a l'agenda : la journee
                // ne porte qu'un seul rendez-vous.
                ->has('agenda.1.rendez_vous', 1)
                ->where('agenda.1.jour', Libelle::jour(now()->addDay()->dayOfWeekIso))
                ->where('agenda.1.rendez_vous.0.client', 'Awa Njoya')
                ->where('agenda.1.rendez_vous.0.heure', '10:30')
                ->where('agenda.1.rendez_vous.0.service', 'Coupe homme')
                ->where('agenda.1.rendez_vous.0.statut', 'confirmee')
                ->has('agenda.2.rendez_vous', 1)
                ->where('agenda.2.rendez_vous.0.client', 'Ibrahima Sow')
                ->where('agenda.2.rendez_vous.0.statut', 'en_attente'));
    }

    public function test_provider_planning_agenda_ignores_the_bookings_of_another_provider(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        $autreProvider = User::factory()->create(['role' => 'prestataire']);

        Commande::factory()->create([
            'prestataire_id' => $autreProvider->id,
            'date_rendez_vous' => now()->addDay()->setTime(9, 0),
            'statut' => Commande::STATUT_CONFIRMEE,
        ]);

        $this->actingAs($provider)
            ->get(route('prestataire.planning'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('agenda', 7)
                ->where('agenda.1.rendez_vous', []));
    }

    public function test_provider_inbox_lists_only_its_booking_conversations_and_unread_count(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $provider = User::factory()->create(['role' => 'prestataire']);
        $booking = Commande::factory()->create([
            'client_id' => $client->id,
            'prestataire_id' => $provider->id,
            'nom_service' => 'Coupe',
        ]);
        Message::create([
            'commande_id' => $booking->id,
            'user_id' => $client->id,
            'contenu' => 'Bonjour, êtes-vous disponible demain ?',
        ]);

        $this->actingAs($provider)
            ->get(route('prestataire.messagerie'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Messagerie/Index')
                ->where('conversations.data.0.commande_id', $booking->id)
                ->where('conversations.data.0.interlocuteur', $client->name)
                ->where('conversations.data.0.non_lus', 1));
    }

    public function test_super_admin_can_review_provider_profiles(): void
    {
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create(['user_id' => $provider->id, 'statut_validation' => 'en_attente']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.professionnels.validation', $provider), ['statut_validation' => 'valide'])
            ->assertRedirect();

        $this->assertDatabaseHas('prestataires_profiles', ['user_id' => $provider->id, 'statut_validation' => 'valide']);
    }

    public function test_super_admin_can_suspend_accounts_and_suspended_users_cannot_log_in(): void
    {
        $client = User::factory()->create(['email' => 'suspend@example.test', 'role' => 'client']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.utilisateurs.statut', $client), ['actif' => false])
            ->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $client->id, 'actif' => 0]);
        Auth::logout();

        $this->post(route('login'), ['email' => $client->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_provider_can_update_salon_identity_location_and_gallery(): void
    {
        Storage::fake('public');
        $provider = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create(['user_id' => $provider->id]);

        $this->actingAs($provider)
            ->patch(route('prestataire.profil.update'), [
                'nom_salon' => 'Studio Aline',
                'type_professionnel' => 'coiffeuse',
                'bio' => 'Coiffure et soins capillaires.',
                'telephone_salon' => '+237 690 000 000',
                'ville' => 'Douala',
                'quartier' => 'Bonamoussadi',
                'adresse_salon' => 'Rue des Palmiers, face au marché',
                'accepte_domicile' => true,
                'photo_vitrine' => $this->imageValide('facade.png'),
                'photos' => [
                    $this->imageValide('interieur.png'),
                    $this->imageValide('fauteuils.png'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $profile = $provider->fresh()->prestataireProfile;
        $this->assertSame('Studio Aline', $profile->nom_salon);
        $this->assertSame('Douala', $profile->ville);
        $this->assertSame('Bonamoussadi', $profile->quartier);
        $this->assertCount(2, $profile->photos);
        $this->assertTrue(Storage::disk('public')->exists($profile->photo_vitrine));
        foreach ($profile->photos as $photo) {
            $this->assertTrue(Storage::disk('public')->exists($photo));
        }
    }
}
