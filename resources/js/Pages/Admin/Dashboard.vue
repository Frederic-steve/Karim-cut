<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { Banknote, CalendarClock, Store, UserCog, Users } from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcAvatar from '@/Components/KcAvatar.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcRating from '@/Components/KcRating.vue';
import KcStat from '@/Components/KcStat.vue';
import { noteNumerique } from '@/utils/note';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    stats: Array,
    prestataires: Array,
    recentOrders: Array,
});

/**
 * Libelles de statistiques produits par le serveur.
 *
 * Les controleurs produisent le libelle deja traduit, dans la langue
 * active : la page l'affiche tel quel.
 */

/**
 * Le backend renvoie la note au format francais ("4,9") ou null.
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

/**
 * Icone d'illustration associee a une statistique (decorative).
 *
 * L'ordre des statistiques est celui renvoye par le controleur.
 */
const STAT_ICONS = [Store, Users, CalendarClock, Banknote, CalendarClock, UserCog];

function statIcon(index) {
    return STAT_ICONS[index] ?? Store;
}
</script>

<template>
    <Head :title="t('pages.admin.dashboard.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.admin.dashboard.title')"
                :subtitle="t('pages.admin.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('admin.prestataires')">
                        <Store class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.admin.dashboard.action_prestataires') }}
                    </KcButton>
                    <KcButton variant="primary" :href="route('admin.commandes')">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.admin.dashboard.action_commandes') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div>
            <div>
                <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3" :aria-label="t('pages.admin.dashboard.aria_stats')">
                    <KcStat
                        v-for="(item, index) in props.stats"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        tone="brand"
                    >
                        <template #icon>
                            <component :is="statIcon(index)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold leading-tight text-kc-text">
                                        {{ t('pages.admin.dashboard.validate_title') }}
                                    </h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                        {{ t('pages.admin.dashboard.validate_subtitle') }}
                                    </p>
                                </div>
                                <KcButton :href="route('admin.prestataires')" variant="ghost" size="sm" class="shrink-0 whitespace-nowrap">
                                    {{ t('pages.admin.dashboard.see_all') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.prestataires && props.prestataires.length" class="divide-y divide-kc-border">
                            <article
                                v-for="prestataire in props.prestataires"
                                :key="prestataire.id ?? prestataire.nom"
                                class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <KcAvatar :name="prestataire.nom" size="sm" />

                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-kc-text">{{ prestataire.nom }}</p>
                                        <p class="mt-1 text-sm leading-6 text-kc-text-subtle">
                                            {{ prestataire.ville }} · {{ prestataire.type }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        :label="t('rating.label')"
                                    />
                                    <p v-else class="text-sm text-kc-text-subtle">
                                        {{ t('pages.admin.dashboard.no_review') }}
                                    </p>

                                    <KcBadge :variant="statutVariant(prestataire.statut_brut, 'validation')" dot>
                                        {{ statutLabel(prestataire.statut_brut, 'validation') }}
                                    </KcBadge>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.admin.dashboard.empty_validate_title')"
                            :description="t('pages.admin.dashboard.empty_validate_description')"
                        >
                            <template #icon>
                                <Store class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold leading-tight text-kc-text">
                                        {{ t('pages.admin.dashboard.recent_title') }}
                                    </h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                        {{ t('pages.admin.dashboard.recent_subtitle') }}
                                    </p>
                                </div>
                                <KcButton :href="route('admin.commandes')" variant="ghost" size="sm" class="shrink-0 whitespace-nowrap">
                                    {{ t('pages.admin.dashboard.see_everything') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.recentOrders && props.recentOrders.length" class="divide-y divide-kc-border">
                            <article
                                v-for="order in props.recentOrders"
                                :key="order.id ?? order.client + order.service"
                                class="py-4 first:pt-0 last:pb-0"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-kc-text">{{ order.service }} · {{ order.prestataire }}</p>
                                        <p class="mt-0.5 text-sm text-kc-text-subtle">{{ order.client }}<template v-if="order.date"> · {{ order.date }}</template></p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="tabular whitespace-nowrap text-sm font-semibold text-kc-text">{{ montantLabel(order.montant) }}</span>
                                        <KcBadge :variant="statutVariant(order.statut_brut, 'commande')" dot>
                                            {{ statutLabel(order.statut_brut, 'commande') }}
                                        </KcBadge>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.admin.dashboard.empty_recent_title')"
                            :description="t('pages.admin.dashboard.empty_recent_description')"
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
