<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { BarChart3, CalendarClock, ClipboardList, Scissors, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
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
 */
function statIcon(label) {
    const texte = String(label ?? '').toLowerCase();

    if (texte.includes('rendez-vous') || texte.includes('rendez')) {
        return CalendarClock;
    }

    if (texte.includes('prestation')) {
        return Scissors;
    }

    if (texte.includes('demande')) {
        return ClipboardList;
    }

    if (texte.includes('revenu') || texte.includes('paiement')) {
        return Wallet;
    }

    return BarChart3;
}

function statutVariant(statut) {
    const texte = String(statut ?? '').toLowerCase();

    if (texte.includes('confirm')) {
        return 'emerald';
    }

    if (texte.includes('attente')) {
        return 'amber';
    }

    return 'neutral';
}
</script>

<template>
    <Head title="Tableau de bord prestataire" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace prestataire"
                title="Tableau de bord"
                subtitle="Suivez vos rendez-vous, vos prestations actives et l’activité de votre salon."
            >
                <template #actions>
                    <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                        <Scissors class="h-4 w-4" aria-hidden="true" />
                        Mes prestations
                    </KcButton>
                    <KcButton :href="route('prestataire.planning')" variant="outline" size="lg">
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        Mon planning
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
                    <KcCard title="Prochains rendez-vous" subtitle="Vos prochains rendez-vous clients">
                        <template v-if="rendezVous.length">
                            <!-- Version tableau : à partir de md -->
                            <div class="hidden md:block">
                                <KcTable dense caption="Prochains rendez-vous">
                                    <template #head>
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Client</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestation</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Rendez-vous</th>
                                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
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
                            title="Aucun rendez-vous à venir"
                            description="Dès qu’un client réservera une prestation, le rendez-vous apparaîtra ici."
                        >
                            <template #icon>
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.planning')" variant="primary">
                                    <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                    Ouvrir mon planning
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>

                    <KcCard title="Prestations actives" subtitle="Les services proposés aux clients">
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
                            title="Aucune prestation"
                            description="Ajoutez vos prestations pour qu’elles soient proposées aux clients."
                        >
                            <template #icon>
                                <Scissors class="h-4 w-4" aria-hidden="true" />
                            </template>
                            <template #action>
                                <KcButton :href="route('prestataire.services')" variant="primary">
                                    <Scissors class="h-4 w-4" aria-hidden="true" />
                                    Ajouter une prestation
                                </KcButton>
                            </template>
                        </KcEmptyState>
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
