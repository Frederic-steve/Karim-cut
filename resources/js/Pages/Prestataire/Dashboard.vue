<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { BarChart3, CalendarClock, ClipboardList, Scissors, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    stats: Array,
    upcoming: Array,
    services: Array,
});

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
                :eyebrow="t('pages.prestataire.dashboard.eyebrow')"
                :title="t('pages.prestataire.dashboard.title')"
                :subtitle="t('pages.prestataire.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                        <Scissors class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.action_services') }}
                    </KcButton>
                    <KcButton :href="route('prestataire.planning')" variant="outline" size="lg">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.action_planning') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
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
                </div>

                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    <KcCard
                        :title="t('pages.prestataire.dashboard.upcoming.title')"
                        :subtitle="t('pages.prestataire.dashboard.upcoming.subtitle')"
                    >
                        <template v-if="rendezVous.length">
                            <!-- Version tableau : à partir de md -->
                            <div class="hidden md:block">
                                <KcTable dense :caption="t('pages.prestataire.dashboard.upcoming.caption')">
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.client') }}</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.service') }}</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.appointment') }}</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.status') }}</th>
                                        </tr>
                                    </template>

                                    <tr v-for="rdv in rendezVous" :key="rdv.id" class="align-top">
                                        <td class="px-4 py-4 text-sm font-bold text-kc-text">{{ rdv.client }}</td>
                                        <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">{{ rdv.service }}</td>
                                        <td class="px-4 py-4 text-sm text-kc-text-body">{{ rdv.heure ?? '—' }}</td>
                                        <td class="px-4 py-4">
                                            <KcBadge :variant="statutVariant(rdv.statut)" dot>
                                                {{ rdv.statut ?? '—' }}
                                            </KcBadge>
                                        </td>
                                    </tr>
                                </KcTable>
                            </div>

                            <!-- Version carte : mobile -->
                            <div class="space-y-3 md:hidden">
                                <article
                                    v-for="rdv in rendezVous"
                                    :key="rdv.id"
                                    class="rounded-lg border border-kc-border bg-kc-surface p-4"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <p class="text-sm font-bold text-kc-text">{{ rdv.client }}</p>
                                        <KcBadge :variant="statutVariant(rdv.statut)" dot>
                                            {{ rdv.statut ?? '—' }}
                                        </KcBadge>
                                    </div>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-subtle">{{ rdv.service }}</p>
                                    <p class="mt-1 text-sm text-kc-text-muted">{{ rdv.heure ?? '—' }}</p>
                                </article>
                            </div>
                        </template>

                        <KcEmptyState
                            v-else
                            :title="t('pages.prestataire.dashboard.upcoming.empty_title')"
                            :description="t('pages.prestataire.dashboard.upcoming.empty_description')"
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.planning')" variant="primary">
                                    <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.dashboard.upcoming.open_planning') }}
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard
                        :title="t('pages.prestataire.dashboard.services.title')"
                        :subtitle="t('pages.prestataire.dashboard.services.subtitle')"
                    >
                        <ul v-if="prestations.length" class="space-y-3">
                            <li
                                v-for="service in prestations"
                                :key="service.nom"
                                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-kc-border p-4"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-kc-text">{{ service.nom }}</p>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-subtle">{{ service.type }}</p>
                                </div>
                                <span class="text-sm font-black text-kc-text">{{ service.prix }}</span>
                            </li>
                        </ul>

                        <KcEmptyState
                            v-else
                            :title="t('pages.prestataire.dashboard.services.empty_title')"
                            :description="t('pages.prestataire.dashboard.services.empty_description')"
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.services')" variant="primary">
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.dashboard.services.add') }}
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
