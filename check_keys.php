<?php

/**
 * Verification hors test : toutes les cles `t('...')` utilisees dans les
 * pages Vue existent-elles dans le dictionnaire FR et dans le dictionnaire EN ?
 *
 * Le script est volontairement autonome (aucune dependance a Laravel) :
 * il lit les fichiers de langue et les sources Vue, et sort en erreur si
 * une cle manque.
 *
 * Usage : php check_keys.php
 */

function kc_flat(array $valeurs, string $prefixe = ''): array
{
    $plat = [];

    foreach ($valeurs as $cle => $valeur) {
        $chemin = $prefixe === '' ? (string) $cle : $prefixe.'.'.$cle;

        if (is_array($valeur)) {
            $plat = array_merge($plat, kc_flat($valeur, $chemin));
        } else {
            $plat[$chemin] = $valeur;
        }
    }

    return $plat;
}

/**
 * Dictionnaire complet d'une langue : `ui.php` + `pages/*.php`.
 */
function kc_dictionnaire(string $locale): array
{
    $plat = [];

    $ui = 'lang/'.$locale.'/ui.php';

    if (is_file($ui)) {
        $plat = kc_flat((array) require $ui);
    }

    foreach (glob('lang/'.$locale.'/pages/*.php') ?: [] as $fichier) {
        $nom = basename($fichier, '.php');

        foreach (kc_flat((array) require $fichier) as $cle => $valeur) {
            $plat['pages.'.$nom.'.'.$cle] = $valeur;
        }
    }

    return $plat;
}

/**
 * Cles de traduction utilisees dans une source Vue.
 */
function kc_cles(string $source): array
{
    preg_match_all('/\b(?:t|tc)\(\s*[\'"]([^\'"]+)[\'"]/', $source, $correspondances);

    return array_values(array_unique($correspondances[1] ?? []));
}

$locales = ['fr', 'en'];
$dictionnaires = [];

foreach ($locales as $locale) {
    $dictionnaires[$locale] = kc_dictionnaire($locale);
}

$pages = array_merge(
    glob('resources/js/Pages/*.vue') ?: [],
    glob('resources/js/Pages/*/*.vue') ?: [],
    glob('resources/js/Layouts/*.vue') ?: [],
    glob('resources/js/Components/*.vue') ?: [],
);

$manquants = [];

foreach ($pages as $page) {
    $cles = kc_cles((string) file_get_contents($page));

    foreach ($locales as $locale) {
        foreach ($cles as $cle) {
            if (! array_key_exists($cle, $dictionnaires[$locale])) {
                $manquants[$locale][basename($page)][] = $cle;
            }
        }
    }
}

$total = 0;

foreach ($locales as $locale) {
    $liste = $manquants[$locale] ?? [];
    $total += count($liste);

    if ($liste === []) {
        echo strtoupper($locale)." : toutes les cles existent (".count($dictionnaires[$locale])." cles)\n";

        continue;
    }

    echo strtoupper($locale)." : cles manquantes\n";

    foreach ($liste as $fichier => $cles) {
        echo '  '.$fichier.': '.implode(', ', $cles)."\n";
    }
}

exit($total === 0 ? 0 : 1);
