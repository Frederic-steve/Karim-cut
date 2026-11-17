/**
 * Formatage des montants en francs CFA (XAF).
 *
 * Le rendu doit être strictement identique à celui du formatter PHP
 * (`App\Support\CurrencyFormatter`) : séparateur de milliers = espace normale,
 * aucune décimale, suffixe « FCFA ».
 *
 * `Intl.NumberFormat('fr-CM')` utilise l'espace fine insécable (U+202F) comme
 * séparateur de milliers ; on la remplace par une espace ordinaire afin que
 * l'affichage côté client et côté serveur soit le même.
 */
export function formatCurrency(amount) {
    const value = Number(amount ?? 0);
    const formatted = new Intl.NumberFormat('fr-CM', {
        maximumFractionDigits: 0,
    }).format(Number.isFinite(value) ? value : 0);

    return `${formatted.replace(/\s/g, ' ')} FCFA`;
}
