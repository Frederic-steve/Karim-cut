<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarClock, CalendarDays, Check, Clock } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { t } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSwitch from '@/Components/KcSwitch.vue';
import KcTabs from '@/Components/KcTabs.vue';

const props = defineProps({
    days: Array,
    /** Agenda des sept prochains jours, fourni par le serveur. */
    agenda: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    horaires: props.days.map((day) => ({
        numero: day.numero,
        jour: day.jour,
        ouvert: day.ouvert,
        heure_debut: day.heure_debut,
        heure_fin: day.heure_fin,
    })),
});

/** Onglet actif : les horaires ou l'agenda. */
const onglet = ref('horaires');

/**
 * L'avertissement « aucun jour ouvert » ne s'affiche que si le
 * professionnel n'a declare aucune journee d'ouverture.
 */
const aucunJourOuvert = computed(() => form.horaires.every((day) => !day.ouvert));

const nbJoursOuverts = computed(() => form.horaires.filter((day) => day.ouvert).length);

/** Nombre de rendez-vous de la semaine : badge de l'onglet agenda. */
const nbRendezVous = computed(() =>
    props.agenda.reduce((total, day) => total + day.rendez_vous.length, 0),
);

/** Seuls les jours qui portent au moins un rendez-vous sont detailles. */
const joursAvecRendezVous = computed(() =>
    props.agenda.filter((day) => day.rendez_vous.length > 0),
);

const tabs = computed(() => [
    { value: 'horaires', label: t('pages.prestataire.planning.tab_hours') },
    { value: 'agenda', label: t('pages.prestataire.planning.tab_agenda'), count: nbRendezVous.value },
]);

/**
 * Lieu de realisation de la prestation, traduit a la lecture.
 */
function lieuLabel(lieu) {
    return lieu === 'domicile' ? t('libelles.a_domicile') : t('libelles.au_salon');
}

function saveSchedule() {
    form.patch(route('prestataire.planning.update'), {
        preserveScroll: true,
        onSuccess: () => {
            // Le message de confirmation est affiche par le toaster (middleware flash).
        },
        onError: () => {
            // Les erreurs de validation restent visibles sous chaque creneau.
        },
    });
}
</script>

