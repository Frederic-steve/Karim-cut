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

const props = defineProps({
    employe: Object,
    stats: Object,
    rendezVous: Array,
    termines: Array,
});

const actionEnCours = ref(null);

const rendezVous = computed(() => props.rendezVous ?? []);
const termines = computed(() => props.termines ?? []);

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
        return 'Confirmer';
    }

    if (statut === 'terminee') {
        return 'Terminer';
    }

    if (statut === 'no_show') {
        return 'Absence';
    }

    return 'Mettre à jour';
}

function statutVariant(statut) {
    if (statut === 'confirmee') {
        return 'emerald';
    }

    if (statut === 'en_attente') {
        return 'amber';
    }

    if (statut === 'terminee') {
        return 'stone';
    }

    return 'rose';
}
</script>

<template>
    <Head title="Mon agenda" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace employé"
                :title="`Bonjour ${props.employe.nom}`"
                :subtitle="props.employe.salon ? `Vos rendez-vous chez ${props.employe.salon}.` : 'Vos rendez-vous du jour et à venir.'"
            >
                <template #actions>
                    <KcButton :href="route('employe.commandes')" variant="outline">
                        Toutes mes réservations
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="grid gap-5 sm:grid-cols-3">
                    <KcStat label="Rendez-vous aujourd’hui" :value="props.stats.aujourdhui" tone="brand">
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Rendez-vous à 7 jours" :value="props.stats.semaine" tone="neutral">
                        <template #icon>
                            <Clock class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="En attente de confirmation" :value="props.stats.en_attente" tone="warning">
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </div>

                <section>
                    <h2 class="text-lg font-black leading-tight text-kc-text">Mes prochains rendez-vous</h2>

                    <template v-if="rendezVous.length">
                        <div class="mt-4 grid gap-4 lg:grid-cols-2">
                            <KcCard v-for="commande in rendezVous" :key="commande.id">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="kc-eyebrow">{{ commande.service }}</p>
                                        <h3 class="mt-1 font-display text-lg font-black leading-tight text-kc-text">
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
                                        <template v-else>Au salon</template>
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
                        title="Aucun rendez-vous à venir"
                        description="Les réservations qui vous sont confiées apparaîtront ici."
                    >
                        <template #icon>
                            <CalendarDays class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section v-if="termines.length">
                    <h2 class="text-lg font-black leading-tight text-kc-text">Prestations récentes</h2>

                    <ul class="mt-4 divide-y divide-kc-border rounded-lg border border-kc-border bg-kc-surface shadow-card">
                        <li
                            v-for="commande in termines"
                            :key="commande.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                        >
                            <div>
                                <p class="text-sm font-black text-kc-text">{{ commande.client }}</p>
                                <p class="text-xs text-kc-text-subtle">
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
    </AuthenticatedLayout>
</template>
