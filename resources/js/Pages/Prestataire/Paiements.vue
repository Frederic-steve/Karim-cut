<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: Array,
    paiements: Array,
});
</script>

<template>
    <Head title="Paiements" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Paiements et revenus</h2>
                <Link :href="route('prestataire.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-3">
                <div v-for="item in props.stats" :key="item.label" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <p class="text-sm uppercase tracking-[0.22em] text-stone-500">{{ item.label }}</p>
                    <p class="mt-4 text-3xl font-black text-stone-900">{{ item.value }}</p>
                </div>
            </div>

            <div class="mt-10 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div v-if="props.paiements && props.paiements.length" class="space-y-4">
                    <div v-for="paiement in props.paiements" :key="paiement.id" class="flex flex-col gap-3 rounded-2xl border border-stone-200 p-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-bold text-stone-900">{{ paiement.client }}</p>
                            <p class="text-sm text-stone-500">{{ paiement.service }} • {{ paiement.date }}</p>
                        </div>
                        <div class="text-left md:text-right">
                            <p class="font-bold text-stone-900">Montant: {{ paiement.montant }}</p>
                            <p class="text-sm text-emerald-600">Net: {{ paiement.net }}</p>
                            <span class="mt-2 inline-flex rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-700">{{ paiement.statut }}</span>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-stone-500">Aucun paiement reçu pour le moment.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
