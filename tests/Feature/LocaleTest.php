<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Notifications\CashPaymentRecordedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Langue de l'interface (FR / EN).
 *
 * Couvre le middleware `SetLocale`, la route de changement de langue et
 * les props Inertia `locale` / `locales` / `translations`.
 */
class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_default_locale_is_french_and_is_shared_with_inertia(): void
    {
        $response = $this->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('locale', 'fr')
            ->where('locales', ['fr' => 'Français', 'en' => 'English'])
            ->has('translations')
            ->where('translations.nav.dashboard', 'Tableau de bord')
            ->where('translations.theme.dark', 'Sombre')
        );
    }

    public function test_an_visitor_can_switch_to_english_without_being_authenticated(): void
    {
        $response = $this->post('/langue', [
            'locale' => 'en',
            'redirect_to' => '/',
        ]);

        $response->assertRedirect('/');
        $response->assertCookie(SetLocale::COOKIE, 'en');

        $this->withCookie(SetLocale::COOKIE, 'en')
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale', 'en')
                ->where('translations.nav.dashboard', 'Dashboard')
                ->where('translations.theme.dark', 'Dark')
            );
    }

    public function test_the_language_choice_survives_the_next_requests(): void
    {
        // La langue est memorisee dans un cookie : elle reste appliquee aux
        // pages suivantes, sans dependre de la session.
        $this->withCookie(SetLocale::COOKIE, 'en');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );

        $this->get('/professionnels')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'en')
        );
    }

    public function test_an_unsupported_locale_is_rejected(): void
    {
        $this->post('/langue', ['locale' => 'de'])
            ->assertSessionHasErrors('locale');

        $this->assertNull(session('locale'));
    }

    public function test_the_redirect_target_must_stay_on_the_site(): void
    {
        $response = $this->post('/langue', [
            'locale' => 'en',
            'redirect_to' => 'https://example.com/pirate',
        ]);

        $response->assertRedirect(url('/'));
    }

    public function test_an_authenticated_user_also_gets_the_shared_locale(): void
    {
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($user)->get('/client/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'fr')
            ->has('translations')
        );
    }

    public function test_the_translation_dictionary_has_the_same_keys_in_both_languages(): void
    {
        $french = $this->flatten(require lang_path('fr/ui.php'));
        $english = $this->flatten(require lang_path('en/ui.php'));

        sort($french);
        sort($english);

        $this->assertSame($french, $english);
    }

    public function test_the_page_dictionaries_have_the_same_keys_in_both_languages(): void
    {
        $frenchFiles = glob(lang_path('fr/pages/*.php')) ?: [];
        $englishFiles = glob(lang_path('en/pages/*.php')) ?: [];

        $this->assertNotEmpty($frenchFiles, 'Aucun dictionnaire de page en francais.');
        $this->assertCount(
            count($frenchFiles),
            $englishFiles,
            'Chaque dictionnaire de page francais doit avoir son equivalent anglais.'
        );

        foreach ($frenchFiles as $frenchFile) {
            $name = basename($frenchFile, '.php');
            $englishFile = lang_path('en/pages/'.$name.'.php');

            $this->assertFileExists($englishFile, "Dictionnaire anglais manquant : {$name}.");

            $french = $this->flatten(require $frenchFile);
            $english = $this->flatten(require $englishFile);

            sort($french);
            sort($english);

            $this->assertSame($french, $english, "Cles differentes dans le dictionnaire « {$name} ».");
        }
    }

    public function test_the_page_dictionaries_are_shared_with_inertia(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('translations.pages')
        );
    }

    public function test_no_dictionary_contains_a_duplicate_key(): void
    {
        // PHP ecrase silencieusement une cle dubliquee par la derniere
        // valeur : un dictionnaire peut donc paraitre correct alors
        // qu'un libelle a disparu. La detection se fait sur le source.
        $fichiers = array_merge(
            glob(lang_path('*/ui.php')) ?: [],
            glob(lang_path('*/pages/*.php')) ?: []
        );

        $this->assertNotEmpty($fichiers, 'Aucun dictionnaire de traduction trouve.');

        foreach ($fichiers as $fichier) {
            $doublons = $this->clesDupliquees($fichier);

            $this->assertSame(
                [],
                $doublons,
                'Cle(s) dupliquee(s) dans '.$fichier.' : '.implode(', ', $doublons)
            );
        }
    }

    /**
     * Cles d'array declarees deux fois dans un meme tableau.
     *
     * Le source est lu avec le tokeniseur de PHP : chaque niveau de
     * tableau conserve les cles vues, et une cle revoquee est signalee.
     *
     * @return list<string>
     */
    private function clesDupliquees(string $fichier): array
    {
        $jetons = token_get_all((string) file_get_contents($fichier));

        // Pile des tableaux ouverts : chaque entree porte les cles vues
        // a son niveau, ce qui evite de confondre deux tableauxdistincts
        // de meme profondeur.
        $pile = [];
        $precedent = null;
        $doublons = [];

        foreach ($jetons as $jeton) {
            if (is_array($jeton)) {
                if ($jeton[0] === T_WHITESPACE) {
                    continue;
                }

                if ($jeton[0] === T_DOUBLE_ARROW) {
                    $nom = is_array($precedent) && $precedent[0] === T_CONSTANT_ENCAPSED_STRING
                        ? trim($precedent[1], "'\"")
                        : null;

                    if ($nom !== null && $pile !== []) {
                        $niveau = count($pile) - 1;

                        if (array_key_exists($nom, $pile[$niveau])) {
                            $doublons[] = $nom.' (ligne '.$jeton[2].')';
                        } else {
                            $pile[$niveau][$nom] = true;
                        }
                    }

                    $precedent = null;

                    continue;
                }

                // Seule une chaine constante peut etre une cle d'array.
                $precedent = $jeton[0] === T_CONSTANT_ENCAPSED_STRING ? $jeton : null;

                continue;
            }

            if ($jeton === '[') {
                $pile[] = [];
                $precedent = null;

                continue;
            }

            if ($jeton === ']') {
                array_pop($pile);
                $precedent = null;

                continue;
            }

            $precedent = null;
        }

        return $doublons;
    }

    /**
     * Aplatit un tableau de traduction en liste de cles pointées.
     *
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    private function flatten(array $values, string $prefix = ''): array
    {
        $keys = [];

        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                $keys = array_merge($keys, $this->flatten($value, $path));
            } else {
                $keys[] = $path;
            }
        }

        return $keys;
    }

    public function test_the_client_dashboard_translates_its_notifications(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $client->notify(new CashPaymentRecordedNotification('Salon Test', 'Coupe', '7 200 FCFA', '/client/paiements'));

        $this->actingAs($client)
            ->withCookie(SetLocale::COOKIE, 'en')
            ->get(route('client.dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.0.title', 'Payment at the salon recorded')
                ->where('notifications.0.message', 'Your payment of 7 200 FCFA for “Coupe” was recorded by Salon Test.')
            );
    }

    public function test_an_unknown_address_is_a_404_in_the_visitor_language(): void
    {
        $this->get('/adresse-inconnue')->assertNotFound()->assertSee('Page introuvable');

        $this->withCookie(SetLocale::COOKIE, 'en')
            ->get('/adresse-inconnue')
            ->assertNotFound()
            ->assertSee('lang="en"', false);
    }
}
