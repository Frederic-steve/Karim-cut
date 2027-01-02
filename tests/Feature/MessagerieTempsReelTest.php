<?php

namespace Tests\Feature;

use App\Events\DiffusionMessagerie;
use App\Models\Appel;
use App\Models\Commande;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Messagerie moderne : envoi, coches, modification, medias, appels, API.
 */
class MessagerieTempsReelTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $prestataire;

    private Commande $commande;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->client = User::factory()->create(['role' => 'client']);
        $this->prestataire = User::factory()->create(['role' => 'prestataire']);
        $this->commande = Commande::factory()->create([
            'client_id' => $this->client->id,
            'prestataire_id' => $this->prestataire->id,
        ]);
    }

    private function envoyer(User $user, array $donnees): TestResponse
    {
        return $this->actingAs($user)->postJson(route('messagerie.envoyer', $this->commande), $donnees);
    }

    public function test_un_message_texte_est_enregistre_diffuse_et_non_lu(): void
    {
        Event::fake([DiffusionMessagerie::class]);

        $reponse = $this->envoyer($this->client, ['contenu' => 'Bonjour', 'client_uuid' => (string) Str::uuid()])
            ->assertCreated()
            ->assertJsonPath('message.contenu', 'Bonjour')
            ->assertJsonPath('message.lu_le', null)
            ->assertJsonPath('message.de_moi', true);

        $this->assertNotNull($reponse->json('message.id'));
        Event::assertDispatched(DiffusionMessagerie::class, fn ($e) => $e->canal === "conversation.{$this->commande->id}" && $e->nom === 'message.envoye');
        Event::assertDispatched(DiffusionMessagerie::class, fn ($e) => $e->canal === "utilisateur.{$this->prestataire->id}" && $e->nom === 'conversation.activite');
    }

    public function test_un_double_envoi_ne_cree_qu_un_message(): void
    {
        $uuid = (string) Str::uuid();

        $this->envoyer($this->client, ['contenu' => 'Un', 'client_uuid' => $uuid])->assertCreated();
        $this->envoyer($this->client, ['contenu' => 'Un', 'client_uuid' => $uuid])->assertOk();

        $this->assertSame(1, Message::count());
    }

    public function test_un_message_vide_est_refuse(): void
    {
        $this->envoyer($this->client, ['contenu' => '   '])->assertUnprocessable();
        $this->assertSame(0, Message::count());
    }

    public function test_la_lecture_n_a_lieu_qu_a_la_consultation_de_la_conversation(): void
    {
        $this->envoyer($this->client, ['contenu' => 'Bonjour'])->assertCreated();
        $message = Message::sole();

        // Etre connecte ou lister ses conversations ne vaut pas lecture.
        $this->actingAs($this->prestataire)->getJson(route('messagerie.conversations'))
            ->assertOk()
            ->assertJsonPath('conversations.0.non_lus', 1);
        $this->assertNull($message->fresh()->lu_le);

        Event::fake([DiffusionMessagerie::class]);
        $this->actingAs($this->prestataire)->postJson(route('messagerie.lire', $this->commande))
            ->assertOk()
            ->assertJsonPath('ids.0', $message->id);

        $this->assertNotNull($message->fresh()->lu_le);
        Event::assertDispatched(DiffusionMessagerie::class, fn ($e) => $e->nom === 'messages.lus');

        // L'auteur voit ses deux coches.
        $this->actingAs($this->client)->getJson(route('messagerie.messages', $this->commande))
            ->assertJsonPath('messages.0.de_moi', true)
            ->assertJsonPath('messages.0.lu_le', $message->fresh()->lu_le->toIso8601String());
    }

    public function test_l_auteur_modifie_son_message_dans_le_delai(): void
    {
        $this->envoyer($this->client, ['contenu' => 'Bonjuor'])->assertCreated();
        $message = Message::sole();

        $this->actingAs($this->client)->patchJson(route('messagerie.modifier', $message), ['contenu' => 'Bonjour'])
            ->assertOk()
            ->assertJsonPath('message.contenu', 'Bonjour');

        $this->assertNotNull($message->fresh()->modifie_le);
    }

    public function test_personne_d_autre_ne_modifie_le_message(): void
    {
        $this->envoyer($this->client, ['contenu' => 'Bonjour'])->assertCreated();
        $message = Message::sole();

        $this->actingAs($this->prestataire)->patchJson(route('messagerie.modifier', $message), ['contenu' => 'Pirate'])->assertForbidden();
        $this->assertSame('Bonjour', $message->fresh()->contenu);
    }

    public function test_la_modification_est_refusee_apres_le_delai(): void
    {
        $this->envoyer($this->client, ['contenu' => 'Bonjour'])->assertCreated();
        $message = Message::sole();
        $this->travel(config('messagerie.modification_minutes') + 1)->minutes();

        $this->actingAs($this->client)->patchJson(route('messagerie.modifier', $message), ['contenu' => 'Trop tard'])->assertUnprocessable();
        $this->assertSame('Bonjour', $message->fresh()->contenu);
    }

    public function test_une_photo_est_stockee_en_prive_et_servie_aux_seuls_participants(): void
    {
        $this->envoyer($this->client, ['images' => [UploadedFile::fake()->createWithContent('coupe.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAYAAAD0In+KAAAAEUlEQVR42mP8z8DwnwEJMBIEAI8gBf8B3SdkAAAAAElFTkSuQmCC'))]])
            ->assertCreated()
            ->assertJsonPath('message.type', 'image')
            ->assertJsonPath('message.pieces.0.largeur', 2);

        $piece = Message::sole()->piecesJointes()->sole();
        Storage::disk('local')->assertExists($piece->chemin);
        $this->assertStringStartsWith("messagerie/{$this->commande->id}/", $piece->chemin);

        $this->actingAs($this->prestataire)->get(route('messagerie.piece', $piece))->assertOk();

        $intrus = User::factory()->create(['role' => 'client']);
        $this->actingAs($intrus)->get(route('messagerie.piece', $piece))->assertForbidden();
    }

    public function test_un_fichier_deguise_en_image_est_refuse(): void
    {
        $faux = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "pirate"; ?>');

        $this->envoyer($this->client, ['images' => [$faux]])->assertUnprocessable();
        $this->assertSame(0, Message::count());
    }

    public function test_une_video_et_un_vocal_sont_acceptes(): void
    {
        $this->envoyer($this->client, ['video' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'), 'duree' => 12])
            ->assertCreated()
            ->assertJsonPath('message.type', 'video')
            ->assertJsonPath('message.pieces.0.duree', 12);

        $this->envoyer($this->client, ['audio' => UploadedFile::fake()->create('vocal.webm', 80, 'audio/webm'), 'duree' => 7])
            ->assertCreated()
            ->assertJsonPath('message.type', 'audio')
            ->assertJsonPath('message.contenu', null);
    }

    public function test_un_vocal_trop_long_est_refuse(): void
    {
        $this->envoyer($this->client, ['audio' => UploadedFile::fake()->create('vocal.webm', 80, 'audio/webm'), 'duree' => 9999])
            ->assertUnprocessable();
    }

    public function test_un_intrus_ne_voit_ni_la_conversation_ni_les_messages(): void
    {
        $intrus = User::factory()->create(['role' => 'client']);
        $this->envoyer($this->client, ['contenu' => 'Secret'])->assertCreated();

        $this->actingAs($intrus)->getJson(route('messagerie.messages', $this->commande))->assertForbidden();
        $this->actingAs($intrus)->postJson(route('messagerie.envoyer', $this->commande), ['contenu' => 'x'])->assertForbidden();
        $this->actingAs($intrus)->getJson(route('messagerie.conversations'))->assertJsonCount(0, 'conversations');
    }

    public function test_une_conversation_epinglee_passe_en_tete(): void
    {
        $autre = Commande::factory()->create(['client_id' => $this->client->id, 'prestataire_id' => $this->prestataire->id]);
        $this->envoyer($this->client, ['contenu' => 'Ancienne'])->assertCreated();
        $this->actingAs($this->client)->postJson(route('messagerie.envoyer', $autre), ['contenu' => 'Recente'])->assertCreated();

        $this->actingAs($this->client)->postJson(route('messagerie.epingler', $this->commande), ['epinglee' => true])->assertOk();

        $this->actingAs($this->client)->getJson(route('messagerie.conversations'))
            ->assertJsonPath('conversations.0.commande_id', $this->commande->id)
            ->assertJsonPath('conversations.0.epinglee', true);
    }

    public function test_android_se_connecte_par_jeton_et_partage_les_memes_messages(): void
    {
        $this->envoyer($this->client, ['contenu' => 'Depuis le site'])->assertCreated();

        $jeton = $this->postJson(route('api.v1.connexion'), [
            'email' => $this->prestataire->email,
            'password' => 'password',
            'appareil' => 'Pixel de test',
        ])->assertOk()->json('jeton');

        $this->app['auth']->forgetGuards();

        $this->withToken($jeton)->getJson(route('api.v1.messagerie.messages', $this->commande))
            ->assertOk()
            ->assertJsonPath('messages.0.contenu', 'Depuis le site');

        $this->withToken($jeton)->postJson(route('api.v1.messagerie.envoyer', $this->commande), ['contenu' => 'Depuis Android'])
            ->assertCreated();

        $this->assertSame(['Depuis le site', 'Depuis Android'], Message::orderBy('id')->pluck('contenu')->all());
    }

    public function test_l_api_refuse_un_mauvais_mot_de_passe_et_l_absence_de_jeton(): void
    {
        $this->postJson(route('api.v1.connexion'), ['email' => $this->client->email, 'password' => 'faux', 'appareil' => 'x'])
            ->assertUnprocessable();

        $this->getJson(route('api.v1.messagerie.conversations'))->assertUnauthorized();
    }

    public function test_un_appel_sonne_puis_est_accepte_et_raccroche(): void
    {
        Event::fake([DiffusionMessagerie::class]);

        $appelId = $this->actingAs($this->client)->postJson(route('messagerie.appels.demarrer', $this->commande))
            ->assertCreated()
            ->assertJsonPath('appel.statut', 'sonne')
            ->json('appel.id');

        Event::assertDispatched(DiffusionMessagerie::class, fn ($e) => $e->canal === "utilisateur.{$this->prestataire->id}" && $e->nom === 'appel.entrant');

        $this->actingAs($this->prestataire)->postJson(route('messagerie.appels.accepter', $appelId))->assertOk()->assertJsonPath('appel.statut', 'en_cours');

        $this->actingAs($this->client)->postJson(route('messagerie.appels.signal', $appelId), [
            'type' => 'offre',
            'donnees' => ['type' => 'offer', 'sdp' => 'v=0'],
        ])->assertOk()->assertJsonPath('relaye', true);

        Event::assertDispatched(DiffusionMessagerie::class, fn ($e) => $e->nom === 'appel.signal' && $e->donnees['donnees']['sdp'] === 'v=0');

        $this->actingAs($this->prestataire)->postJson(route('messagerie.appels.raccrocher', $appelId))->assertOk()->assertJsonPath('appel.statut', 'termine');
    }

    public function test_un_appel_sans_reponse_devient_manque_et_previent_l_appele(): void
    {
        $this->actingAs($this->client)->postJson(route('messagerie.appels.demarrer', $this->commande))->assertCreated();
        $this->travel(2)->minutes();

        $this->artisan('karimcut:nettoyer-appels')->assertSuccessful();

        $this->assertSame('manque', Appel::sole()->statut);
        $this->assertSame(1, $this->prestataire->notifications()->count());
    }

    public function test_un_second_appel_simultane_est_refuse(): void
    {
        $this->actingAs($this->client)->postJson(route('messagerie.appels.demarrer', $this->commande))->assertCreated();
        $this->actingAs($this->prestataire)->postJson(route('messagerie.appels.demarrer', $this->commande))->assertStatus(409);
    }

    public function test_un_intrus_ne_peut_ni_appeler_ni_signaler(): void
    {
        $intrus = User::factory()->create(['role' => 'client']);
        $appelId = $this->actingAs($this->client)->postJson(route('messagerie.appels.demarrer', $this->commande))->json('appel.id');

        $this->actingAs($intrus)->postJson(route('messagerie.appels.demarrer', $this->commande))->assertForbidden();
        $this->actingAs($intrus)->postJson(route('messagerie.appels.signal', $appelId), ['type' => 'offre', 'donnees' => ['sdp' => 'x']])->assertForbidden();
        $this->actingAs($intrus)->postJson(route('messagerie.appels.accepter', $appelId))->assertForbidden();
    }

    public function test_reverb_refuse_les_canaux_d_une_conversation_etrangere(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'cle-test',
            'broadcasting.connections.reverb.secret' => 'secret-test',
            'broadcasting.connections.reverb.app_id' => '1',
        ]);
        // Les canaux ont ete enregistres au demarrage sur le pilote « null » des
        // tests : on les enregistre a nouveau sur le pilote Reverb.
        app(BroadcastManager::class)->purge();
        require base_path('routes/channels.php');
        $intrus = User::factory()->create(['role' => 'client']);
        $canal = ['socket_id' => '1234.5678', 'channel_name' => "private-conversation.{$this->commande->id}"];

        $this->actingAs($this->client)->post('/broadcasting/auth', $canal)->assertOk()->assertJsonStructure(['auth']);
        $this->actingAs($intrus)->post('/broadcasting/auth', $canal)->assertForbidden();
        $this->actingAs($intrus)->post('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => "private-utilisateur.{$this->client->id}"])->assertForbidden();

        // Meme regle pour Android (jeton Sanctum).
        $jeton = $intrus->createToken('test')->plainTextToken;
        $intrus->forceFill(['email_verified_at' => now()])->save();
        $this->app['auth']->forgetGuards();
        $this->withToken($jeton)->postJson(route('api.v1.broadcasting.auth'), $canal)->assertForbidden();
    }
}
