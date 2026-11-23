import { locale } from '@/utils/i18n';

/**
 * Formatage des montants en francs CFA (XAF).
 *
 * La devise reste le franc CFA quelle que soit la langue : seule la maniere
 * d'ecrire le separateur de milliers change (espace en francais, virgule en
 * anglais).
 *
 * En francais, le rendu doit rester strictement identique a celui du
 * formatter PHP (`App\Support\CurrencyFormatter`) : separateur de milliers =
 * espace normale, aucune decimale, suffixe « FCFA ».
 * `Intl.NumberFormat('fr-CM')` utilise l'espace fine insecable (U+202F) ;
 * on la remplace par une espace ordinaire afin que l'affichage client et
 * serveur soit le meme.
 */
export function formatCurrency(amount) {
    const value = Number(amount ?? 0);
    const safe = Number.isFinite(value) ? value : 0;

    if (locale.value === 'en') {
        const formatted = new Intl.NumberFormat('en-GB', {
            maximumFractionDigits: 0,
        }).format(safe);

        return `${formatted} FCFA`;
    }

    const formatted = new Intl.NumberFormat('fr-CM', {
        maximumFractionDigits: 0,
    }).format(safe);

    return `${formatted.replace(/\s/g, ' ')} FCFA`;
}
