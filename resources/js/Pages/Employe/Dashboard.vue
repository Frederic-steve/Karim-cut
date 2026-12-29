<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle2, Clock, MapPin, UserX } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcStat from '@/Components/KcStat.vue';
import { t } from '@/utils/i18n';
import { statutVariant } from '@/utils/statut';

const props = defineProps({
    employe: Object,
    stats: Object,
    rendezVous: Array,
    termines: Array,
});

const actionEnCours = ref(null);

const rendezVous = computed(() => props.rendezVous ?? []);
const termines = computed(() => props.termines ?? []);

const greeting = computed(() => t('pages.employe.dashboard.greeting', { name: props.employe.nom }));

const subtitle = computed(() => (props.employe.salon
    ? t('pages.employe.dashboard.subtitle_salon', { name: props.employe.salon })
    : t('pages.employe.dashboard.subtitle')));

/**
 * Met a jour le statut d'une reservation confiee.
 *
 * Le serveur reste seul juge des transitions autorisees : la liste des
 * actions proposees provient de la commande elle-meme.
 */
function changerStatut(commande, statut) {
    if (actionEnCours.value !== null) {
        return;
    }

    actionEnCours.value = `${commande.id}-${statut}`;

    router.patch(
        route('employe.commandes.update', commande.id),
        { statut },
        {
            preserveScroll: true,
            onFinish: () => {
                actionEnCours.value = null;
            },
        }
    );
}

function libelleAction(statut) {
    if (statut === 'confirmee') {
        return t('pages.employe.actions.confirm');
    }

    if (statut === 'terminee') {
        return t('pages.employe.actions.complete');
    }

    if (statut === 'no_show') {
        return t('pages.employe.actions.no_show');
    }

    return t('pages.employe.actions.update');
}
</script>

<template>
    <Head :title="t('pages.employe.dashboard.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="greeting"
                :subtitle="subtitle"
            >
                <template #actions>
                    <KcButton :href="route('employe.commandes')" variant="outline">
                        {{ t('pages.employe.dashboard.all_bookings') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div>
            <div class="space-y-8">
                <div class="grid grid-cols-3 gap-3 sm:gap-4">
                    <KcStat :label="t('pages.employe.dashboard.stats_today')" :value="props.stats.aujourdhui" tone="brand">
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.employe.dashboard.stats_week')" :value="props.stats.semaine" tone="neutral">
                        <template #icon>
                            <Clock class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.employe.dashboard.stats_pending')" :value="props.stats.en_attente" tone="warning">
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </div>

                <div class="grid grid-cols-1 items-start gap-8 xl:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
                <section>
                    <h2 class="text-lg font-semibold leading-tight text-kc-text">
                        {{ t('pages.employe.dashboard.next_appointments') }}
                    </h2>

                    <template v-if="rendezVous.length">
                        <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-1">
                            <KcCard v-for="commande in rendezVous" :key="commande.id">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="kc-eyebrow">{{ commande.service }}</p>
                                        <h3 class="mt-1 font-display text-lg font-semibold leading-tight text-kc-text">
                                            {{ commande.client }}
                                        </h3>
                                    </div>

                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ commande.statut_libelle }}
                                    </KcBadge>
                                </div>

                                <div class="mt-3 space-y-1.5 text-sm text-kc-text-muted">
                                    <p class="inline-flex items-center gap-2">
                                        <CalendarDays class="h-4 w-4" aria-hidden="true" />
                                        {{ commande.date_heure }}
                                    </p>
                                    <p class="inline-flex items-center gap-2">
                                        <MapPin class="h-4 w-4" aria-hidden="true" />
                                        <template v-if="commande.lieu === 'domicile'">{{ commande.adresse }}</template>
                                        <template v-else>{{ t('pages.employe.dashboard.at_salon') }}</template>
                                    </p>
                                </div>

                                <div v-if="commande.actions.length" class="mt-4 flex flex-wrap gap-2 border-t border-kc-border pt-4">
                                    <KcButton
                                        v-for="action in commande.actions"
                                        :key="action"
                                        :variant="action === 'terminee' ? 'primary' : 'outline'"
                                        size="sm"
                                        :loading="actionEnCours === `${commande.id}-${action}`"
                                        :disabled="actionEnCours !== null"
                                        @click="changerStatut(commande, action)"
                                    >
                                        <CheckCircle2 v-if="action === 'confirmee'" class="h-4 w-4" aria-hidden="true" />
                                        <UserX v-else-if="action === 'no_show'" class="h-4 w-4" aria-hidden="true" />
                                        {{ libelleAction(action) }}
                                    </KcButton>
                                </div>
                            </KcCard>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        class="mt-4"
                        :title="t('pages.employe.dashboard.empty_title')"
                        :description="t('pages.employe.dashboard.empty_description')"
                    >
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section v-if="termines.length">
                    <h2 class="text-lg font-semibold leading-tight text-kc-text">
                        {{ t('pages.employe.dashboard.recent_services') }}
                    </h2>

                    <ul class="mt-4 divide-y divide-kc-border rounded-xl border border-kc-border bg-kc-surface">
                        <li
                            v-for="commande in termines"
                            :key="commande.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                        >
                            <div>
                                <p class="text-sm font-semibold text-kc-text">{{ commande.client }}</p>
                                <p class="text-sm text-kc-text-subtle">
                                    {{ commande.service }} · {{ commande.date_heure }}
                                </p>
                            </div>

                            <KcBadge :variant="statutVariant(commande.statut)">
                                {{ commande.statut_libelle }}
                            </KcBadge>
                        </li>
                    </ul>
                </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
