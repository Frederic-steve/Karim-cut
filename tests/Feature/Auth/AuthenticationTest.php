<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Inertia;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        // La connexion redirige vers le tableau de bord correspondant au rôle (client par défaut).
        $response->assertRedirect(route('client.dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    /**
     * Après une déconnexion, le bouton « Précédent » du navigateur doit
     * demander de se reconnecter.
     *
     * La déconnexion renvoie une réponse Inertia « location visit »
     * (409 + `X-Inertia-Location`) : le navigateur recharge la page en
     * entier, ce qui détruit l'état d'historique de l'application. Sans
     * cela, la page quittée resterait dans `window.history.state` (avec
     * `auth.user`) et serait réaffichée sans repasser par le serveur.
     */
    public function test_logout_forces_a_full_page_reload_for_inertia_requests(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout', [], [
            'X-Inertia' => 'true',
        ]);

        $response->assertStatus(409);
        $response->assertHeader('X-Inertia-Location', '/');
        $this->assertGuest();
    }

    /**
     * La session invalidée par la déconnexion ne donne plus accès aux pages
     * protégées : le serveur renvoie vers le formulaire de connexion.
     */
    public function test_a_protected_page_asks_to_log_in_again_after_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout');

        $this->get(route('client.dashboard'))->assertRedirect(route('login'));
    }

    /**
     * Un compte suspendu est déconnecté comme après une déconnexion
     * classique : la page quittée ne doit pas pouvoir être restaurée depuis
     * l'historique du navigateur.
     */
    public function test_a_suspended_account_is_disconnected_with_a_full_page_reload(): void
    {
        $user = User::factory()->create(['role' => 'client', 'actif' => false]);

        // Inertia compare la version des assets reçues à celle du serveur : si
        // elles diffèrent, il remplace la réponse par un simple rechargement
        // de l'URL courante. On rejoue donc fidèlement l'en-tête du client.
        $this->get('/');
        $version = Inertia::getVersion();

        $headers = ['X-Inertia' => 'true'];
        if ($version !== '') {
            $headers['X-Inertia-Version'] = $version;
        }

        $response = $this->actingAs($user)->get(route('client.dashboard'), $headers);

        $response->assertStatus(409);
        $response->assertHeader('X-Inertia-Location', route('login'));
        $this->assertGuest();

        // Le motif de la suspension est affiché sur la page de connexion.
        $this->get('/login')->assertSee('Ce compte est suspendu');
    }
}
