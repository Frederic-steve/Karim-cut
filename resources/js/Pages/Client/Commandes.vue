<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarClock, CalendarSync, MessageCircle, ReceiptText, Wallet, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { pushToast } from '@/utils/toaster';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcTable from '@/Components/KcTable.vue';

const props = defineProps({
    commandes: Object,
});

const busyId = ref(null);
const pendingCancellation = ref(null);
const rescheduleId = ref(null);
const rescheduleDate = ref('');

const reservations = computed(() => props.commandes?.data ?? []);

const STATUT_VARIANTS = {
    en_attente: 'amber',
    confirmee: 'emerald',
    terminee: 'emerald',
    refusee: 'rose',
    no_show: 'rose',
    annulee: 'stone',
};

function statutLabel(commande) {
    return commande.statut_libelle ?? commande.statut;
}

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA").
 * On le normalise avec l'utilitaire de devise pour garder un affichage homogene.
 */
function montantLabel(montant) {
    if (montant === null || montant === undefined || montant === '') {
        return '—';
    }

    if (typeof montant === 'number') {
        return formatCurrency(montant);
    }

    const chiffres = String(montant).replace(/[^\d,.-]/g, '').replace(/\s/g, '').replace(',', '.');

    if (chiffres === '') {
        return '—';
    }

    const valeur = Number(chiffres);

    return Number.isFinite(valeur) ? formatCurrency(valeur) : String(montant);
}

/**
 * Annulation : une confirmation explicite est demandee, l'action etant
 * definitive pour la reservation.
 */
function requestCancellation(commande) {
    pendingCancellation.value = commande;
}

function cancelCancellation() {
    pendingCancellation.value = null;
}

