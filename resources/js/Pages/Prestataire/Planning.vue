<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CalendarClock, Check, Clock3 } from 'lucide-vue-next';

const props = defineProps({ days: Array });
const page = usePage();
const form = useForm({
    horaires: props.days.map((day) => ({
        numero: day.numero,
        jour: day.jour,
        ouvert: day.ouvert,
        heure_debut: day.heure_debut,
        heure_fin: day.heure_fin,
    })),
});

function saveSchedule() {
    form.patch(route('prestataire.planning.update'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Mes horaires" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <CalendarClock class="h-5 w-5 text-rose-700" aria-hidden="true" />
                    <h2 class="text-xl font-semibold leading-tight text-stone-900">Mes horaires d’ouverture</h2>
                </div>
                <Link :href="route('prestataire.dashboard')" class="text-sm font-semibold text-stone-600 underline underline-offset-4 hover:text-rose-700">Retour au tableau de bord</Link>
            </div>
        </template>

        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="mb-6 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <div class="mb-6 flex items-start gap-3 border-l-2 border-amber-400 bg-amber-50/70 px-4 py-3 text-sm leading-6 text-stone-700">
                <Clock3 class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" aria-hidden="true" />
                <p>Définissez vos plages de disponibilité. Les jours fermés ne seront pas proposés aux clients.</p>
            </div>

            <form @submit.prevent="saveSchedule">
                <div class="divide-y divide-stone-200 border-y border-stone-200 bg-white">
                    <div v-for="(day, index) in form.horaires" :key="day.numero" class="grid gap-4 px-4 py-5 sm:grid-cols-[9rem_1fr] sm:items-center sm:px-5">
                        <label class="inline-flex items-center gap-3 font-semibold text-stone-900">
                            <input v-model="day.ouvert" type="checkbox" class="h-4 w-4 rounded border-stone-300 text-rose-700 focus:ring-rose-600" />
                            {{ day.jour }}
                        </label>
                        <div v-if="day.ouvert" class="flex flex-wrap items-center gap-3">
                            <input v-model="day.heure_debut" type="time" required class="rounded-lg border-stone-300 text-sm text-stone-900 focus:border-rose-500 focus:ring-rose-500" :aria-label="`Ouverture ${day.jour}`" />
                            <span class="text-stone-400">à</span>
                            <input v-model="day.heure_fin" type="time" required class="rounded-lg border-stone-300 text-sm text-stone-900 focus:border-rose-500 focus:ring-rose-500" :aria-label="`Fermeture ${day.jour}`" />
                            <p v-if="form.errors[`horaires.${index}.heure_debut`] || form.errors[`horaires.${index}.heure_fin`]" class="basis-full text-sm text-rose-700">{{ form.errors[`horaires.${index}.heure_debut`] || form.errors[`horaires.${index}.heure_fin`] }}</p>
                        </div>
                        <p v-else class="text-sm text-stone-500">Fermé</p>
                    </div>
                </div>

                <p v-if="form.errors.horaires" class="mt-3 text-sm text-rose-700">{{ form.errors.horaires }}</p>
                <div class="mt-6 flex justify-end">
                    <button type="submit" :disabled="form.processing" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-stone-900 px-5 py-3 text-sm font-semibold text-white hover:bg-stone-700 disabled:cursor-not-allowed disabled:opacity-50">
                        <Check class="h-4 w-4" aria-hidden="true" />
                        {{ form.processing ? 'Enregistrement…' : 'Enregistrer mes horaires' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
