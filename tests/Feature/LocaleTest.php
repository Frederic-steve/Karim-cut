<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\User;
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
}
