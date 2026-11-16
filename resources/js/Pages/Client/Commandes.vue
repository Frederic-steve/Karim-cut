<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { MessageCircle } from 'lucide-vue-next';

const props = defineProps({
    commandes: Array,
});
</script>

<template>
    <Head title="Mes commandes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Mes commandes</h2>
                <div class="flex items-center gap-3">
                    <Link :href="route('client.messagerie')" class="text-sm font-semibold text-rose-700">Messagerie</Link>
                    <Link :href="route('client.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="space-y-4">
                    <div v-for="commande in props.commandes" :key="commande.id" class="flex flex-col gap-2 rounded-2xl border border-stone-200 p-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-bold text-stone-900">{{ commande.prestataire }}</p>
                            <p class="text-sm text-stone-500">{{ commande.service }} • {{ commande.date }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="font-bold text-stone-900">{{ commande.montant }}</span>
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-medium text-amber-700">{{ commande.statut }}</span>
                            <Link :href="route('client.messagerie.show', commande.id)" :title="`Écrire à ${commande.prestataire}`" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700"><MessageCircle class="h-4 w-4" aria-hidden="true" /></Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
