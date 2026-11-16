<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Check, MessageCircle, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    commandes: Array,
});

const page = usePage();
const busyId = ref(null);

function updateStatus(commande, statut) {
    busyId.value = commande.id;
    router.patch(route('prestataire.commandes.update', commande.id), { statut }, {
        preserveScroll: true,
        onFinish: () => { busyId.value = null; },
    });
}
</script>

<template>
    <Head title="Commandes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Commandes reçues</h2>
                <Link :href="route('prestataire.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="mb-6 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <div v-if="props.commandes.length" class="divide-y divide-stone-200 border-y border-stone-200 bg-white">
                    <div v-for="commande in props.commandes" :key="commande.id" class="flex flex-col gap-4 py-5 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="font-bold text-stone-900">{{ commande.id }} • {{ commande.client }}</p>
                            <p class="text-sm text-stone-500">{{ commande.service }} · {{ commande.date }} · {{ commande.lieu === 'domicile' ? 'À domicile' : 'Au salon' }}</p>
                            <p v-if="commande.adresse" class="mt-1 text-sm text-stone-700">Adresse : {{ commande.adresse }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-bold text-stone-900">{{ commande.montant }}</span>
                            <span class="rounded-full px-2 py-1 text-xs font-medium" :class="commande.statut === 'confirmee' ? 'bg-emerald-100 text-emerald-800' : commande.statut === 'annulee' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800'">{{ commande.statut === 'confirmee' ? 'Confirmée' : commande.statut === 'annulee' ? 'Refusée' : 'En attente' }}</span>
                            <Link :href="route('prestataire.messagerie.show', commande.id)" :title="`Écrire à ${commande.client}`" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700"><MessageCircle class="h-4 w-4" aria-hidden="true" /></Link>
                            <template v-if="commande.modifiable">
                                <button type="button" title="Confirmer la réservation" :disabled="busyId === commande.id" class="rounded-lg bg-emerald-700 p-2 text-white hover:bg-emerald-800 disabled:opacity-50" @click="updateStatus(commande, 'confirmee')"><Check class="h-4 w-4" aria-hidden="true" /></button>
                                <button type="button" title="Refuser la réservation" :disabled="busyId === commande.id" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700 disabled:opacity-50" @click="updateStatus(commande, 'annulee')"><X class="h-4 w-4" aria-hidden="true" /></button>
                            </template>
                        </div>
                    </div>
            </div>
            <p v-else class="border-b border-stone-200 py-12 text-center text-sm text-stone-500">Aucune réservation reçue pour le moment.</p>
        </div>
    </AuthenticatedLayout>
</template>
