<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Banknote, Check, Percent, Users, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    stats: Array,
    commissionRate: Number,
    recentPayments: Array,
    pendingProviders: Array,
    recentBookings: Array,
});

const form = useForm({ commission: props.commissionRate });
const page = usePage();
const busyProvider = ref(null);

function updateCommission() {
    form.patch(route('super-admin.commission.update'), { preserveScroll: true });
}

function reviewProvider(provider, statut_validation) {
    busyProvider.value = provider.id;
    router.patch(route('super-admin.professionnels.validation', provider.id), { statut_validation }, {
        preserveScroll: true,
        onFinish: () => { busyProvider.value = null; },
    });
}
</script>

<template>
    <Head title="Super Admin Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Espace super admin</h2>
                <div class="flex gap-2">
                    <Link :href="route('super-admin.utilisateurs')" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 transition hover:border-rose-300 hover:text-rose-800">Utilisateurs</Link>
                    <Link :href="route('super-admin.abonnements')" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 transition hover:border-rose-300 hover:text-rose-800">Abonnements</Link>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <section aria-label="Indicateurs de la plateforme" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="(item, index) in props.stats" :key="item.label" class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <p class="text-sm font-medium text-stone-500">{{ item.label }}</p>
                        <Users v-if="index < 3" class="h-5 w-5 shrink-0 text-rose-600" aria-hidden="true" />
                        <Banknote v-else-if="index === 4" class="h-5 w-5 shrink-0 text-emerald-700" aria-hidden="true" />
                        <Percent v-else class="h-5 w-5 shrink-0 text-amber-700" aria-hidden="true" />
                    </div>
                    <p class="mt-4 text-2xl font-bold text-stone-900">{{ item.value }}</p>
                </div>
            </section>

            <section class="grid gap-8 lg:grid-cols-[minmax(0,1.7fr)_minmax(18rem,0.8fr)]">
                <div class="min-w-0">
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-stone-900">Derniers paiements encaissés</h3>
                        <p class="mt-1 text-sm text-stone-500">Transactions réglées enregistrées sur la plateforme.</p>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-stone-200 bg-white shadow-sm">
                        <table class="w-full min-w-[720px] text-left text-sm">
                            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Transaction</th>
                                    <th class="px-4 py-3 font-semibold">Prestataire</th>
                                    <th class="px-4 py-3 font-semibold">Montant</th>
                                    <th class="px-4 py-3 font-semibold">Commission</th>
                                    <th class="px-4 py-3 font-semibold">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr v-for="payment in props.recentPayments" :key="payment.id">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-stone-900">{{ payment.reference }}</p>
                                        <p class="mt-1 text-xs text-stone-500">{{ payment.client }} · {{ payment.moyen }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-stone-700">{{ payment.prestataire }}</td>
                                    <td class="px-4 py-3 font-medium text-stone-900">{{ payment.montant }}</td>
                                    <td class="px-4 py-3 text-emerald-700">{{ payment.commission }}</td>
                                    <td class="px-4 py-3 text-stone-500">{{ payment.date }}</td>
                                </tr>
                                <tr v-if="!props.recentPayments.length">
                                    <td colspan="5" class="px-4 py-10 text-center text-stone-500">Aucun paiement encaissé pour le moment.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-stone-900">Commission globale</h3>
                        <p class="mt-1 text-sm text-stone-500">Appliquée aux prochains paiements enregistrés.</p>
                    </div>
                    <form @submit.prevent="updateCommission" class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                        <label for="commission" class="block text-sm font-medium text-stone-700">Taux de commission</label>
                        <div class="mt-2 flex items-center gap-3">
                            <input
                                id="commission"
                                v-model.number="form.commission"
                                type="number"
                                min="0"
                                max="100"
                                step="0.01"
                                required
                                class="block w-full rounded-lg border-stone-300 text-stone-900 shadow-sm focus:border-rose-500 focus:ring-rose-500"
                            />
                            <span class="text-sm font-semibold text-stone-600">%</span>
                        </div>
                        <p v-if="form.errors.commission" class="mt-2 text-sm text-rose-700">{{ form.errors.commission }}</p>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="mt-4 inline-flex items-center rounded-lg bg-stone-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-stone-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {{ form.processing ? 'Enregistrement…' : 'Enregistrer le taux' }}
                        </button>
                        <p v-if="form.recentlySuccessful" class="mt-3 text-sm font-medium text-emerald-700" role="status">
                            Commission mise à jour.
                        </p>
                    </form>
                </div>
            </section>

            <section class="grid gap-10 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.4fr)]">
                <div>
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-stone-900">Validation des professionnels</h3>
                        <p class="mt-1 text-sm text-stone-500">Vérifiez les nouveaux profils avant de les approuver.</p>
                    </div>
                    <div class="divide-y divide-stone-200 border-y border-stone-200 bg-white">
                        <article v-for="provider in props.pendingProviders" :key="provider.id" class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-stone-900">{{ provider.nom }}</p>
                                <p class="mt-1 text-xs capitalize text-stone-500">{{ provider.metier || 'Professionnel' }} · {{ provider.ville || 'Ville non renseignée' }}</p>
                                <p class="mt-1 text-xs text-stone-500">{{ provider.email }}</p>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                <button type="button" title="Valider ce profil" :disabled="busyProvider === provider.id" class="rounded-lg bg-emerald-700 p-2 text-white hover:bg-emerald-800 disabled:opacity-50" @click="reviewProvider(provider, 'valide')"><Check class="h-4 w-4" aria-hidden="true" /></button>
                                <button type="button" title="Refuser ce profil" :disabled="busyProvider === provider.id" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700 disabled:opacity-50" @click="reviewProvider(provider, 'refuse')"><X class="h-4 w-4" aria-hidden="true" /></button>
                            </div>
                        </article>
                        <p v-if="!props.pendingProviders.length" class="py-8 text-center text-sm text-stone-500">Aucun profil en attente de validation.</p>
                    </div>
                </div>

                <div>
                    <div class="mb-4">
                        <h3 class="text-lg font-bold text-stone-900">Réservations de la plateforme</h3>
                        <p class="mt-1 text-sm text-stone-500">Dernières demandes clients, lieux de rendez-vous et statuts.</p>
                    </div>
                    <div class="overflow-x-auto border-y border-stone-200 bg-white">
                        <table class="w-full min-w-[720px] text-left text-sm">
                            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                                <tr><th class="px-3 py-3 font-semibold">Client / prestataire</th><th class="px-3 py-3 font-semibold">Prestation</th><th class="px-3 py-3 font-semibold">Lieu / date</th><th class="px-3 py-3 font-semibold">Montant</th><th class="px-3 py-3 font-semibold">Statut</th></tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                <tr v-for="booking in props.recentBookings" :key="booking.id">
                                    <td class="px-3 py-3"><p class="font-medium text-stone-900">{{ booking.client }}</p><p class="mt-1 text-xs text-stone-500">{{ booking.prestataire }}</p></td>
                                    <td class="px-3 py-3 text-stone-700">{{ booking.service }}</td>
                                    <td class="px-3 py-3"><p class="capitalize text-stone-700">{{ booking.lieu === 'domicile' ? 'À domicile' : 'Au salon' }}</p><p class="mt-1 text-xs text-stone-500">{{ booking.date }}</p></td>
                                    <td class="px-3 py-3 font-medium text-stone-900">{{ booking.montant }}</td>
                                    <td class="px-3 py-3 text-stone-600">{{ booking.statut }}</td>
                                </tr>
                                <tr v-if="!props.recentBookings.length"><td colspan="5" class="px-3 py-8 text-center text-stone-500">Aucune réservation.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
