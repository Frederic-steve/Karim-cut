<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Bell, CalendarClock, MessageCircle, ReceiptText, Search, Star, Store } from 'lucide-vue-next';
import { computed } from 'vue';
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
 * Le backend renvoie la note au format francais ("4,9") ou null.
 * On la convertit en nombre, et null reste null (aucune note).
 */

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
                :eyebrow="t('pages.client.dashboard.eyebrow')"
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
                    <KcButton :href="route('client.messagerie')" variant="outline">
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.messaging') }}
                    </KcButton>
                    <KcButton :href="route('client.avis')" variant="outline">
                        <Star class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.reviews') }}
                    </KcButton>
                    <KcButton :href="route('client.paiements')" variant="outline">
                        <ReceiptText class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.payments') }}
                    </KcButton>
                    <KcButton :href="route('notifications.index')" variant="outline">
                        <Bell class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.dashboard.actions.notifications') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="props.stats && props.stats.length" class="grid gap-5 md:grid-cols-3">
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

                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.client.dashboard.notifications.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.client.dashboard.notifications.subtitle') }}</p>
                                </div>
                                <KcButton :href="route('notifications.index')" variant="ghost" size="sm">
                                    {{ t('pages.client.dashboard.notifications.see_all') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.notifications && props.notifications.length" class="space-y-3">
                            <article
                                v-for="notification in props.notifications"
                                :key="notification.id"
                                class="rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                            >
                                <p class="text-sm font-bold text-kc-text">{{ notification.title }}</p>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ notification.message }}</p>
                                <p class="mt-2 text-xs text-kc-text-subtle">{{ notification.created_at }}</p>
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

                    <KcCard>
                        <template #header>
                            <div class="flex w-full flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h2 class="text-lg font-black leading-tight text-kc-text">{{ t('pages.client.dashboard.bookings.title') }}</h2>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.client.dashboard.bookings.subtitle') }}</p>
                                </div>
                                <KcButton :href="route('client.commandes')" variant="ghost" size="sm">
                                    {{ t('pages.client.dashboard.bookings.see_all') }}
                                </KcButton>
                            </div>
                        </template>

                        <div v-if="props.commandes && props.commandes.length" class="space-y-3">
                            <article
                                v-for="commande in props.commandes"
                                :key="commande.id"
                                class="rounded-lg border border-kc-border p-4"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-kc-text">{{ commande.prestataire }}</p>
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande.statut) }}
                                    </KcBadge>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ commande.service }} • {{ commande.date }}</p>
                                <p class="mt-2 text-sm font-black text-kc-text">{{ montantLabel(commande.montant) }}</p>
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

                    <KcCard
                        :title="t('pages.client.dashboard.providers.title')"
                        :subtitle="t('pages.client.dashboard.providers.subtitle')"
                        class="lg:col-span-2"
                    >
                        <div v-if="props.prestataires && props.prestataires.length" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            <article
                                v-for="prestataire in props.prestataires"
                                :key="prestataire.id"
                                class="rounded-lg border border-kc-border p-4 transition hover:border-kc-accent-border"
                            >
                                <div class="flex items-start gap-3">
                                    <KcAvatar :name="prestataire.nom" :src="prestataire.photo_vitrine" size="sm" />

                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-bold text-kc-text">{{ prestataire.nom }}</p>
                                        <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                            <Store class="h-4 w-4" aria-hidden="true" />
                                            {{ prestataire.ville }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3">
                                    <KcRating
                                        v-if="noteNumerique(prestataire.note) !== null"
                                        :note="noteNumerique(prestataire.note)"
                                        :count="prestataire.nombre_avis"
                                        size="sm"
                                        :label="t('pages.client.dashboard.providers.rating_label')"
                                    />
                                    <p v-else class="text-sm text-kc-text-subtle">
                                        {{ t('pages.client.dashboard.providers.no_review') }}
                                    </p>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <KcBadge
                                        v-for="service in prestataire.services"
                                        :key="service.nom"
                                        variant="neutral"
                                    >
                                        {{ service.nom }} — {{ formatCurrency(service.prix) }}
                                    </KcBadge>
                                </div>

                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <KcButton
                                        v-if="isClient"
                                        :href="route('client.prestataire.reserver', prestataire.id)"
                                        variant="primary"
                                        size="sm"
                                    >
                                        {{ t('pages.client.dashboard.providers.book') }}
                                    </KcButton>

                                    <KcButton
                                        :href="route('client.prestataire.show', prestataire.id)"
                                        variant="ghost"
                                        size="sm"
                                    >
                                        {{ t('pages.client.dashboard.providers.view_profile') }}
                                    </KcButton>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.dashboard.providers.empty_title')"
                            :description="t('pages.client.dashboard.providers.empty_description')"
                        >
                            <template #icon>
                                <Store class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
