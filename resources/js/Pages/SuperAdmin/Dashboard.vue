<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    ArrowRight,
    Banknote,
    BadgeCheck,
    ClipboardList,
    Eye,
    HandCoins,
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
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant, typeProfessionnelLabel } from '@/utils/statut';

const props = defineProps({
    stats: Array,
    commissionRate: Number,
    recentPayments: Array,
    pendingProviders: Array,
    recentBookings: Array,
    reglages: Object,
    pendingSubscriptions: { type: Number, default: 0 },
});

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

/** Icones des indicateurs, dans l'ordre envoye par le serveur (decoratives). */
const icones = [Users, Store, UserCog, ClipboardList, Banknote, Percent, HandCoins];

/**
 * Le serveur envoie l'activite (4 indicateurs) puis les finances du mois (3).
 */
const groupes = computed(() => {
    const stats = (props.stats ?? []).map((item, index) => ({ ...item, icone: icones[index] ?? Users }));

    return [
        // « En attente de validation » figure deja dans « A traiter ».
        { cle: 'activite', titre: t('pages.superadmin.dashboard.group_activity'), stats: [stats[0], stats[1], stats[3]].filter(Boolean) },
        { cle: 'finances', titre: t('pages.superadmin.dashboard.group_finance'), stats: stats.slice(4) },
    ].filter((groupe) => groupe.stats.length);
});

/** Decisions en attente, avec un lien direct vers l'ecran qui les traite. */
const taches = computed(() => [
    {
        cle: 'profils',
        label: t('pages.superadmin.dashboard.todo_profiles'),
        nombre: Number(props.stats?.[2]?.value ?? 0),
        href: route('super-admin.professionnels.index'),
        icone: UserCog,
    },
    {
        cle: 'abonnements',
        label: t('pages.superadmin.dashboard.todo_subscriptions'),
        nombre: props.pendingSubscriptions,
        href: route('super-admin.abonnements'),
        icone: BadgeCheck,
    },
]);
</script>

