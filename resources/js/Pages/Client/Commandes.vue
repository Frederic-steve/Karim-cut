<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { CalendarClock, CalendarSync, MessageCircle, ReceiptText, Wallet, X, Banknote } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { pushToast } from '@/utils/toaster';
import KcBadge from '@/Components/KcBadge.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcTable from '@/Components/KcTable.vue';
import { t } from '@/utils/i18n';

const props = defineProps({
    commandes: Object,
});

const busyId = ref(null);
const pendingCancellation = ref(null);
const pendingCashPayment = ref(null);
const rescheduleId = ref(null);
const rescheduleDate = ref('');

const reservations = computed(() => props.commandes?.data ?? []);

/**
 * Date minimale proposée pour une reprogrammation : aujourd'hui.
 * Calcule une seule fois pour eviter une nouvelle instance de Date a chaque rendu.
 */
const dateMinimum = computed(() => new Date().toISOString().slice(0, 10));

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
            pushToast('error', t('pages.client.commandes.errors.cancel'));
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Reglement au salon (especes) : le client declare avoir paye le
 * professionnel sur place. La declaration passe par une confirmation, le
 * serveur calcule la commission et fige le canal « direct » : l'argent
 * reste chez le professionnel, la commission plateforme reste a recouvrer.
 */
function requestCashPayment(commande) {
    pendingCashPayment.value = commande;
}

function closeCashPayment() {
    pendingCashPayment.value = null;
}

