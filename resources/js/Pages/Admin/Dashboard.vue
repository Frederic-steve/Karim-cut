<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: Array,
    prestataires: Array,
    recentOrders: Array,
});
</script>

<template>
    <Head title="Admin Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Espace admin</h2>
                <div class="flex gap-2">
                    <Link :href="route('admin.prestataires')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Prestataires</Link>
                    <Link :href="route('admin.commandes')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Commandes</Link>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-3">
                <div v-for="item in props.stats" :key="item.label" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <p class="text-sm uppercase tracking-[0.22em] text-stone-500">{{ item.label }}</p>
                    <p class="mt-4 text-3xl font-black text-stone-900">{{ item.value }}</p>
                    <p class="mt-2 text-sm text-emerald-600">{{ item.trend }}</p>
                </div>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-stone-900">Prestataires à valider</h3>
                        <Link :href="route('admin.prestataires')" class="text-sm font-medium text-rose-600">Voir tout</Link>
                    </div>
                    <div class="mt-5 space-y-4">
                        <div v-for="prestataire in props.prestataires" :key="prestataire.nom" class="flex items-center justify-between rounded-2xl border border-stone-200 p-3">
                            <div>
                                <p class="font-semibold text-stone-900">{{ prestataire.nom }}</p>
                                <p class="text-sm text-stone-500">{{ prestataire.ville }} • {{ prestataire.type || 'Salon' }}</p>
                            </div>
                            <div class="text-right">
                                <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-700">{{ prestataire.statut }}</span>
                                <p class="mt-1 text-sm text-stone-500">Note {{ prestataire.note || '4.8' }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-stone-900">Réservations récentes</h3>
                        <Link :href="route('admin.commandes')" class="text-sm font-medium text-rose-600">Tout voir</Link>
                    </div>
                    <div class="mt-5 space-y-4">
                        <div v-for="order in props.recentOrders" :key="order.client + order.service" class="rounded-2xl border border-stone-200 p-3">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-stone-900">{{ order.client }}</p>
                                <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-medium text-emerald-700">{{ order.statut }}</span>
                            </div>
                            <p class="mt-1 text-sm text-stone-600">{{ order.service }} • {{ order.prestataire }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
