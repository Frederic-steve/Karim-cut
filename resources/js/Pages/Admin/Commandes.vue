<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    summary: Array,
    commandes: Array,
});
</script>

<template>
    <Head title="Commandes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Commandes</h2>
                <Link :href="route('admin.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <div v-for="item in props.summary" :key="item.label" class="rounded-3xl border border-stone-200 bg-white p-5 shadow-sm">
                    <p class="text-sm uppercase tracking-[0.22em] text-stone-500">{{ item.label }}</p>
                    <p class="mt-3 text-2xl font-black text-stone-900">{{ item.value }}</p>
                </div>
            </div>

            <div class="mt-8 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="space-y-4">
                    <div v-for="commande in props.commandes" :key="commande.id" class="flex flex-col gap-2 rounded-2xl border border-stone-200 p-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-bold text-stone-900">{{ commande.id }} • {{ commande.client }}</p>
                            <p class="text-sm text-stone-500">{{ commande.service }} • {{ commande.prestataire }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-sm text-stone-500">{{ commande.date }}</span>
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-700">{{ commande.statut }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
