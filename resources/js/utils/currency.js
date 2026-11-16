export function formatCurrency(amount) {
    const value = Number(amount ?? 0);
    const formatted = new Intl.NumberFormat('fr-CM', {
        maximumFractionDigits: 0,
    }).format(Number.isFinite(value) ? value : 0);

    return `${formatted} FCFA`;
}
