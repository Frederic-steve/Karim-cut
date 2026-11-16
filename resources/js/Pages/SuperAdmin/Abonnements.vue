<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Clock3, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    summary: Object,
    abonnements: Array,
});

const busyId = ref(null);
const page = usePage();

function moderate(subscription, statut) {
    busyId.value = subscription.id;
    router.patch(route('super-admin.abonnements.update', subscription.id), { statut }, {
        preserveScroll: true,
        onFinish: () => { busyId.value = null; },
    });
}
</script>

<template>
    <Head title="Gestion des abonnements" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Abonnements professionnels</h2>
                <Link :href="route('super-admin.dashboard')" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:border-rose-300 hover:text-rose-800">Tableau de bord</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <section class="grid gap-4 sm:grid-cols-3" aria-label="Indicateurs d’abonnement">
                <div class="border border-stone-200 bg-white p-5">
                    <p class="text-sm text-stone-500">Demandes à vérifier</p>
                    <p class="mt-2 text-2xl font-bold text-amber-700">{{ props.summary.pending }}</p>
                </div>
                <div class="border border-stone-200 bg-white p-5">
                    <p class="text-sm text-stone-500">Abonnements actifs</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ props.summary.active }}</p>
                </div>
                <div class="border border-stone-200 bg-white p-5">
                    <p class="text-sm text-stone-500">Revenu mensuel estimé</p>
                    <p class="mt-2 text-2xl font-bold text-stone-900">{{ props.summary.monthly_revenue }}</p>
                </div>
            </section>

            <section>
                <div class="mb-4">
                    <h1 class="text-lg font-bold text-stone-900">Demandes et historique</h1>
                    <p class="mt-1 text-sm text-stone-600">Vérifiez la transaction chez l’opérateur avant d’activer une formule payante.</p>
                </div>
                <div class="overflow-x-auto border border-stone-200 bg-white">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Professionnel</th>
                                <th class="px-4 py-3 font-semibold">Formule</th>
                                <th class="px-4 py-3 font-semibold">Paiement / référence</th>
                                <th class="px-4 py-3 font-semibold">Montant</th>
                                <th class="px-4 py-3 font-semibold">État</th>
                                <th class="px-4 py-3 font-semibold">Demande</th>
                                <th class="px-4 py-3 font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            <tr v-for="item in props.abonnements" :key="item.id" class="align-top">
                                <td class="px-4 py-4"><p class="font-semibold text-stone-900">{{ item.prestataire }}</p><p class="mt-1 text-xs text-stone-500">{{ item.email }}</p></td>
                                <td class="px-4 py-4 font-medium text-stone-800">{{ item.offre }}</td>
                                <td class="px-4 py-4"><p class="capitalize text-stone-700">{{ item.moyen_paiement }}</p><p class="mt-1 break-all text-xs text-stone-500">{{ item.reference }}</p></td>
                                <td class="px-4 py-4 font-semibold text-stone-900">{{ item.montant }}</td>
                                <td class="px-4 py-4"><span class="inline-flex items-center gap-1.5" :class="item.statut === 'actif' ? 'text-emerald-700' : item.statut === 'en_attente' ? 'text-amber-700' : 'text-stone-500'"><BadgeCheck v-if="item.statut === 'actif'" class="h-4 w-4" aria-hidden="true" /><Clock3 v-else-if="item.statut === 'en_attente'" class="h-4 w-4" aria-hidden="true" /><span>{{ item.statut }}</span></span></td>
                                <td class="px-4 py-4 text-stone-500">{{ item.date }}</td>
                                <td class="px-4 py-4">
                                    <div v-if="item.modifiable" class="flex gap-2">
                                        <button type="button" title="Vérifier et activer" :disabled="busyId === item.id" class="inline-flex items-center gap-1.5 rounded-md bg-emerald-700 px-2.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 disabled:opacity-50" @click="moderate(item, 'actif')"><BadgeCheck class="h-4 w-4" aria-hidden="true" /><span>Valider</span></button>
                                        <button type="button" title="Refuser la demande" :disabled="busyId === item.id" class="inline-flex items-center gap-1.5 rounded-md border border-stone-300 px-2.5 py-2 text-xs font-semibold text-stone-700 hover:border-rose-400 hover:text-rose-700 disabled:opacity-50" @click="moderate(item, 'refuse')"><X class="h-4 w-4" aria-hidden="true" /><span>Refuser</span></button>
                                    </div>
                                    <span v-else class="text-xs text-stone-400">—</span>
                                </td>
                            </tr>
                            <tr v-if="!props.abonnements.length"><td colspan="7" class="px-4 py-12 text-center text-stone-500">Aucune demande d’abonnement enregistrée.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