function confirmCashPayment() {
    if (!pendingCashPayment.value) {
        return;
    }

    const commande = pendingCashPayment.value;
    busyId.value = commande.id;

    router.post(route('client.commandes.paiement.store', commande.id), { moyen_paiement: 'especes' }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingCashPayment.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.client.commandes.errors.pay_cash'));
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
            pushToast('error', errors?.date_rendez_vous ?? t('pages.client.commandes.errors.reschedule'));
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('pages.client.commandes.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.client.commandes.eyebrow')"
                :title="t('pages.client.commandes.title')"
                :subtitle="t('pages.client.commandes.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('client.messagerie')" variant="primary">
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.client.commandes.actions.messaging') }}
                    </KcButton>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        {{ t('pages.client.commandes.actions.back') }}
                    </KcButton>
                </template>

                <KcBreadcrumb
                    class="mt-4"
                    :items="[
                        { label: t('pages.client.commandes.breadcrumb.space'), href: route('client.dashboard') },
                        { label: t('pages.client.commandes.breadcrumb.orders') },
                    ]"
                />
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="reservations.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable :caption="t('pages.client.commandes.table_caption')">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.provider') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.service') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.date') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.status') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.amount') }}
                                    </th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                                        {{ t('pages.client.commandes.columns.actions') }}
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
                                            {{ t('pages.client.commandes.actions.write') }}
                                        </KcButton>

                                        <!-- Reglement via le numero collecteur de la plateforme. -->
                                        <KcButton
                                            v-if="commande.payable"
                                            :href="route('client.commandes.paiement.collecteur.create', commande.id)"
                                            variant="primary"
                                            size="sm"
                                        >
                                            <Wallet class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.client.commandes.actions.pay') }}
                                        </KcButton>

                                        <!-- Reglement direct au salon (especes). -->
                                        <KcButton
                                            v-if="commande.payable"
                                            variant="outline"
                                            size="sm"
                                            :disabled="busyId !== null"
                                            @click="requestCashPayment(commande)"
                                        >
                                            <Banknote class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.client.commandes.actions.pay_cash') }}
                                        </KcButton>

                                        <template v-if="commande.reprogrammable">
                                            <KcButton
                                                variant="outline"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="openReschedule(commande)"
                                            >
                                                <CalendarSync class="h-4 w-4" aria-hidden="true" />
                                                {{ t('pages.client.commandes.actions.reschedule') }}
                                            </KcButton>
                                            <KcButton
                                                variant="danger"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="requestCancellation(commande)"
                                            >
                                                <X class="h-4 w-4" aria-hidden="true" />
                                                {{ t('pages.client.commandes.actions.cancel') }}
                                            </KcButton>
                                        </template>
                                    </div>

                                    <form
                                        v-if="rescheduleId === commande.id"
                                        class="mt-3 flex flex-wrap items-end justify-end gap-2"
                                        @submit.prevent="submitReschedule(commande)"
                                    >
                                        <KcInput
                                            id="reschedule-date-table"
                                            v-model="rescheduleDate"
                                            type="date"
                                            name="date_rendez_vous"
                                            :label="t('pages.client.commandes.actions.new_date')"
                                            :min="dateMinimum"
                                            required
                                        />
                                        <KcButton
                                            type="submit"
                                            variant="primary"
                                            size="sm"
                                            :loading="busyId === commande.id"
                                            :disabled="busyId !== null"
                                        >
                                            {{ t('pages.client.commandes.actions.validate') }}
                                        </KcButton>
                                        <KcButton
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            :disabled="busyId !== null"
                                            @click="closeReschedule"
                                        >
                                            {{ t('pages.client.commandes.actions.close') }}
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
                                    {{ t('pages.client.commandes.actions.write') }}
                                </KcButton>

                                <!-- Reglement via le numero collecteur de la plateforme. -->
                                <KcButton
                                    v-if="commande.payable"
                                    :href="route('client.commandes.paiement.collecteur.create', commande.id)"
                                    variant="primary"
                                    size="sm"
                                >
                                    <Wallet class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.client.commandes.actions.pay') }}
                                </KcButton>

                                <!-- Reglement direct au salon (especes). -->
                                <KcButton
                                    v-if="commande.payable"
                                    variant="outline"
                                    size="sm"
                                    :disabled="busyId !== null"
                                    @click="requestCashPayment(commande)"
                                >
                                    <Banknote class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.client.commandes.actions.pay_cash') }}
                                </KcButton>

                                <template v-if="commande.reprogrammable">
                                    <KcButton
                                        variant="outline"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="openReschedule(commande)"
                                    >
                                        <CalendarSync class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.client.commandes.actions.reschedule') }}
                                    </KcButton>
                                    <KcButton
                                        variant="danger"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestCancellation(commande)"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.client.commandes.actions.cancel') }}
                                    </KcButton>
                                </template>
                            </div>

                            <form
                                v-if="rescheduleId === commande.id"
                                class="mt-4 flex flex-wrap items-end gap-2"
                                @submit.prevent="submitReschedule(commande)"
                            >
                                <KcInput
                                    id="reschedule-date-mobile"
                                    v-model="rescheduleDate"
                                    type="date"
                                    name="date_rendez_vous"
                                    :label="t('pages.client.commandes.actions.new_date')"
                                    :min="dateMinimum"
                                    required
                                    class="flex-1"
                                />
                                <KcButton
                                    type="submit"
                                    variant="primary"
                                    size="sm"
                                    :loading="busyId === commande.id"
                                    :disabled="busyId !== null"
                                >
                                    {{ t('pages.client.commandes.actions.validate') }}
                                </KcButton>
                                <KcButton
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="busyId !== null"
                                    @click="closeReschedule"
                                >
                                    {{ t('pages.client.commandes.actions.close') }}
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
                    :title="t('pages.client.commandes.empty.title')"
                    :description="t('pages.client.commandes.empty.description')"
                >
                    <template #icon>
                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('client.recherche')" variant="primary" size="lg">
                            {{ t('pages.client.commandes.actions.find_provider') }}
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Confirmation d'annulation : l'action est definitive, elle passe par une modale. -->
    <KcModal
        :open="pendingCancellation !== null"
        :title="t('pages.client.commandes.cancel.title')"
        :description="pendingCancellation
            ? t('pages.client.commandes.cancel.message', { provider: pendingCancellation.prestataire, service: pendingCancellation.service })
            : null"
        size="md"
        @close="cancelCancellation"
    >
        <template #footer>
            <KcButton
                variant="outline"
                :disabled="busyId !== null"
                @click="cancelCancellation"
            >
                {{ t('pages.client.commandes.cancel.keep') }}
            </KcButton>

            <KcButton
                variant="danger"
                :loading="busyId === pendingCancellation?.id"
                :disabled="busyId !== null"
                @click="confirmCancellation"
            >
                {{ t('pages.client.commandes.cancel.confirm') }}
            </KcButton>
        </template>
    </KcModal>

    <!-- Confirmation du reglement au salon : la declaration est enregistree par le serveur. -->
    <KcModal
        :open="pendingCashPayment !== null"
        :title="t('pages.client.commandes.cash.title')"
        :description="pendingCashPayment
            ? t('pages.client.commandes.cash.message', { provider: pendingCashPayment.prestataire, service: pendingCashPayment.service })
            : null"
        size="md"
        @close="closeCashPayment"
    >
        <template #footer>
            <KcButton
                variant="outline"
                :disabled="busyId !== null"
                @click="closeCashPayment"
            >
                {{ t('pages.client.commandes.cash.keep') }}
            </KcButton>

            <KcButton
                variant="primary"
                :loading="busyId === pendingCashPayment?.id"
                :disabled="busyId !== null"
                @click="confirmCashPayment"
            >
                {{ t('pages.client.commandes.cash.confirm') }}
            </KcButton>
        </template>
    </KcModal>
</template>
