<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeftRight, Banknote, CheckCheck, LayoutDashboard, Percent, Wallet } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import { pushToast } from '@/utils/toaster';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    virements: Object,
    filters: Object,
    summary: Object,
    statuts: Array,
});

const form = useForm({ statut: props.filters?.statut ?? '' });

const virements = computed(() => props.virements?.data ?? []);

// Numero de destination saisi pour le reversement en cours de traitement.
// Objet reactif (et non un ref) : chaque reversement a sa propre cle.
const numeroSaisi = reactive({});
const busyId = ref(null);

const statutOptions = computed(() => [
    { value: '', label: 'Tous les statuts' },
    ...(props.statuts ?? []).map((statut) => ({ value: statut.value, label: statut.label })),
]);

function filtrer() {
    form.get(route('super-admin.reversements'), { preserveState: true, preserveScroll: true });
}

/**
 * Numero propose par defaut : celui deja connu pour ce reversement.
 */
function numeroPour(virement) {
    if (numeroSaisi[virement.id] !== undefined) {
        return numeroSaisi[virement.id];
    }

    return virement.numero_destinataire ?? '';
}

function marquerVire(virement) {
    busyId.value = virement.id;

    router.patch(
        route('super-admin.reversements.update', virement.id),
        {
            statut: 'vire',
            numero_destinataire: numeroPour(virement),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                pushToast('success', 'Le reversement a été marqué comme viré.');
            },
            onError: (errors) => {
                pushToast('error', errors?.numero_destinataire ?? 'La mise à jour du reversement a échoué.');
            },
            onFinish: () => {
                busyId.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="Reversements" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Reversements aux professionnels"
                subtitle="File des montants nets encaissés sur le numéro collecteur de la plateforme et dus aux professionnels."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Tableau de bord
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.paiements')">
                        <Banknote class="h-4 w-4" aria-hidden="true" />
                        Paiements
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <KcAlert variant="info" title="Exécution manuelle et tracée">
                    <p>
                        KARIM CUT ne connecte pas d'API marchande MTN / Orange Money : le transfert est exécuté
                        depuis le compte collecteur, puis marqué comme « viré » ici. La traçabilité de chaque
                        reversement est conservée.
                    </p>
                </KcAlert>

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs des reversements">
                    <KcStat
                        label="À virer"
                        :value="props.summary.a_virer"
                        :hint="`${props.summary.a_virer_count} reversement(s) en attente`"
                        tone="warning"
                    >
                        <template #icon>
                            <ArrowLeftRight class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Déjà viré" :value="props.summary.vire" tone="success">
                        <template #icon>
                            <CheckCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Commissions perçues" :value="props.summary.commissions" tone="brand">
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Reversements suivis" :value="props.virements?.total ?? 0" tone="neutral">
                        <template #icon>
                            <Wallet class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <form
                    class="grid gap-5 rounded-lg border border-stone-200 bg-white p-6 shadow-sm lg:grid-cols-[16rem_auto] lg:items-end"
                    @submit.prevent="filtrer"
                >
                    <KcSelect
                        v-model="form.statut"
                        id="reversements-statut"
                        label="Statut du reversement"
                        :options="statutOptions"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        Filtrer
                    </KcButton>
                </form>

                <section aria-label="Liste des reversements">
                    <template v-if="virements.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Reversements dus aux professionnels">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Référence</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Professionnel</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Montant net</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Commission</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Destination</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Statut</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Date</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-stone-500">Action</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="virement in virements"
                                    :key="virement.id"
                                    class="align-top transition hover:bg-stone-50"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-stone-900">{{ virement.reference }}</p>
                                        <p class="mt-1 text-xs text-stone-500">
                                            Client : {{ virement.client }}
                                        </p>
                                        <p v-if="virement.reference_transaction" class="mt-1 text-xs text-stone-500">
                                            Opérateur : {{ virement.reference_transaction }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-stone-700">{{ virement.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm font-black text-stone-900">{{ virement.montant }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-emerald-700">{{ virement.commission }}</td>
                                    <td class="px-4 py-4">
                                        <input
                                            v-model="numeroSaisi[virement.id]"
                                            type="tel"
                                            :placeholder="virement.numero_destinataire ?? 'Numéro Mobile Money'"
                                            class="w-full rounded-lg border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/20"
                                        />
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="virement.statut_variant" dot>
                                            {{ virement.statut_libelle }}
                                        </KcBadge>
                                        <p v-if="virement.date_virement" class="mt-1 text-xs text-stone-500">
                                            Viré le {{ virement.date_virement }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-stone-500">{{ virement.date }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <KcButton
                                            v-if="virement.statut !== 'vire'"
                                            variant="primary"
                                            size="sm"
                                            :loading="busyId === virement.id"
                                            :disabled="busyId !== null"
                                            @click="marquerVire(virement)"
                                        >
                                            <CheckCheck class="h-4 w-4" aria-hidden="true" />
                                            Marquer viré
                                        </KcButton>
                                        <span v-else class="text-xs font-bold uppercase tracking-label text-emerald-700">
                                            Reversé
                                        </span>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="virement in virements"
                                :key="virement.id"
                                class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-stone-900">{{ virement.reference }}</p>
                                        <p class="mt-1 text-xs text-stone-500">{{ virement.prestataire }}</p>
                                    </div>

                                    <KcBadge :variant="virement.statut_variant" dot>
                                        {{ virement.statut_libelle }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Montant net</dt>
                                        <dd class="text-right font-black text-stone-900">{{ virement.montant }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Commission</dt>
                                        <dd class="text-right font-bold text-emerald-700">{{ virement.commission }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Client</dt>
                                        <dd class="text-right text-stone-700">{{ virement.client }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Date</dt>
                                        <dd class="text-right text-stone-500">{{ virement.date }}</dd>
                                    </div>
                                </dl>

                                <div v-if="virement.statut !== 'vire'" class="mt-4">
                                    <label class="block text-xs font-bold uppercase tracking-label text-stone-500">
                                        Numéro Mobile Money du professionnel
                                    </label>
                                    <input
                                        v-model="numeroSaisi[virement.id]"
                                        type="tel"
                                        :placeholder="virement.numero_destinataire ?? 'Numéro Mobile Money'"
                                        class="mt-1 w-full rounded-lg border-stone-300 bg-white px-3 py-2 text-sm text-stone-900 focus:border-stone-900 focus:outline-none focus:ring-2 focus:ring-stone-900/20"
                                    />

                                    <KcButton
                                        class="mt-3 w-full"
                                        variant="primary"
                                        :loading="busyId === virement.id"
                                        :disabled="busyId !== null"
                                        @click="marquerVire(virement)"
                                    >
                                        <CheckCheck class="h-4 w-4" aria-hidden="true" />
                                        Marquer viré
                                    </KcButton>
                                </div>

                                <p v-else class="mt-4 text-xs text-stone-500">
                                    Reversé le {{ virement.date_virement }}
                                </p>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucun reversement"
                        description="Aucun reversement ne correspond au filtre sélectionné."
                    >
                        <template #icon>
                            <ArrowLeftRight class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>

                    <div class="mt-8">
                        <KcPagination
                            :paginator="props.virements"
                            :params="{ statut: form.statut ?? '' }"
                        />
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
