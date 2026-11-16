<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { formatCurrency } from '@/utils/currency';
import { computed } from 'vue';

const props = defineProps({
    prestataire: Object,
    services: Array,
});

const form = useForm({
    service_id: '',
    date_rendez_vous: '',
    frais_deplacement: 0,
    adresse_rendez_vous: '',
});

const selectedService = computed(() => props.services.find((service) => String(service.id) === String(form.service_id)) ?? null);

const setService = (service) => {
    form.service_id = service.id;
    form.adresse_rendez_vous = '';
    form.frais_deplacement = 0;
};

const submit = () => {
    form.post(route('client.prestataire.reserver.store', props.prestataire.id));
};
</script>

<template>
    <Head title="Réserver" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Réserver chez {{ props.prestataire.nom }}</h2>
                <Link :href="route('client.prestataire.show', props.prestataire.id)" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[0.9fr_1.1fr]">
                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">Choisir une prestation</h3>
                    <div class="mt-5 space-y-3">
                        <button
                            v-for="service in props.services"
                            :key="service.id"
                            type="button"
                            @click="setService(service)"
                            class="w-full border p-4 text-left transition hover:border-rose-300"
                            :class="String(form.service_id) === String(service.id) ? 'border-rose-500 bg-rose-50' : 'border-stone-200 bg-white'"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-stone-900">{{ service.nom }}</span>
                                <span class="font-bold text-stone-900">{{ formatCurrency(service.prix) }}</span>
                            </div>
                            <p class="mt-1 text-sm capitalize text-stone-500">{{ service.duree }} min · {{ service.type === 'domicile' ? 'À domicile' : 'Au salon' }}</p>
                        </button>
                    </div>
                    <p v-if="form.errors.service_id" class="mt-3 text-sm text-rose-700">{{ form.errors.service_id }}</p>
                    <p v-if="!props.services.length" class="mt-4 text-sm text-stone-500">Aucune prestation disponible pour le moment.</p>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <form @submit.prevent="submit" class="space-y-5">
                        <div>
                            <label for="date_rendez_vous" class="mb-2 block text-sm font-medium text-stone-700">Date du rendez-vous</label>
                            <input id="date_rendez_vous" v-model="form.date_rendez_vous" name="date_rendez_vous" type="date" required class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-700 outline-none focus:border-rose-500 focus:ring-rose-500" />
                            <p v-if="form.errors.date_rendez_vous" class="mt-1 text-sm text-rose-700">{{ form.errors.date_rendez_vous }}</p>
                        </div>

                        <div v-if="selectedService?.type === 'domicile'" class="space-y-4">
                            <div>
                                <label for="adresse_rendez_vous" class="mb-2 block text-sm font-medium text-stone-700">Adresse du rendez-vous</label>
                                <textarea id="adresse_rendez_vous" v-model="form.adresse_rendez_vous" name="adresse_rendez_vous" rows="3" required maxlength="500" placeholder="Quartier, rue, repère…" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-700 outline-none focus:border-rose-500 focus:ring-rose-500"></textarea>
                                <p v-if="form.errors.adresse_rendez_vous" class="mt-1 text-sm text-rose-700">{{ form.errors.adresse_rendez_vous }}</p>
                            </div>
                            <div>
                                <label for="frais_deplacement" class="mb-2 block text-sm font-medium text-stone-700">Frais de déplacement (FCFA)</label>
                                <input id="frais_deplacement" v-model.number="form.frais_deplacement" name="frais_deplacement" type="number" min="0" step="1" class="w-full rounded-xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-700 outline-none focus:border-rose-500 focus:ring-rose-500" />
                                <p v-if="form.errors.frais_deplacement" class="mt-1 text-sm text-rose-700">{{ form.errors.frais_deplacement }}</p>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4">
                            <p class="text-sm text-stone-500">Total estimé</p>
                            <p class="mt-2 text-2xl font-black text-stone-900">{{ formatCurrency(Number(selectedService?.prix || 0) + Number(form.frais_deplacement || 0)) }}</p>
                            <p v-if="selectedService" class="mt-1 text-xs capitalize text-stone-500">Prestation {{ selectedService.type === 'domicile' ? 'à domicile' : 'au salon' }}</p>
                        </div>

                        <button type="submit" :disabled="form.processing || !form.service_id || !form.date_rendez_vous || (selectedService?.type === 'domicile' && !form.adresse_rendez_vous)" class="w-full rounded-xl bg-stone-900 px-4 py-3 text-sm font-semibold text-white transition hover:bg-stone-700 disabled:cursor-not-allowed disabled:opacity-50">{{ form.processing ? 'Envoi de la demande…' : 'Demander la réservation' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
