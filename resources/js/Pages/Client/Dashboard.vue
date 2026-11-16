<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    stats: Array,
    commandes: Array,
    prestataires: Array,
});
</script>

<template>
    <Head title="Mon espace client" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Bonjour, votre espace client</h2>
                <div class="flex flex-wrap gap-2">
                    <Link :href="route('client.recherche')" class="rounded-full bg-stone-900 px-3 py-1.5 text-sm font-medium text-white">Rechercher</Link>
                    <Link :href="route('client.commandes')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Mes commandes</Link>
                    <Link :href="route('client.messagerie')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Messagerie</Link>
                    <Link :href="route('client.avis')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Mes avis</Link>
                    <Link :href="route('client.paiements')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Paiements</Link>
                    <Link :href="route('client.notifications')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Notifications</Link>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-6 md:grid-cols-3">
                <div v-for="item in props.stats" :key="item.label" class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <p class="text-sm uppercase tracking-[0.22em] text-stone-500">{{ item.label }}</p>
                    <p class="mt-4 text-3xl font-black text-stone-900">{{ item.value }}</p>
                </div>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-stone-900">Notifications récentes</h3>
                        <Link :href="route('client.notifications')" class="text-sm font-medium text-rose-600">Voir tout</Link>
                    </div>
                    <div class="mt-5 space-y-3">
                        <div v-if="props.notifications && props.notifications.length" v-for="notification in props.notifications" :key="notification.id" class="rounded-2xl bg-stone-50 p-4">
                            <p class="font-semibold text-stone-900">{{ notification.title }}</p>
                            <p class="mt-1 text-sm text-stone-600">{{ notification.message }}</p>
                            <p class="mt-2 text-xs text-stone-500">{{ notification.created_at }}</p>
                        </div>
                        <p v-else class="text-sm text-stone-500">Aucune notification pour le moment.</p>
                    </div>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-bold text-stone-900">Mes prochaines réservations</h3>
                        <Link :href="route('client.commandes')" class="text-sm font-medium text-rose-600">Voir tout</Link>
                    </div>
                    <div class="mt-5 space-y-4">
                        <div v-for="commande in props.commandes" :key="commande.id" class="rounded-2xl border border-stone-200 p-4">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-stone-900">{{ commande.prestataire }}</p>
                                <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-700">{{ commande.statut }}</span>
                            </div>
                            <p class="mt-2 text-sm text-stone-600">{{ commande.service }} • {{ commande.date }}</p>
                            <p class="mt-2 text-sm font-bold text-stone-900">{{ commande.montant }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">Prestataires recommandés</h3>
                    <div class="mt-5 space-y-4">
                        <div v-for="prestataire in props.prestataires" :key="prestataire.id" class="rounded-2xl border border-stone-200 p-4">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-stone-900">{{ prestataire.nom }}</p>
                                <span class="text-sm font-medium text-amber-500">★ {{ prestataire.note }}</span>
                            </div>
                            <p class="mt-2 text-sm text-stone-500">{{ prestataire.ville }}</p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span v-for="service in prestataire.services" :key="service.nom" class="rounded-full bg-stone-100 px-2 py-1 text-xs text-stone-600">{{ service.nom }}</span>
                            </div>
                            <div class="mt-4">
                                <Link :href="route('client.prestataire.show', prestataire.id)" class="text-sm font-medium text-rose-600">Voir le profil</Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
