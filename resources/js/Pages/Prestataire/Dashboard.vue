<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: Array,
    upcoming: Array,
    services: Array,
});
</script>

<template>
    <Head title="Prestataire Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-stone-900">Espace prestataire</h2>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-3">
                <div v-for="item in props.stats" :key="item.label" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <p class="text-sm uppercase tracking-[0.22em] text-stone-500">{{ item.label }}</p>
                    <p class="mt-4 text-3xl font-black text-stone-900">{{ item.value }}</p>
                    <p class="mt-2 text-sm text-stone-500">{{ item.trend }}</p>
                </div>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">Prochains rendez-vous</h3>
                    <div class="mt-5 space-y-4">
                        <div v-for="appointment in props.upcoming" :key="appointment.client + appointment.heure" class="flex items-center justify-between rounded-2xl border border-stone-200 p-3">
                            <div>
                                <p class="font-semibold text-stone-900">{{ appointment.client }}</p>
                                <p class="text-sm text-stone-500">{{ appointment.service }} • {{ appointment.heure }}</p>
                            </div>
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-700">{{ appointment.statut }}</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">Prestations actives</h3>
                    <div class="mt-5 space-y-4">
                        <div v-for="service in props.services" :key="service.nom" class="flex items-center justify-between rounded-2xl border border-stone-200 p-3">
                            <div>
                                <p class="font-semibold text-stone-900">{{ service.nom }}</p>
                                <p class="text-sm text-stone-500">{{ service.type }}</p>
                            </div>
                            <span class="font-bold text-stone-900">{{ service.prix }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