<template>
    <Head :title="t('pages.prestataire.planning.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.planning.eyebrow')"
                :title="t('pages.prestataire.planning.title')"
                :subtitle="t('pages.prestataire.planning.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        {{ t('pages.prestataire.common.back_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcTabs v-model="onglet" :tabs="tabs">
                    <template #default="{ active }">
                        <!-- Horaires d'ouverture : le formulaire existant. -->
                        <div v-if="active === 'horaires'">
                            <div class="space-y-6">
                                <KcAlert variant="warning" :title="t('pages.prestataire.planning.availability.title')">
                                    {{ t('pages.prestataire.planning.availability.message') }}
                                </KcAlert>

                                <KcAlert
                                    v-if="aucunJourOuvert"
                                    variant="error"
                                    :title="t('pages.prestataire.planning.closed_days.title')"
                                >
                                    {{ t('pages.prestataire.planning.closed_days.message') }}
                                </KcAlert>
                            </div>

                            <form class="mt-8" @submit.prevent="saveSchedule">
                                <KcCard
                                    :title="t('pages.prestataire.planning.days_title')"
                                    :subtitle="t('pages.prestataire.planning.days_subtitle', { count: nbJoursOuverts })"
                                >
                                    <div class="divide-y divide-kc-border">
                                        <div
                                            v-for="(day, index) in form.horaires"
                                            :key="day.numero"
                                            class="grid gap-4 py-5 sm:grid-cols-[9rem_1fr] sm:items-center"
                                        >
                                            <KcSwitch
                                                v-model="day.ouvert"
                                                :id="`journee-${day.numero}`"
                                                :label="day.jour"
                                            />

                                            <div v-if="day.ouvert" class="flex flex-wrap items-center gap-3">
                                                <!--
                                                    Les deux creneaux sont des champs compacts places sur une
                                                    meme ligne : le composant partage est encapsule dans une
                                                    largeur fixe, son libelle visuel restant reserve aux
                                                    lecteurs d'ecran via `aria-label`.
                                                -->
                                                <div class="w-36">
                                                    <KcInput
                                                        :id="`ouverture-${day.numero}`"
                                                        v-model="day.heure_debut"
                                                        type="time"
                                                        required
                                                        :aria-label="t('pages.prestataire.planning.opening_label', { jour: day.jour })"
                                                    />
                                                </div>
                                                <span class="text-sm text-kc-text-subtle">{{ t('date.at') }}</span>
                                                <div class="w-36">
                                                    <KcInput
                                                        :id="`fermeture-${day.numero}`"
                                                        v-model="day.heure_fin"
                                                        type="time"
                                                        required
                                                        :aria-label="t('pages.prestataire.planning.closing_label', { jour: day.jour })"
                                                    />
                                                </div>
                                                <p
                                                    v-if="form.errors[`horaires.${index}.heure_debut`] || form.errors[`horaires.${index}.heure_fin`]"
                                                    class="basis-full text-sm text-kc-accent"
                                                >
                                                    {{ form.errors[`horaires.${index}.heure_debut`] || form.errors[`horaires.${index}.heure_fin`] }}
                                                </p>
                                            </div>

                                            <p v-else class="inline-flex items-center gap-2 text-sm text-kc-text-subtle">
                                                <Clock class="h-4 w-4" aria-hidden="true" />
                                                <span>{{ t('pages.prestataire.planning.closed') }}</span>
                                            </p>
                                        </div>
                                    </div>
                                </KcCard>

                                <p v-if="form.errors.horaires" class="mt-3 text-sm text-kc-danger">{{ form.errors.horaires }}</p>

                                <div class="mt-6 flex justify-end">
                                    <KcButton type="submit" variant="primary" size="lg" :loading="form.processing" :disabled="form.processing">
                                        <Check v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                                        {{ form.processing ? t('pages.prestataire.common.saving') : t('pages.prestataire.planning.save') }}
                                    </KcButton>
                                </div>
                            </form>
                        </div>

                        <!-- Agenda : les rendez-vous reels des sept prochains jours. -->
                        <div v-else>
                            <KcCard
                                :title="t('pages.prestataire.planning.agenda.title')"
                                :subtitle="t('pages.prestataire.planning.agenda.subtitle')"
                            >
                                <template #footer>
                                    <KcButton :href="route('prestataire.commandes')" variant="outline" size="sm">
                                        {{ t('pages.prestataire.planning.agenda.link_commandes') }}
                                    </KcButton>
                                </template>

                                <KcEmptyState
                                    v-if="joursAvecRendezVous.length === 0"
                                    :title="t('pages.prestataire.planning.agenda.empty_title')"
                                    :description="t('pages.prestataire.planning.agenda.empty_description')"
                                >
                                    <template #icon>
                                        <CalendarDays class="h-6 w-6" aria-hidden="true" />
                                    </template>
                                </KcEmptyState>

                                <div v-else class="grid gap-4 md:grid-cols-2">
                                    <article
                                        v-for="day in joursAvecRendezVous"
                                        :key="day.date"
                                        class="rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-sm font-black text-kc-text">{{ day.jour }}</p>
                                                <p class="text-xs text-kc-text-muted">{{ day.date_libelle }}</p>
                                            </div>
                                            <KcBadge v-if="day.aujourdhui" variant="dark">
                                                {{ t('pages.prestataire.planning.agenda.today') }}
                                            </KcBadge>
                                        </div>

                                        <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-kc-text-subtle">
                                            <CalendarClock class="h-3.5 w-3.5" aria-hidden="true" />
                                            <template v-if="day.ouvert">
                                                {{ t('pages.prestataire.planning.agenda.open_from', { debut: day.heure_debut, fin: day.heure_fin }) }}
                                            </template>
                                            <template v-else>
                                                {{ t('pages.prestataire.planning.agenda.closed_day') }}
                                            </template>
                                        </p>

                                        <ul class="mt-3 space-y-2">
                                            <li
                                                v-for="rendezVous in day.rendez_vous"
                                                :key="rendezVous.id"
                                                class="flex items-start justify-between gap-3 rounded-lg border border-kc-border bg-kc-surface px-3 py-2"
                                            >
                                                <div class="min-w-0">
                                                    <p class="text-sm font-black text-kc-text">{{ rendezVous.heure }}</p>
                                                    <p class="truncate text-sm font-bold text-kc-text-body">{{ rendezVous.client }}</p>
                                                    <p class="text-xs text-kc-text-muted">
                                                        {{ rendezVous.service }} · {{ lieuLabel(rendezVous.lieu) }}
                                                    </p>
                                                </div>
                                                <KcBadge :variant="statutVariant(rendezVous.statut)">
                                                    {{ statutLabel(rendezVous.statut) }}
                                                </KcBadge>
                                            </li>
                                        </ul>
                                    </article>
                                </div>
                            </KcCard>
                        </div>
                    </template>
                </KcTabs>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
