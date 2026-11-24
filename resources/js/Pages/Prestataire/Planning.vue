<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarClock, Check, Clock } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSwitch from '@/Components/KcSwitch.vue';

const props = defineProps({ days: Array });
const form = useForm({
    horaires: props.days.map((day) => ({
        numero: day.numero,
        jour: day.jour,
        ouvert: day.ouvert,
        heure_debut: day.heure_debut,
        heure_fin: day.heure_fin,
    })),
});

/**
 * L'avertissement « aucun jour ouvert » ne s'affiche que si le
 * professionnel n'a declare aucune journee d'ouverture.
 */
const aucunJourOuvert = computed(() => form.horaires.every((day) => !day.ouvert));

const nbJoursOuverts = computed(() => form.horaires.filter((day) => day.ouvert).length);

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
                                    <label :for="`ouverture-${day.numero}`" class="sr-only">{{ t('pages.prestataire.planning.opening_label', { jour: day.jour }) }}</label>
                                    <input
                                        :id="`ouverture-${day.numero}`"
                                        v-model="day.heure_debut"
                                        type="time"
                                        required
                                        :aria-label="t('pages.prestataire.planning.opening_label', { jour: day.jour })"
                                        class="rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10"
                                    />
                                    <span class="text-sm text-kc-text-subtle">{{ t('date.at') }}</span>
                                    <label :for="`fermeture-${day.numero}`" class="sr-only">{{ t('pages.prestataire.planning.closing_label', { jour: day.jour }) }}</label>
                                    <input
                                        :id="`fermeture-${day.numero}`"
                                        v-model="day.heure_fin"
                                        type="time"
                                        required
                                        :aria-label="t('pages.prestataire.planning.closing_label', { jour: day.jour })"
                                        class="rounded-lg border border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10"
                                    />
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
        </div>
    </AuthenticatedLayout>
</template>