function confirmCancellation() {
    if (!pendingCancellation.value) {
        return;
    }

    const commande = pendingCancellation.value;
    busyId.value = commande.id;

    router.patch(route('client.commandes.annuler', commande.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            pendingCancellation.value = null;
        },
        onError: () => {
            pushToast('error', "L'annulation a échoué. Réessayez dans un instant.");
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Reprogrammation : la nouvelle date est saisie par le client, puis
 * controlee par le serveur (planning et creneau disponible).
 */
function openReschedule(commande) {
    rescheduleId.value = commande.id;
    rescheduleDate.value = commande.date_iso ?? '';
}

function closeReschedule() {
    rescheduleId.value = null;
    rescheduleDate.value = '';
}

function submitReschedule(commande) {
    busyId.value = commande.id;

    router.patch(route('client.commandes.reprogrammer', commande.id), { date_rendez_vous: rescheduleDate.value }, {
        preserveScroll: true,
        onSuccess: () => {
            closeReschedule();
        },
        onError: (errors) => {
            pushToast('error', errors?.date_rendez_vous ?? 'La reprogrammation a échoué.');
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}
</script>

<template>
    <Head title="Mes commandes" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Mes commandes"
                subtitle="Suivez chaque prestation demandée : date, montant et état de traitement."
            >
                <template #actions>
                    <KcButton :href="route('client.messagerie')" variant="primary">
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        Messagerie
                    </KcButton>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        Retour
                    </KcButton>
                </template>

                <KcBreadcrumb
                    class="mt-4"
                    :items="[
                        { label: 'Mon espace', href: route('client.dashboard') },
                        { label: 'Mes commandes' },
                    ]"
                />
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="pendingCancellation"
                    variant="error"
                    title="Confirmer l’annulation ?"
                    class="mb-6"
                >
                    <p>
                        La réservation de {{ pendingCancellation.prestataire }} pour « {{ pendingCancellation.service }} » sera annulée. Cette action est définitive.
                    </p>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <KcButton
                            variant="danger"
                            size="sm"
                            :loading="busyId === pendingCancellation.id"
                            :disabled="busyId !== null"
                            @click="confirmCancellation"
                        >
                            Confirmer l’annulation ?
                        </KcButton>
                        <KcButton
                            variant="outline"
                            size="sm"
                            :disabled="busyId !== null"
                            @click="cancelCancellation"
                        >
                            Garder la réservation
                        </KcButton>
                    </div>
                </KcAlert>

                <div v-if="reservations.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable caption="Liste de vos réservations">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Professionnel
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Prestation
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Date
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Statut
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Montant
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        Actions
                                    </th>
                                </tr>
                            </template>

                            <tr v-for="commande in reservations" :key="commande.id">
                                <td class="px-4 py-4 text-sm font-bold text-kc-text">
                                    {{ commande.prestataire }}
                                </td>
                                <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">
                                    {{ commande.service }}
                                </td>
                                <td class="px-4 py-4 text-sm text-kc-text-subtle">
                                    {{ commande.date }}
                                </td>
                                <td class="px-4 py-4">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande) }}
                                    </KcBadge>
                                </td>
                                <td class="px-4 py-4 text-sm font-black text-kc-text">
                                    {{ montantLabel(commande.montant) }}
                                </td>
                                <td class="px-4 py-4 text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <KcButton
                                            :href="route('client.messagerie.show', commande.id)"
                                            variant="outline"
                                            size="sm"
                                        >
                                            <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                            Écrire
                                        </KcButton>

                                        <!-- Reglement via le numero collecteur de la plateforme. -->
                                        <KcButton
                                            v-if="commande.payable"
                                            :href="route('client.commandes.paiement.collecteur.create', commande.id)"
                                            variant="primary"
                                            size="sm"
                                        >
                                            <Wallet class="h-4 w-4" aria-hidden="true" />
                                            Payer
                                        </KcButton>

                                        <template v-if="commande.reprogrammable">
                                            <KcButton
                                                variant="outline"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="openReschedule(commande)"
                                            >
                                                <CalendarSync class="h-4 w-4" aria-hidden="true" />
                                                Reprogrammer
                                            </KcButton>
                                            <KcButton
                                                variant="danger"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="requestCancellation(commande)"
                                            >
                                                <X class="h-4 w-4" aria-hidden="true" />
                                                Annuler
                                            </KcButton>
                                        </template>
                                    </div>

                                    <form
                                        v-if="rescheduleId === commande.id"
                                        class="mt-3 flex flex-wrap items-end justify-end gap-2"
                                        @submit.prevent="submitReschedule(commande)"
                                    >
                                        <label class="text-left">
                                            <span class="block text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">Nouvelle date</span>
                                            <input
                                                v-model="rescheduleDate"
                                                type="date"
                                                required
                                                :min="new Date().toISOString().slice(0, 10)"
                                                class="mt-1 rounded-lg border border-kc-border-strong bg-kc-surface px-3 py-2 text-sm text-kc-text focus:border-kc-focus focus:outline-none focus:ring-2 focus:ring-kc-focus/20"
                                            />
                                        </label>
                                        <KcButton
                                            type="submit"
                                            variant="primary"
                                            size="sm"
                                            :loading="busyId === commande.id"
                                            :disabled="busyId !== null"
                                        >
                                            Valider
                                        </KcButton>
                                        <KcButton
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="busyId !== null"
                                            @click="closeReschedule"
                                        >
                                            Fermer
                                        </KcButton>
                                    </form>
                                </td>
                            </tr>
                        </KcTable>
                    </div>

                    <!-- Version carte : mobile -->
                    <div class="space-y-4 md:hidden">
                        <article
                            v-for="commande in reservations"
                            :key="commande.id"
                            class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-base font-black text-kc-text">{{ commande.prestataire }}</h2>
                                <KcBadge :variant="statutVariant(commande.statut)" dot>
                                    {{ statutLabel(commande) }}
                                </KcBadge>
                            </div>

                            <p class="mt-2 inline-flex flex-wrap items-center gap-1.5 text-sm text-kc-text-subtle">
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                {{ commande.service }} • {{ commande.date }}
                            </p>

                            <p class="mt-3 inline-flex items-center gap-2 text-base font-black text-kc-text">
                                <ReceiptText class="h-4 w-4 text-kc-text-subtle" aria-hidden="true" />
                                {{ montantLabel(commande.montant) }}
                            </p>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <KcButton
                                    :href="route('client.messagerie.show', commande.id)"
                                    variant="outline"
                                    size="sm"
                                >
                                    <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                    Écrire
                                </KcButton>

                                <!-- Reglement via le numero collecteur de la plateforme. -->
                                <KcButton
                                    v-if="commande.payable"
                                    :href="route('client.commandes.paiement.collecteur.create', commande.id)"
                                    variant="primary"
                                    size="sm"
                                >
                                    <Wallet class="h-4 w-4" aria-hidden="true" />
                                    Payer
                                </KcButton>

                                <template v-if="commande.reprogrammable">
                                    <KcButton
                                        variant="outline"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="openReschedule(commande)"
                                    >
                                        <CalendarSync class="h-4 w-4" aria-hidden="true" />
                                        Reprogrammer
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestCancellation(commande)"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        Annuler
                                    </KcButton>
                                </template>
                            </div>

                            <form
                                v-if="rescheduleId === commande.id"
                                class="mt-4 flex flex-wrap items-end gap-2"
                                @submit.prevent="submitReschedule(commande)"
                            >
                                <label class="flex-1">
                                    <span class="block text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">Nouvelle date</span>
                                    <input
                                        v-model="rescheduleDate"
                                        type="date"
                                        required
                                        :min="new Date().toISOString().slice(0, 10)"
                                        class="mt-1 w-full rounded-lg border border-kc-border-strong bg-kc-surface px-3 py-2 text-sm text-kc-text focus:border-kc-focus focus:outline-none focus:ring-2 focus:ring-kc-focus/20"
                                    />
                                </label>
                                <KcButton
                                    type="submit"
                                    variant="primary"
                                    size="sm"
                                    :loading="busyId === commande.id"
                                    :disabled="busyId !== null"
                                >
                                    Valider
                                </KcButton>
                                <KcButton
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="busyId !== null"
                                    @click="closeReschedule"
                                >
                                    Fermer
                                </KcButton>
                            </form>
                        </article>
                    </div>

                    <KcPagination
                        class="mt-10"
                        :paginator="props.commandes"
                    />
                </div>

                <KcEmptyState
                    v-else
                    title="Aucune commande"
                    description="Vos demandes de rendez-vous apparaîtront ici avec leur date, leur montant et leur statut."
                >
                    <template #icon>
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('client.recherche')" variant="primary" size="lg">
                            Trouver un professionnel
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
