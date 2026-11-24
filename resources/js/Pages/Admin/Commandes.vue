<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { CalendarClock, ClipboardList, LayoutDashboard } from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    summary: Array,
    /** Paginateur serialise par Inertia : elements dans `data`, liens dans `links`. */
    commandes: Object,
});

/**
 * Libelles produits par le serveur (indicateurs synthetiques).
 *
 * Les controleurs produisent le libelle deja traduit, dans la langue
 * active : la page l'affiche tel quel.
 */

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA") :
 * on le normalise avec l'utilitaire de devise pour un affichage homogene.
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
    <Head :title="t('pages.admin.commandes.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.admin.eyebrow')"
                :title="t('pages.admin.commandes.title')"
                :subtitle="t('pages.admin.commandes.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.admin.commandes.action_back') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <section class="grid gap-5 md:grid-cols-2 xl:grid-cols-3" :aria-label="t('pages.admin.commandes.aria_stats')">
                    <KcStat
                        v-for="item in props.summary"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        tone="brand"
                    >
                        <template #icon>
                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section class="mt-10" :aria-label="t('pages.admin.commandes.aria_list')">
                    <template v-if="props.commandes?.data?.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.admin.commandes.caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_reference') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_client') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_service') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_provider') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_date') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_amount') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.admin.commandes.col_status') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="commande in props.commandes.data"
                                    :key="commande.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <span class="text-sm font-black text-kc-text">
                                            {{ t('pages.admin.commandes.order_number', { id: commande.id }) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ commande.client }}</td>
                                    <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">{{ commande.service }}</td>
                                    <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">{{ commande.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ commande.date }}</td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ montantLabel(commande.montant) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(commande.statut_brut, 'commande')" dot>
                                            {{ statutLabel(commande.statut_brut, 'commande') }}
                                        </KcBadge>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="commande in props.commandes.data"
                                :key="commande.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ commande.client }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">
                                            {{ t('pages.admin.commandes.order_number', { id: commande.id }) }}
                                        </p>
                                    </div>

                                    <KcBadge :variant="statutVariant(commande.statut_brut, 'commande')" dot>
                                        {{ statutLabel(commande.statut_brut, 'commande') }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.admin.commandes.col_service') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ commande.service }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.admin.commandes.col_provider') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ commande.prestataire }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.admin.commandes.col_date') }}</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ commande.date }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.admin.commandes.col_amount') }}</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(commande.montant) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.admin.commandes.empty_title')"
                        :description="t('pages.admin.commandes.empty_description')"
                    >
                        <template #icon>
                            <ClipboardList class="h-4 w-4" aria-hidden="true" />
                        </template>
                        <template #action>
                            <KcButton :href="route('admin.dashboard')" variant="primary" size="lg">
                                <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.admin.commandes.action_back') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>

                    <KcPagination
                        v-if="props.commandes?.data?.length"
                        class="mt-8"
                        :paginator="props.commandes"
                    />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
