<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Banknote, CalendarClock, Percent, ReceiptText, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    stats: Array,
    paiements: Object,
});

const statistiques = computed(() => props.stats ?? []);
const reglements = computed(() => props.paiements?.data ?? []);

const STATUT_LABELS = {
    paye: 'Payé',
    payee: 'Payée',
    'payé': 'Payé',
    'payée': 'Payée',
    en_attente: 'En attente',
    en_cours: 'En cours',
    termine: 'Terminé',
    terminee: 'Terminée',
    echec: 'Échec',
    failed: 'Échec',
    rembourse: 'Remboursé',
    remboursee: 'Remboursée',
    annule: 'Annulé',
    annulee: 'Annulée',
};

const STATUT_VARIANTS = {
    paye: 'emerald',
    payee: 'emerald',
    'payé': 'emerald',
    'payée': 'emerald',
    en_attente: 'amber',
    en_cours: 'rose',
    termine: 'emerald',
    terminee: 'emerald',
    echec: 'rose',
    failed: 'rose',
    rembourse: 'stone',
    remboursee: 'stone',
    annule: 'stone',
    annulee: 'stone',
};

function statutLabel(statut) {
    return STATUT_LABELS[statut] ?? statut;
}

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

/**
 * Icone d'illustration associee a une statistique (decorative).
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('commission')) {
        return Percent;
    }

    if (texte.includes('revenu') || texte.includes('net')) {
        return Wallet;
    }

    return ReceiptText;
}

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA").
 * On le normalise avec l'utilitaire de devise pour garder un affichage homogene.
 */
function montantLabel(montant) {
    if (montant === null || montant === undefined || montant === '') {
        return '—';
    }

    if (typeof montant === 'number') {
        return formatCurrency(montant);
    }

    const chiffres = String(montant).replace(/[^\d,.-]/g, '').replace(/\s/g, '').replace(',', '.');

    if (chiffres === '') {
        return '—';
    }

    const valeur = Number(chiffres);

    return Number.isFinite(valeur) ? formatCurrency(valeur) : String(montant);
}
</script>

<template>
    <Head title="Paiements et revenus" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace prestataire"
                title="Paiements et revenus"
                subtitle="Consultez vos encaissements et le montant net reversé après commission."
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        Retour au tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <KcStat
                        v-for="item in statistiques"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        tone="brand"
                    >
                        <template #icon>
                            <component :is="statIcon(item.label)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </div>

                <KcCard title="Historique des paiements" subtitle="Chaque règlement encaissé sur vos prestations" class="mt-10">
                    <template v-if="reglements.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Historique de vos encaissements">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Client</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestation</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Date</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Moyen</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Net</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Reversement</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
                                    </tr>
                                </template>

                                <tr v-for="paiement in reglements" :key="paiement.id" class="align-top">
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ paiement.client }}</td>
                                    <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">{{ paiement.service }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ paiement.date }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ paiement.moyen }}</td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ montantLabel(paiement.montant) }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-success">{{ montantLabel(paiement.net) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge v-if="paiement.virement_libelle" :variant="paiement.virement_variant" dot>
                                            {{ paiement.virement_libelle }}
                                        </KcBadge>
                                        <span v-else class="text-xs text-kc-text-faint">—</span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(paiement.statut)" dot>
                                            {{ statutLabel(paiement.statut) }}
                                        </KcBadge>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="paiement in reglements"
                                :key="paiement.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <p class="text-base font-black text-kc-text">{{ paiement.client }}</p>
                                    <KcBadge :variant="statutVariant(paiement.statut)" dot>
                                        {{ statutLabel(paiement.statut) }}
                                    </KcBadge>
                                </div>

                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ paiement.service }}</p>

                                <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                    <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                    {{ paiement.date }}
                                </p>

                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-label text-kc-text-subtle">
                                    <Banknote class="h-4 w-4" aria-hidden="true" />
                                    {{ paiement.moyen }}
                                </p>

                                <p class="mt-3 text-lg font-black text-kc-text">
                                    {{ montantLabel(paiement.montant) }}
                                </p>

                                <p class="mt-1 text-sm text-kc-success">
                                    Net : {{ montantLabel(paiement.net) }}
                                </p>

                                <p v-if="paiement.virement_libelle" class="mt-1 text-xs uppercase tracking-label text-kc-text-subtle">
                                    Reversement : {{ paiement.virement_libelle }}
                                </p>
                            </article>
                        </div>

                        <KcPagination
                            class="mt-8"
                            :paginator="props.paiements"
                        />
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucun paiement"
                        description="Aucun paiement reçu pour le moment. Vos règlements s’afficheront ici après chaque prestation encaissée."
                    >
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </KcCard>

                <div class="mt-8 flex items-center gap-3 rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-kc-accent-soft text-kc-accent">
                        <ReceiptText class="h-4 w-4" aria-hidden="true" />
                    </span>
                    <p class="text-sm leading-6 text-kc-text-muted">
                        Besoin d’un détail sur un règlement ? Contactez l’équipe KARIM CUT depuis votre messagerie.
                    </p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
