<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Banknote, CalendarClock, ReceiptText } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    paiements: Object,
});

const paiements = computed(() => props.paiements?.data ?? []);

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
    <Head title="Mes paiements" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Mes paiements"
                subtitle="Le détail de chaque règlement : montant, commission plateforme et moyen de paiement."
            >
                <template #actions>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        Retour
                    </KcButton>
                </template>

                <KcBreadcrumb
                    class="mt-4"
                    :items="[
                        { label: 'Mon espace', href: route('client.dashboard') },
                        { label: 'Mes paiements' },
                    ]"
                />
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="paiements.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable caption="Liste de vos paiements">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Professionnel
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Prestation
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Date
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Moyen
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Canal
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Statut
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Montant
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Commission
                                    </th>
                                </tr>
                            </template>

                            <tr v-for="paiement in paiements" :key="paiement.id">
                                <td class="px-4 py-4 text-sm font-bold text-kc-text">
                                    {{ paiement.prestataire }}
                                </td>
                                <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">
                                    {{ paiement.service }}
                                </td>
                                <td class="px-4 py-4 text-sm text-kc-text-subtle">
                                    {{ paiement.date }}
                                </td>
                                <td class="px-4 py-4 text-sm text-kc-text-muted">
                                    {{ paiement.moyen }}
                                </td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="paiement.canal_brut === 'collecteur' ? 'amber' : 'neutral'">
                                        {{ paiement.canal }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="statutVariant(paiement.statut)" dot>
                                        {{ statutLabel(paiement.statut) }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4 text-sm font-black text-kc-text">
                                    {{ montantLabel(paiement.montant) }}
                                </td>
                                <td class="px-4 py-4 text-sm text-kc-text-muted">
                                    {{ montantLabel(paiement.commission) }}
                                </td>
                            </tr>
                        </KcTable>
                    </div>

                    <!-- Version carte : mobile -->
                    <div class="space-y-4 md:hidden">
                        <article
                            v-for="paiement in paiements"
                            :key="paiement.id"
                            class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-black text-kc-text">{{ paiement.prestataire }}</h2>
                                <KcBadge :variant="statutVariant(paiement.statut)" dot>
                                    {{ statutLabel(paiement.statut) }}
                                </KcBadge>
                            </div>

                            <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                {{ paiement.service }} • {{ paiement.date }}
                            </p>

                            <p class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                <Banknote class="h-4 w-4" aria-hidden="true" />
                                {{ paiement.moyen }}
                            </p>

                            <p class="mt-1 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                Canal : {{ paiement.canal }}
                            </p>

                            <p class="mt-3 inline-flex items-center gap-2 text-lg font-black text-kc-text">
                                <ReceiptText class="h-4 w-4 text-kc-text-subtle" aria-hidden="true" />
                                {{ montantLabel(paiement.montant) }}
                            </p>

                            <p class="mt-1 text-xs uppercase tracking-[0.12em] text-kc-text-subtle">
                                Commission plateforme : {{ montantLabel(paiement.commission) }}
                            </p>
                        </article>
                    </div>

                    <KcPagination
                        class="mt-10"
                        :paginator="props.paiements"
                    />
                </div>

                <KcEmptyState
                    v-else
                    title="Aucun paiement"
                    description="Aucun paiement n'est enregistré pour le moment. Vos règlements apparaîtront ici après chaque prestation."
                >
                    <template #icon>
                        <Banknote class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('client.commandes')" variant="primary" size="lg">
                            <ReceiptText class="h-4 w-4" aria-hidden="true" />
                            Voir mes commandes
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