<template>
    <Head :title="t('pages.superadmin.dashboard.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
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

        <div class="space-y-10">
            <!-- 1. A traiter : ce qui attend une decision de l'administration. -->
            <section aria-labelledby="sa-todo">
                <h2 id="sa-todo" class="text-sm font-medium text-kc-text-muted">{{ t('pages.superadmin.dashboard.todo_title') }}</h2>
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <Link
                        v-for="tache in taches"
                        :key="tache.cle"
                        :href="tache.href"
                        class="group flex items-center justify-between gap-4 rounded-xl border bg-kc-surface p-4 transition-colors duration-fast hover:border-kc-field sm:p-5"
                        :class="tache.nombre > 0 ? 'border-kc-warning-border' : 'border-kc-border'"
                    >
                        <span class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-lg" :class="tache.nombre > 0 ? 'bg-kc-warning-soft text-kc-warning' : 'bg-kc-surface-3 text-kc-text-muted'">
                                <component :is="tache.icone" class="h-5 w-5" aria-hidden="true" />
                            </span>
                            <span class="text-sm font-medium text-kc-text">{{ tache.label }}</span>
                        </span>
                        <span class="flex items-center gap-2">
                            <span class="tabular text-2xl font-semibold" :class="tache.nombre > 0 ? 'text-kc-text' : 'text-kc-text-subtle'">{{ tache.nombre }}</span>
                            <ArrowRight class="h-4 w-4 text-kc-text-subtle transition-transform duration-fast group-hover:translate-x-0.5" aria-hidden="true" />
                        </span>
                    </Link>
                </div>
            </section>

            <!-- 2. Indicateurs regroupes : activite, puis finances du mois. -->
            <section v-for="groupe in groupes" :key="groupe.cle" :aria-labelledby="`sa-${groupe.cle}`">
                <h2 :id="`sa-${groupe.cle}`" class="text-sm font-medium text-kc-text-muted">{{ groupe.titre }}</h2>
                <div class="mt-3 grid grid-cols-2 gap-3 sm:gap-4" :class="groupe.stats.length === 4 ? 'lg:grid-cols-4' : 'sm:grid-cols-3'">
                    <KcStat
                        v-for="item in groupe.stats"
                        :key="item.label"
                        :label="item.label"
                        :value="item.value"
                        :tone="item.tone ?? 'brand'"
                    >
                        <template #icon>
                            <component :is="item.icone" class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </div>
            </section>

            <!-- 3. Profils a verifier + reglages financiers. -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
                <div class="rounded-xl border border-kc-border bg-kc-surface">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                        <div>
                            <h2 class="text-base font-semibold text-kc-text">{{ t('pages.superadmin.dashboard.pending_title') }}</h2>
                            <p class="mt-0.5 text-sm text-kc-text-muted">{{ t('pages.superadmin.dashboard.pending_subtitle') }}</p>
                        </div>
                        <KcButton variant="ghost" size="sm" class="shrink-0 whitespace-nowrap" :href="route('super-admin.professionnels.index')">
                            {{ t('pages.superadmin.dashboard.action_all_professionals') }}
                        </KcButton>
                    </div>

                    <ul v-if="props.pendingProviders && props.pendingProviders.length" class="divide-y divide-kc-border">
                        <li v-for="provider in props.pendingProviders.slice(0, 5)" :key="provider.id" class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-kc-text">{{ provider.nom }}</p>
                                <p class="mt-0.5 truncate text-sm text-kc-text-subtle">
                                    {{ typeProfessionnelLabel(provider.metier_brut) }} · {{ provider.ville ?? t('pages.superadmin.dashboard.city_unknown') }}
                                </p>
                            </div>
                            <KcButton variant="outline" size="sm" class="shrink-0" :href="route('super-admin.professionnels.show', provider.id)">
                                <Eye class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.superadmin.dashboard.action_view_profile') }}
                            </KcButton>
                        </li>
                    </ul>
                    <KcEmptyState
                        v-else
                        class="m-5"
                        :title="t('pages.superadmin.dashboard.empty_pending_title')"
                        :description="t('pages.superadmin.dashboard.empty_pending_description')"
                    >
                        <template #icon><UserCog class="h-4 w-4" aria-hidden="true" /></template>
                    </KcEmptyState>
                </div>

                <div class="self-start rounded-xl border border-kc-border bg-kc-surface p-5">
                    <h2 class="text-base font-semibold text-kc-text">{{ t('pages.superadmin.dashboard.settings_title') }}</h2>
                    <dl class="mt-4 divide-y divide-kc-border text-sm">
                        <div class="flex items-baseline justify-between gap-3 pb-3">
                            <dt class="text-kc-text-muted">{{ t('pages.superadmin.dashboard.commission_title') }}</dt>
                            <dd class="tabular text-xl font-semibold text-kc-text">{{ props.commissionRate }} %</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 py-3">
                            <dt class="text-kc-text-muted">Orange Money</dt>
                            <dd class="tabular font-semibold text-kc-text">{{ props.reglages?.numero_orange_money ?? t('pages.superadmin.dashboard.not_configured') }}</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 pt-3">
                            <dt class="text-kc-text-muted">MTN MoMo</dt>
                            <dd class="tabular font-semibold text-kc-text">{{ props.reglages?.numero_mtn_momo ?? t('pages.superadmin.dashboard.not_configured') }}</dd>
                        </div>
                    </dl>
                    <p class="mt-4 text-sm leading-6 text-kc-text-muted">{{ t('pages.superadmin.dashboard.commission_hint') }}</p>
                    <KcButton variant="outline" size="sm" class="mt-4" :href="route('super-admin.reglages')">
                        <Settings class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.dashboard.action_open_settings') }}
                    </KcButton>
                </div>
            </section>

            <!-- 4. Derniers paiements et dernieres reservations, en listes courtes. -->
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <div class="rounded-xl border border-kc-border bg-kc-surface">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                        <h2 class="text-base font-semibold text-kc-text">{{ t('pages.superadmin.dashboard.transactions_title') }}</h2>
                        <KcButton variant="ghost" size="sm" class="shrink-0 whitespace-nowrap" :href="route('super-admin.paiements')">
                            {{ t('pages.superadmin.dashboard.action_all_payments') }}
                        </KcButton>
                    </div>
                    <ul v-if="props.recentPayments && props.recentPayments.length" class="divide-y divide-kc-border">
                        <li v-for="payment in props.recentPayments.slice(0, 5)" :key="payment.id" class="flex items-start justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-kc-text">{{ payment.prestataire }}</p>
                                <p class="mt-0.5 truncate text-sm text-kc-text-subtle">{{ payment.client }} · {{ payment.moyen }} · {{ payment.date }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="tabular whitespace-nowrap text-sm font-semibold text-kc-text">{{ montantLabel(payment.montant) }}</p>
                                <p class="tabular mt-0.5 whitespace-nowrap text-sm text-kc-text-subtle">{{ t('pages.superadmin.dashboard.col_commission') }} {{ montantLabel(payment.commission) }}</p>
                            </div>
                        </li>
                    </ul>
                    <KcEmptyState
                        v-else
                        class="m-5"
                        :title="t('pages.superadmin.dashboard.empty_payments_title')"
                        :description="t('pages.superadmin.dashboard.empty_payments_description')"
                    >
                        <template #icon><Banknote class="h-4 w-4" aria-hidden="true" /></template>
                    </KcEmptyState>
                </div>

                <div class="rounded-xl border border-kc-border bg-kc-surface">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                        <h2 class="text-base font-semibold text-kc-text">{{ t('pages.superadmin.dashboard.activity_title') }}</h2>
                    </div>
                    <ul v-if="props.recentBookings && props.recentBookings.length" class="divide-y divide-kc-border">
                        <li v-for="booking in props.recentBookings.slice(0, 5)" :key="booking.id" class="flex items-start justify-between gap-4 px-5 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-kc-text">{{ booking.service }} · {{ booking.prestataire }}</p>
                                <p class="mt-0.5 truncate text-sm text-kc-text-subtle">{{ booking.client }} · {{ booking.lieu }} · {{ booking.date }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span class="tabular whitespace-nowrap text-sm font-semibold text-kc-text">{{ montantLabel(booking.montant) }}</span>
                                <KcBadge :variant="statutVariant(booking.statut, 'commande')" dot>{{ statutLabel(booking.statut, 'commande') }}</KcBadge>
                            </div>
                        </li>
                    </ul>
                    <KcEmptyState
                        v-else
                        class="m-5"
                        :title="t('pages.superadmin.dashboard.empty_bookings_title')"
                        :description="t('pages.superadmin.dashboard.empty_bookings_description')"
                    >
                        <template #icon><Sparkles class="h-4 w-4" aria-hidden="true" /></template>
                    </KcEmptyState>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
