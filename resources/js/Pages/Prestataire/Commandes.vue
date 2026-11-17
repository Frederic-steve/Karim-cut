<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarClock, Check, MapPin, MessageCircle, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    commandes: Array,
});

const busyId = ref(null);
const pendingRefusal = ref(null);

const reservations = computed(() => props.commandes ?? []);

const STATUT_LABELS = {
    confirmee: 'Confirmée',
    annulee: 'Refusée',
    en_attente: 'En attente',
};

const STATUT_VARIANTS = {
    confirmee: 'emerald',
    annulee: 'rose',
    en_attente: 'amber',
};

function statutLabel(statut) {
    return STATUT_LABELS[statut] ?? statut;
}

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

function lieuLabel(lieu) {
    return lieu === 'domicile' ? 'À domicile' : 'Au salon';
}

function updateStatus(commande, statut) {
    busyId.value = commande.id;

    router.patch(route('prestataire.commandes.update', commande.id), { statut }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRefusal.value = null;
        },
        onError: () => {
                pushToast('error', "La mise à jour du statut de la commande a échoué. Réessayez dans un instant.");
            },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Refuser une reservation est irreversible : une confirmation explicite est
 * demandee avant l'envoi de la requete.
 */
function requestRefusal(commande) {
    pendingRefusal.value = commande;
}

function cancelRefusal() {
    pendingRefusal.value = null;
}

function confirmRefusal() {
    if (!pendingRefusal.value) {
        return;
    }

    updateStatus(pendingRefusal.value, 'annulee');
}
</script>

<template>
    <Head title="Commandes reçues" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace prestataire"
                title="Commandes reçues"
                subtitle="Confirmez ou refusez les demandes de réservation qui vous sont adressées."
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        Retour au tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="pendingRefusal"
                    variant="error"
                    title="Confirmer le refus ?"
                    class="mb-6"
                >
                    <p>
                        La réservation de {{ pendingRefusal.client }} pour « {{ pendingRefusal.service }} » sera refusée. Cette action est irréversible.
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <KcButton
                            variant="danger"
                            size="sm"
                            :loading="busyId === pendingRefusal.id"
                            :disabled="busyId !== null"
                            @click="confirmRefusal"
                        >
                            Confirmer le refus ?
                        </KcButton>
                        <KcButton
                            variant="outline"
                            size="sm"
                            :disabled="busyId !== null"
                            @click="cancelRefusal"
                        >
                            Annuler
                        </KcButton>
                    </div>
                </KcAlert>

                <template v-if="reservations.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable caption="Réservations reçues">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Client</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Prestation</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Rendez-vous</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Lieu</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Montant</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-stone-500">Statut</th>
                                    <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-stone-500">Actions</th>
                                </tr>
                            </template>

                            <tr v-for="commande in reservations" :key="commande.id" class="align-top">
                                <td class="px-4 py-4">
                                    <p class="text-sm font-black text-stone-900">{{ commande.client }}</p>
                                    <p class="mt-1 text-xs text-stone-500">Réservation #{{ commande.id }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm leading-6 text-stone-600">{{ commande.service }}</td>
                                <td class="px-4 py-4 text-sm text-stone-700">{{ commande.date ?? '—' }}</td>
                                <td class="px-4 py-4">
                                    <p class="text-sm text-stone-700">{{ lieuLabel(commande.lieu) }}</p>
                                    <p v-if="commande.adresse" class="mt-1 max-w-xs text-xs leading-5 text-stone-500">
                                        {{ commande.adresse }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-sm font-black text-stone-900">{{ commande.montant }}</td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande.statut) }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <KcButton
                                            :href="route('prestataire.messagerie.show', commande.id)"
                                            variant="outline"
                                            size="sm"
                                        >
                                            <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                            <span class="sr-only">Écrire à {{ commande.client }}</span>
                                        </KcButton>

                                        <template v-if="commande.modifiable">
                                            <button
                                                type="button"
                                                title="Confirmer la réservation"
                                                aria-label="Confirmer la réservation"
                                                :disabled="busyId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-stone-900 text-white shadow-sm transition hover:bg-stone-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-stone-900/20 disabled:opacity-60"
                                                @click="updateStatus(commande, 'confirmee')"
                                            >
                                                <Check class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                            <button
                                                type="button"
                                                title="Refuser la réservation"
                                                aria-label="Refuser la réservation"
                                                :disabled="busyId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-rose-600 text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30 disabled:opacity-60"
                                                @click="requestRefusal(commande)"
                                            >
                                                <X class="h-4 w-4" aria-hidden="true" />
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </KcTable>
                    </div>

                    <!-- Version carte : mobile -->
                    <div class="space-y-4 md:hidden">
                        <article
                            v-for="commande in reservations"
                            :key="commande.id"
                            class="rounded-lg border border-stone-200 bg-white p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-base font-black text-stone-900">{{ commande.client }}</p>
                                    <p class="mt-1 text-xs text-stone-500">Réservation #{{ commande.id }}</p>
                                </div>
                                <KcBadge :variant="statutVariant(commande.statut)" dot>
                                    {{ statutLabel(commande.statut) }}
                                </KcBadge>
                            </div>

                            <p class="mt-3 text-sm leading-6 text-stone-600">{{ commande.service }}</p>

                            <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-stone-500">
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                {{ commande.date ?? '—' }}
                            </p>

                            <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-stone-500">
                                <MapPin class="h-4 w-4" aria-hidden="true" />
                                {{ lieuLabel(commande.lieu) }}
                            </p>

                            <p v-if="commande.adresse" class="mt-1 text-sm leading-6 text-stone-600">
                                {{ commande.adresse }}
                            </p>

                            <p class="mt-3 text-lg font-black text-stone-900">{{ commande.montant }}</p>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <KcButton
                                    :href="route('prestataire.messagerie.show', commande.id)"
                                    variant="outline"
                                    size="sm"
                                >
                                    <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                    Écrire au client
                                </KcButton>

                                <template v-if="commande.modifiable">
                                    <KcButton
                                        variant="dark"
                                        size="sm"
                                        :loading="busyId === commande.id"
                                        :disabled="busyId !== null"
                                        @click="updateStatus(commande, 'confirmee')"
                                    >
                                        <Check class="h-4 w-4" aria-hidden="true" />
                                        Confirmer
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestRefusal(commande)"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        Refuser
                                    </KcButton>
                                </template>
                            </div>
                        </article>
                    </div>
                </template>

                <KcEmptyState
                    v-else
                    title="Aucune réservation"
                    description="Aucune réservation reçue pour le moment. Les demandes de vos clients apparaîtront ici."
                >
                    <template #icon>
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                            Vérifier mes prestations
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
