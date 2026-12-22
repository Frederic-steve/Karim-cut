/**
 * Formatage des montants en francs CFA (XAF).
 *
 * Le rendu est le meme dans les deux langues (« 7 200 FCFA ») : le serveur et
 * le navigateur ne doivent pas ecrire un montant de deux facons sur un ecran.
 * Il reste strictement identique a celui du
 * formatter PHP (`App\Support\CurrencyFormatter`) : separateur de milliers =
 * espace normale, aucune decimale, suffixe « FCFA ».
 * `Intl.NumberFormat('fr-CM')` utilise l'espace fine insecable (U+202F) ;
 * on la remplace par une espace ordinaire afin que l'affichage client et
 * serveur soit le meme.
 */
export function formatCurrency(amount) {
    const value = Number(amount ?? 0);
    const safe = Number.isFinite(value) ? value : 0;

    const formatted = new Intl.NumberFormat('fr-CM', {
        maximumFractionDigits: 0,
    }).format(safe);

    return `${formatted.replace(/\s/g, ' ')} FCFA`;
}
