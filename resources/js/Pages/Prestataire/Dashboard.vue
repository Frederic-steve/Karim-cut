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
                :title="t('pages.prestataire.dashboard.title')"
                :subtitle="t('pages.prestataire.dashboard.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.services')" variant="primary">
                        <Scissors class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.action_services') }}
                    </KcButton>
                    <KcButton :href="route('prestataire.planning')" variant="outline">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.prestataire.dashboard.action_planning') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div>
            <div>
                <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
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

                <div class="mt-6 grid items-start gap-6 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
                    <KcCard
                        :title="t('pages.prestataire.dashboard.upcoming.title')"
                        :subtitle="t('pages.prestataire.dashboard.upcoming.subtitle')"
                    >
                        <template v-if="rendezVous.length">
                            <!-- Version tableau : à partir de md -->
                            <div class="hidden md:block">
                                <KcTable :caption="t('pages.prestataire.dashboard.upcoming.caption')">
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-4 py-3 whitespace-nowrap text-sm font-medium text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.client') }}</th>
                                            <th scope="col" class="px-4 py-3 whitespace-nowrap text-sm font-medium text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.service') }}</th>
                                            <th scope="col" class="px-4 py-3 whitespace-nowrap text-sm font-medium text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.appointment') }}</th>
                                            <th scope="col" class="px-4 py-3 whitespace-nowrap text-sm font-medium text-kc-text-subtle">{{ t('pages.prestataire.dashboard.columns.status') }}</th>
                                        </tr>
                                    </template>

                                    <tr v-for="rdv in rendezVous" :key="rdv.id" class="align-top">
                                        <td class="px-4 py-4 text-sm font-semibold text-kc-text">{{ rdv.client }}</td>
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
                            <div class="divide-y divide-kc-border md:hidden">
                                <article
                                    v-for="rdv in rendezVous"
                                    :key="rdv.id"
                                    class="py-4 first:pt-0 last:pb-0"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <p class="text-sm font-semibold text-kc-text">{{ rdv.client }}</p>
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
                        <ul v-if="prestations.length" class="divide-y divide-kc-border">
                            <li
                                v-for="service in prestations"
                                :key="service.nom"
                                class="flex items-baseline justify-between gap-4 py-3 first:pt-0 last:pb-0"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-kc-text">{{ service.nom }}</p>
                                    <p class="text-sm text-kc-text-subtle">{{ service.type }}</p>
                                </div>
                                <span class="tabular shrink-0 text-sm font-semibold text-kc-text">{{ service.prix }}</span>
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
