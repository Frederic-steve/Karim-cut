<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    prestataires: Array,
});
</script>

<template>
    <Head title="Prestataires" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Prestataires</h2>
                <Link :href="route('admin.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="grid gap-4 md:grid-cols-3">
                    <div v-for="prestataire in props.prestataires" :key="prestataire.nom" class="rounded-2xl border border-stone-200 p-4">
                        <div class="flex items-center justify-between">
                            <p class="font-bold text-stone-900">{{ prestataire.nom }}</p>
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-700">{{ prestataire.statut }}</span>
                        </div>
                        <p class="mt-3 text-sm text-stone-500">{{ prestataire.ville }} • {{ prestataire.type }}</p>
                        <div class="mt-4 flex items-center justify-between text-sm text-stone-600">
                            <span>Note</span>
                            <span class="font-bold text-stone-900">4.8</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
