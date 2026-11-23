<?php

namespace App\Support;

/**
 * Dictionnaire des libelles de l'interface, par langue.
 *
 * Deux sources sont fusionnees :
 *  - `lang/{locale}/ui.php` : les libelles partages par toute l'application
 *    (navigation, actions, statuts, pagination, theme, langue) ;
 *  - `lang/{locale}/pages/*.php` : les libelles propres a un domaine
 *    (client, prestataire, authentification...). Chaque fichier devient un
 *    sous-dossier `pages.<nom>`.
 *
 * Un fichier par domaine permet de faire evoluer une page sans toucher aux
 * autres : aucun conflit entre les fichiers.
 */
final class Translations
{
    /**
     * Dossier des libelles propres aux pages.
     */
    public const PAGES_DIRECTORY = 'pages';

    /**
     * Dictionnaire complet de la langue donnee.
     *
     * @param  string|null  $locale  langue demandee (par defaut : la locale active)
     * @return array<string, mixed>
     */
    public static function for(?string $locale = null): array
    {
        $locale = $locale ?: app()->getLocale();

        $dictionary = self::loadUi($locale);

        foreach (self::pageFiles($locale) as $name => $path) {
            $values = require $path;

            if (is_array($values)) {
                $dictionary[self::PAGES_DIRECTORY][$name] = $values;
            }
        }

        return $dictionary;
    }

    /**
     * Libelles partages (racine du dictionnaire).
     *
     * @return array<string, mixed>
     */
    private static function loadUi(string $locale): array
    {
        $path = lang_path($locale.'/ui.php');

        if (! is_file($path)) {
            return [];
        }

        $values = require $path;

        return is_array($values) ? $values : [];
    }

    /**
     * Fichiers de libelles par domaine, pour la langue donnee.
     *
     * @return array<string, string> nom de domaine => chemin du fichier
     */
    private static function pageFiles(string $locale): array
    {
        $directory = lang_path($locale.'/'.self::PAGES_DIRECTORY);

        if (! is_dir($directory)) {
            return [];
        }

        $files = glob($directory.'/*.php') ?: [];

        $pages = [];

        foreach ($files as $file) {
            $name = basename($file, '.php');

            $pages[$name] = $file;
        }

        ksort($pages);

        return $pages;
    }
}
