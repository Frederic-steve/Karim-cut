<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Bell, CalendarClock, ReceiptText, Search, Store } from 'lucide-vue-next';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSalonCard from '@/Components/KcSalonCard.vue';
import KcStat from '@/Components/KcStat.vue';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    stats: Array,
    commandes: Array,
    prestataires: Array,
    notifications: Array,
});

/**
 * Seul un compte client peut reserver en ligne : le bouton « Reserver »
 * n'est propose qu'a cette session.
 */
const page = usePage();
const isClient = computed(() => page.props.auth?.user?.role === 'client');

/**
 * Famille de statut d'une commande.
 *
 * Les statuts de reglement ("paye", "payee") appartiennent a la famille
 * "paiement", les autres a la famille "commande".
 */
function familleStatut(statut) {
    return ['paye', 'payee'].includes(statut) ? 'paiement' : 'commande';
}

function commandeStatutLabel(statut) {
    return statutLabel(statut, familleStatut(statut));
}

function commandeStatutVariant(statut) {
    return statutVariant(statut, familleStatut(statut));
}

/**
 * Icone d'illustration associee a une statistique (decorative).
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('réservation') || texte.includes('commande')) {
        return CalendarClock;
    }

    if (texte.includes('notification')) {
        return Bell;
    }

    if (texte.includes('professionnel')) {
        return Store;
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
    <Head :title="t('pages.client.dashboard.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.client.dashboard.headline')"
                :subtitle="t('pages.client.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('client.recherche')" variant="primary">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.search') }}
                    </KcButton>
                    <KcButton :href="route('client.commandes')" variant="outline">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.orders') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div>
            <div>
                <div v-if="props.stats && props.stats.length" class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3">
                    <KcStat
                        v-for="item in props.stats"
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

                <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold leading-tight text-kc-text">{{ t('pages.client.dashboard.bookings.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.client.dashboard.bookings.subtitle') }}</p>
                                </div>
                                <KcButton :href="route('client.commandes')" variant="ghost" size="sm" class="shrink-0 whitespace-nowrap">
                                    {{ t('pages.client.dashboard.bookings.see_all') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.commandes && props.commandes.length" class="divide-y divide-kc-border">
                            <article
                                v-for="commande in props.commandes"
                                :key="commande.id"
                                class="py-3.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-kc-text">{{ commande.prestataire }}</p>
                                        <p class="mt-0.5 text-sm text-kc-text-subtle">{{ commande.service }} · {{ commande.date }}</p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="tabular whitespace-nowrap text-sm font-semibold text-kc-text">{{ montantLabel(commande.montant) }}</span>
                                        <KcBadge :variant="commandeStatutVariant(commande.statut)" dot>
                                            {{ commandeStatutLabel(commande.statut) }}
                                        </KcBadge>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.dashboard.bookings.empty_title')"
                            :description="t('pages.client.dashboard.bookings.empty_description')"
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('client.recherche')" variant="primary">
                                    <Search class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.client.dashboard.bookings.find_provider') }}
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-semibold leading-tight text-kc-text">{{ t('pages.client.dashboard.notifications.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.client.dashboard.notifications.subtitle') }}</p>
                                </div>
                                <KcButton :href="route('notifications.index')" variant="ghost" size="sm" class="shrink-0 whitespace-nowrap">
                                    {{ t('pages.client.dashboard.notifications.see_all') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.notifications && props.notifications.length" class="divide-y divide-kc-border">
                            <article
                                v-for="notification in props.notifications"
                                :key="notification.id"
                                class="py-3.5 first:pt-0 last:pb-0"
                            >
                                <p class="text-sm font-semibold text-kc-text">{{ notification.title }}</p>
                                <p class="mt-1 line-clamp-2 text-sm leading-6 text-kc-text-muted">{{ notification.message }}</p>
                                <p class="mt-1 text-sm text-kc-text-subtle">{{ notification.created_at }}</p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.dashboard.notifications.empty_title')"
                            :description="t('pages.client.dashboard.notifications.empty_description')"
                        >
                            <template #icon>
                                <Bell class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <section class="lg:col-span-2 lg:mt-4 border-t border-kc-border pt-8">
                        <h2 class="font-display text-2xl font-medium text-kc-text">{{ t('pages.client.dashboard.providers.title') }}</h2>
                        <p class="mt-1 text-sm text-kc-text-muted">{{ t('pages.client.dashboard.providers.subtitle') }}</p>

                        <ul v-if="props.prestataires && props.prestataires.length" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <li v-for="prestataire in props.prestataires" :key="prestataire.id">
                                <KcSalonCard :prestataire="prestataire" :bookable="isClient" />
                            </li>
                        </ul>

                        <KcEmptyState
                            v-else
                            class="mt-5"
                            :title="t('pages.client.dashboard.providers.empty_title')"
                            :description="t('pages.client.dashboard.providers.empty_description')"
                        >
                            <template #icon>
                                <Store class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
