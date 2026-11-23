<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Banknote, LayoutDashboard, Percent, Search, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    paiements: Object,
    filters: Object,
    summary: Object,
    moyens: Array,
});

const form = useForm({ ...props.filters });
const page = usePage();

const STATUT_OPTIONS = [
    { value: '', label: 'Tous les statuts' },
    { value: 'encaisse', label: 'Encaissés' },
    { value: 'en_attente', label: 'En attente' },
];

const moyenOptions = computed(() => [
    { value: '', label: 'Tous les moyens' },
    ...props.moyens.map((moyen) => ({ value: moyen.value, label: moyen.label })),
]);

const paginationParams = computed(() => ({
    q: form.q ?? '',
    statut: form.statut ?? '',
    moyen: form.moyen ?? '',
}));

function fieldError(field) {
    return form.errors[field] ?? page.props.errors?.[field] ?? null;
}

function search() {
    form.get(route('super-admin.paiements'), { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Paiements et commissions" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Paiements et commissions"
                subtitle="Suivez chaque transaction encaissée sur la plateforme, la commission prélevée et le net reversé aux professionnels."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Tableau de bord
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.reglages')">
                        <Percent class="h-4 w-4" aria-hidden="true" />
                        Réglages
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs financiers">
                    <KcStat
                        label="Montant encaissé"
                        :value="props.summary.montant"
                        :hint="`Ce mois : ${props.summary.montant_mois}`"
                        tone="success"
                    >
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat
                        label="Commissions perçues"
                        :value="props.summary.commissions"
                        :hint="`Ce mois : ${props.summary.commissions_mois}`"
                        tone="brand"
                    >
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Net reversé aux professionnels" :value="props.summary.net" tone="neutral">
                        <template #icon>
                            <Wallet class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Transactions encaissées" :value="props.summary.transactions" tone="neutral" />
                </section>

                <form
                    class="grid gap-5 rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm lg:grid-cols-[minmax(0,1fr)_14rem_14rem_auto] lg:items-end"
                    @submit.prevent="search"
                >
                    <KcInput
                        v-model="form.q"
                        id="paiements-recherche"
                        type="search"
                        label="Rechercher une transaction"
                        placeholder="Référence, client ou professionnel"
                        :error="fieldError('q')"
                    >
                        <template #icon>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcSelect
                        v-model="form.statut"
                        id="paiements-statut"
                        label="Statut"
                        :options="STATUT_OPTIONS"
                        :error="fieldError('statut')"
                    />

                    <KcSelect
                        v-model="form.moyen"
                        id="paiements-moyen"
                        label="Moyen de paiement"
                        :options="moyenOptions"
                        :error="fieldError('moyen')"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Filtrer
                    </KcButton>
                </form>

                <section aria-label="Liste des transactions">
                    <template v-if="props.paiements.data && props.paiements.data.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Transactions de la plateforme">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Transaction</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Client</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Canal</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Professionnel</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Montant</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Commission</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Net</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Date</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="payment in props.paiements.data"
                                    :key="payment.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ payment.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.moyen }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ payment.client }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="payment.canal_brut === 'collecteur' ? 'amber' : 'neutral'">
                                            {{ payment.canal }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ payment.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ payment.montant }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-success">{{ payment.commission }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ payment.net }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="payment.statut_variant" dot>
                                            {{ payment.statut_libelle }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ payment.date }}</td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="payment in props.paiements.data"
                                :key="payment.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ payment.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.client }} · {{ payment.moyen }}</p>
                                    </div>

                                    <KcBadge :variant="payment.statut_variant" dot>
                                        {{ payment.statut_libelle }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Professionnel</dt>
                                        <dd class="text-right text-kc-text-body">{{ payment.prestataire }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Montant</dt>
                                        <dd class="text-right font-black text-kc-text">{{ payment.montant }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Commission</dt>
                                        <dd class="text-right font-bold text-kc-success">{{ payment.commission }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Net</dt>
                                        <dd class="text-right text-kc-text-muted">{{ payment.net }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Date</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ payment.date }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucune transaction"
                        description="Aucune transaction ne correspond aux filtres sélectionnés."
                    >
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>

                    <div class="mt-8">
                        <KcPagination
                            :paginator="props.paiements"
                            :params="paginationParams"
                        />
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
