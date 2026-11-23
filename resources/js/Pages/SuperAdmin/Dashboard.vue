<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import {
    ArrowRight,
    Banknote,
    ClipboardList,
    Eye,
    LayoutDashboard,
    Percent,
    Settings,
    Sparkles,
    Store,
    UserCog,
    Users,
} from 'lucide-vue-next';
import { formatCurrency } from '@/utils/currency';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant, typeProfessionnelLabel } from '@/utils/statut';

const props = defineProps({
    stats: Array,
    commissionRate: Number,
    recentPayments: Array,
    pendingProviders: Array,
    recentBookings: Array,
    reglages: Object,
});

/**
 * Libelles produits par le serveur (statistiques, moyen de paiement, lieu).
 *
 * Les controleurs historiques renvoient un libelle en francais : il est
 * traduit via le dictionnaire, la cle restant le libelle d'origine.
 */
function libelle(valeur) {
    const cle = `pages.superadmin.libelles.${valeur}`;

    const traduit = t(cle);

    return traduit === cle ? valeur : traduit;
}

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
 */
function statIcon(index) {
    return [Users, Store, UserCog, ClipboardList, Banknote, Percent][index] ?? Users;
}
</script>

<template>
    <Head :title="t('pages.superadmin.dashboard.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.dashboard.title')"
                :subtitle="t('pages.superadmin.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.professionnels.index')">
                        <Store class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.dashboard.action_professionnels') }}
                    </KcButton>
                    <KcButton variant="outline" :href="route('super-admin.paiements')">
                        <Banknote class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.dashboard.action_paiements') }}
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.reglages')">
                        <Settings class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.dashboard.action_reglages') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <!-- 1. Indicateurs -->
                <section :aria-label="t('pages.superadmin.dashboard.aria_stats')" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <KcStat
                        v-for="(item, index) in props.stats"
                        :key="item.label"
                        :label="libelle(item.label)"
                        :value="item.value"
                        :tone="item.tone ?? 'brand'"
                    >
                        <template #icon>
                            <component :is="statIcon(index)" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <!-- 2. Action requise + finances -->
                <section class="grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(19rem,0.85fr)]">
                    <div class="min-w-0">
                        <div class="mb-4">
                            <p class="kc-eyebrow">{{ t('pages.superadmin.dashboard.moderation_eyebrow') }}</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">
                                {{ t('pages.superadmin.dashboard.pending_title') }}
                            </h2>
                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                {{ t('pages.superadmin.dashboard.pending_subtitle') }}
                            </p>
                        </div>

                        <template v-if="props.pendingProviders && props.pendingProviders.length">
                            <div class="space-y-3">
                                <article
                                    v-for="provider in props.pendingProviders"
                                    :key="provider.id"
                                    class="rounded-lg border border-kc-border bg-kc-surface p-4 shadow-sm transition hover:border-kc-accent-border"
                                >
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-kc-text">{{ provider.nom }}</p>
                                            <p class="mt-1 text-xs capitalize text-kc-text-subtle">
                                                {{ typeProfessionnelLabel(provider.metier_brut) }} ·
                                                {{ provider.ville ?? t('pages.superadmin.dashboard.city_unknown') }}
                                            </p>
                                            <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ provider.email }}</p>
                                        </div>

                                        <KcButton
                                            type="button"
                                            variant="dark"
                                            size="sm"
                                            :href="route('super-admin.professionnels.show', provider.id)"
                                        >
                                            <Eye class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.superadmin.dashboard.action_view_profile') }}
                                        </KcButton>
                                    </div>
                                </article>
                            </div>
                        </template>

                        <KcEmptyState
                            v-else
                            :title="t('pages.superadmin.dashboard.empty_pending_title')"
                            :description="t('pages.superadmin.dashboard.empty_pending_description')"
                        >
                            <template #icon>
                                <UserCog class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <div class="mt-5">
                            <KcButton variant="ghost" :href="route('super-admin.professionnels.index')">
                                {{ t('pages.superadmin.dashboard.action_all_professionals') }}
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <KcCard
                            :title="t('pages.superadmin.dashboard.commission_title')"
                            :subtitle="t('pages.superadmin.dashboard.commission_subtitle')"
                        >
                            <p class="font-display text-4xl font-semibold leading-none tracking-tight text-kc-accent-strong">
                                {{ props.commissionRate }}<span class="text-2xl"> %</span>
                            </p>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">
                                {{ t('pages.superadmin.dashboard.commission_hint') }}
                            </p>

                            <KcButton variant="outline" size="sm" class="mt-4" :href="route('super-admin.reglages')">
                                <Percent class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.superadmin.dashboard.action_edit_rate') }}
                            </KcButton>
                        </KcCard>

                        <KcCard
                            :title="t('pages.superadmin.dashboard.collect_title')"
                            :subtitle="t('pages.superadmin.dashboard.collect_subtitle')"
                        >
                            <dl class="space-y-3 text-sm leading-6">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">Orange Money</dt>
                                    <dd class="text-right font-bold text-kc-text">
                                        {{ props.reglages?.numero_orange_money ?? t('pages.superadmin.dashboard.not_configured') }}
                                    </dd>
                                </div>
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="kc-label">MTN MoMo</dt>
                                    <dd class="text-right font-bold text-kc-text">
                                        {{ props.reglages?.numero_mtn_momo ?? t('pages.superadmin.dashboard.not_configured') }}
                                    </dd>
                                </div>
                            </dl>

                            <KcButton variant="outline" size="sm" class="mt-4" :href="route('super-admin.reglages')">
                                <Settings class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.superadmin.dashboard.action_open_settings') }}
                            </KcButton>
                        </KcCard>
                    </div>
                </section>

                <!-- 3. Transactions -->
                <section>
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="kc-eyebrow">{{ t('pages.superadmin.dashboard.transactions_eyebrow') }}</p>
                            <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">
                                {{ t('pages.superadmin.dashboard.transactions_title') }}
                            </h2>
                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                {{ t('pages.superadmin.dashboard.transactions_subtitle') }}
                            </p>
                        </div>

                        <KcButton variant="ghost" size="sm" :href="route('super-admin.paiements')">
                            {{ t('pages.superadmin.dashboard.action_all_payments') }}
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </KcButton>
                    </div>

                    <template v-if="props.recentPayments && props.recentPayments.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.dashboard.caption_payments')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_transaction') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_provider') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_amount') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_commission') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_date') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="payment in props.recentPayments"
                                    :key="payment.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ payment.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.client }} · {{ libelle(payment.moyen) }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ payment.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ montantLabel(payment.montant) }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-success">{{ montantLabel(payment.commission) }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ payment.date }}</td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="payment in props.recentPayments"
                                :key="payment.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <p class="text-base font-black text-kc-text">{{ payment.reference }}</p>
                                <p class="mt-1 text-xs text-kc-text-subtle">{{ payment.client }} · {{ libelle(payment.moyen) }}</p>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_provider') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ payment.prestataire }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_amount') }}</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(payment.montant) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_commission') }}</dt>
                                        <dd class="text-right font-bold text-kc-success">{{ montantLabel(payment.commission) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_date') }}</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ payment.date }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.dashboard.empty_payments_title')"
                        :description="t('pages.superadmin.dashboard.empty_payments_description')"
                    >
                        <template #icon>
                            <Banknote class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <!-- 4. Activité -->
                <section>
                    <div class="mb-4">
                        <p class="kc-eyebrow">{{ t('pages.superadmin.dashboard.activity_eyebrow') }}</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">
                            {{ t('pages.superadmin.dashboard.activity_title') }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                            {{ t('pages.superadmin.dashboard.activity_subtitle') }}
                        </p>
                    </div>

                    <template v-if="props.recentBookings && props.recentBookings.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.dashboard.caption_bookings')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_client_provider') }}</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_service') }}</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_place_date') }}</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_amount') }}</th>
                                        <th scope="col" class="px-3 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_status') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="booking in props.recentBookings"
                                    :key="booking.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-3 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ booking.client }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.prestataire }}</p>
                                    </td>
                                    <td class="px-3 py-4 text-sm text-kc-text-body">{{ booking.service }}</td>
                                    <td class="px-3 py-4">
                                        <p class="text-sm capitalize text-kc-text-body">{{ libelle(booking.lieu) }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.date }}</p>
                                    </td>
                                    <td class="px-3 py-4 text-sm font-bold text-kc-text">{{ montantLabel(booking.montant) }}</td>
                                    <td class="px-3 py-4">
                                        <KcBadge :variant="statutVariant(booking.statut, 'commande')" dot>
                                            {{ statutLabel(booking.statut, 'commande') }}
                                        </KcBadge>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="booking in props.recentBookings"
                                :key="booking.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ booking.client }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ booking.prestataire }}</p>
                                    </div>

                                    <KcBadge :variant="statutVariant(booking.statut, 'commande')" dot>
                                        {{ statutLabel(booking.statut, 'commande') }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_service') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ booking.service }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_place') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ libelle(booking.lieu) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_date') }}</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ booking.date }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.dashboard.col_amount') }}</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(booking.montant) }}</dd>
                                    </div>
                                </dl>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.dashboard.empty_bookings_title')"
                        :description="t('pages.superadmin.dashboard.empty_bookings_description')"
                    >
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
