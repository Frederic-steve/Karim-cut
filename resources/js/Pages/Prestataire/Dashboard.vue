<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { BarChart3, BellRing, CalendarClock, CalendarDays, ChevronRight, ClipboardList, Eye, Percent, Scissors, Sparkles, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import { t, tc } from '@/utils/i18n';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';

const props = defineProps({
    stats: Array,
    upcoming: Array,
    services: Array,
    abonnement: { type: Object, default: null },
});

const raccourcis = [
    { route: 'prestataire.planning', label: 'nav.planning', icone: CalendarDays },
    { route: 'prestataire.commandes', label: 'nav.reservations', icone: ClipboardList },
    { route: 'prestataire.relances', label: 'nav.reminders', icone: BellRing },
    { route: 'prestataire.promotions', label: 'nav.promotions', icone: Percent },
    { route: 'prestataire.profil.apercu', label: 'nav.public_preview', icone: Eye },
];

/** Le serveur envoie « jj/mm hh:mm » : on separe le jour et l'heure. */
function jour(valeur) {
    return String(valeur ?? '—').split(' ')[0];
}

function heure(valeur) {
    return String(valeur ?? '').split(' ')[1] ?? '';
}

const statistiques = computed(() => props.stats ?? []);
const rendezVous = computed(() => props.upcoming ?? []);
const prestations = computed(() => props.services ?? []);

/**
 * Icone d'illustration associee a une statistique (decorative).
 *
 * Les libelles des statistiques viennent du serveur, deja traduits : on
 * reconnait donc la famille dans les deux langues.
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('rendez-vous') || texte.includes('rendez') || texte.includes('appointment')) {
        return CalendarClock;
    }

    if (texte.includes('prestation') || texte.includes('service')) {
        return Scissors;
    }

    if (texte.includes('demande') || texte.includes('request')) {
        return ClipboardList;
    }

    if (texte.includes('revenu') || texte.includes('paiement') || texte.includes('revenue') || texte.includes('payment')) {
        return Wallet;
    }

    return BarChart3;
}

function statutVariant(statut) {
    const texte = String(statut ?? '').toLowerCase();

    if (texte.includes('confirm')) {
        return 'emerald';
    }

    if (texte.includes('attente') || texte.includes('pending')) {
        return 'amber';
    }

    return 'neutral';
}
</script>

<template>
    <Head :title="t('pages.prestataire.dashboard.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.prestataire.dashboard.title')"
                :subtitle="t('pages.prestataire.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.commandes')" variant="primary">
                        <ClipboardList class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.all_bookings') }}
                    </KcButton>
                    <KcButton :href="route('prestataire.planning')" variant="outline">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.action_planning') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="space-y-8">
            <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" :aria-label="t('pages.prestataire.dashboard.title')">
                <KcStat
                    v-for="item in statistiques"
                    :key="item.label"
                    :label="item.label"
                    :value="item.value"
                    :hint="item.trend ?? null"
                    tone="brand"
                >
                    <template #icon>
                        <component :is="statIcon(item.label)" class="h-4 w-4" aria-hidden="true" />
                    </template>
                </KcStat>
            </section>

            <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <!-- Agenda des prochains rendez-vous : la date d'abord. -->
                <section class="rounded-xl border border-kc-border bg-kc-surface" aria-labelledby="pd-agenda">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                        <div>
                            <h2 id="pd-agenda" class="text-base font-semibold text-kc-text">{{ t('pages.prestataire.dashboard.upcoming.title') }}</h2>
                            <p class="mt-0.5 text-sm text-kc-text-muted">{{ t('pages.prestataire.dashboard.upcoming.subtitle') }}</p>
                        </div>
                        <KcButton variant="ghost" size="sm" class="shrink-0 whitespace-nowrap" :href="route('prestataire.commandes')">
                            {{ t('pages.prestataire.dashboard.all_bookings') }}
                        </KcButton>
                    </div>

                    <ul v-if="rendezVous.length" class="divide-y divide-kc-border">
                        <li v-for="rdv in rendezVous" :key="rdv.id" class="flex items-center gap-4 px-5 py-3.5">
                            <div class="tabular w-16 shrink-0 rounded-lg bg-kc-surface-3 px-2 py-1.5 text-center">
                                <p class="text-sm font-semibold text-kc-text">{{ jour(rdv.heure) }}</p>
                                <p class="text-sm text-kc-text-muted">{{ heure(rdv.heure) }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-kc-text">{{ rdv.client }}</p>
                                <p class="truncate text-sm text-kc-text-subtle">{{ rdv.service }}</p>
                            </div>
                            <KcBadge class="shrink-0" :variant="statutVariant(rdv.statut)" dot>{{ rdv.statut ?? '—' }}</KcBadge>
                        </li>
                    </ul>

                    <KcEmptyState
                        v-else
                        class="m-5"
                        :title="t('pages.prestataire.dashboard.upcoming.empty_title')"
                        :description="t('pages.prestataire.dashboard.upcoming.empty_description')"
                    >
                        <template #icon><CalendarClock class="h-4 w-4" aria-hidden="true" /></template>
                        <template #action>
                            <KcButton :href="route('prestataire.planning')" variant="outline">
                                {{ t('pages.prestataire.dashboard.upcoming.open_planning') }}
                            </KcButton>
                        </template>
                    </KcEmptyState>
                </section>

                <div class="space-y-6">
                    <!-- Formule en cours et son echeance. -->
                    <section class="rounded-xl border border-kc-border bg-kc-surface p-5" aria-labelledby="pd-abonnement">
                        <div class="flex items-start justify-between gap-3">
                            <h2 id="pd-abonnement" class="text-sm font-medium text-kc-text-muted">{{ t('pages.prestataire.dashboard.subscription_title') }}</h2>
                            <Sparkles class="h-4 w-4 text-kc-accent-strong" aria-hidden="true" />
                        </div>
                        <template v-if="props.abonnement">
                            <p class="mt-2 text-lg font-semibold text-kc-text">{{ props.abonnement.nom }}</p>
                            <p class="mt-0.5 text-sm text-kc-text-subtle">
                                {{ props.abonnement.fin
                                    ? t('pages.prestataire.dashboard.subscription_ends', { date: props.abonnement.fin })
                                    : t('pages.prestataire.dashboard.subscription_no_end') }}
                                <template v-if="props.abonnement.jours_restants !== null">
                                    · {{ tc('pages.prestataire.dashboard.subscription_days', props.abonnement.jours_restants) }}
                                </template>
                            </p>
                        </template>
                        <p v-else class="mt-2 text-sm leading-6 text-kc-text-body">{{ t('pages.prestataire.dashboard.subscription_none') }}</p>
                        <KcButton class="mt-4" variant="outline" size="sm" :href="route('prestataire.abonnements')">
                            {{ t('pages.prestataire.dashboard.subscription_manage') }}
                        </KcButton>
                    </section>

                    <!-- Raccourcis vers les gestes frequents. -->
                    <nav class="rounded-xl border border-kc-border bg-kc-surface p-2" :aria-label="t('pages.prestataire.dashboard.shortcuts_title')">
                        <Link
                            v-for="lien in raccourcis"
                            :key="lien.route"
                            :href="route(lien.route)"
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-kc-text-body transition-colors duration-fast hover:bg-kc-surface-3 hover:text-kc-text"
                        >
                            <component :is="lien.icone" class="h-4 w-4 text-kc-text-muted" aria-hidden="true" />
                            <span class="flex-1">{{ t(lien.label) }}</span>
                            <ChevronRight class="h-4 w-4 text-kc-text-faint" aria-hidden="true" />
                        </Link>
                    </nav>

                    <section class="rounded-xl border border-kc-border bg-kc-surface" aria-labelledby="pd-prestations">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-kc-border px-5 py-4">
                            <h2 id="pd-prestations" class="text-base font-semibold text-kc-text">{{ t('pages.prestataire.dashboard.services.title') }}</h2>
                            <KcButton variant="ghost" size="sm" class="shrink-0" :href="route('prestataire.services')">
                                {{ t('pages.prestataire.dashboard.action_services') }}
                            </KcButton>
                        </div>
                        <ul v-if="prestations.length" class="divide-y divide-kc-border">
                            <li v-for="service in prestations" :key="service.nom" class="flex items-baseline justify-between gap-4 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-kc-text">{{ service.nom }}</p>
                                    <p class="text-sm text-kc-text-subtle">{{ service.type }}</p>
                                </div>
                                <span class="tabular shrink-0 whitespace-nowrap text-sm font-semibold text-kc-text">{{ service.prix }}</span>
                            </li>
                        </ul>
                        <KcEmptyState
                            v-else
                            class="m-5"
                            :title="t('pages.prestataire.dashboard.services.empty_title')"
                            :description="t('pages.prestataire.dashboard.services.empty_description')"
                        >
                            <template #icon><Scissors class="h-4 w-4" aria-hidden="true" /></template>
                            <template #action>
                                <KcButton :href="route('prestataire.services')" variant="primary">
                                    {{ t('pages.prestataire.dashboard.services.add') }}
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
