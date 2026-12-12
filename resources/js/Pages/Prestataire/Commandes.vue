<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Banknote, BellRing, CalendarClock, Check, CheckCircle2, MapPin, MessageCircle, Send, UserX, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { t } from '@/utils/i18n';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcTable from '@/Components/KcTable.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    /** Paginateur serialise par Inertia : elements dans `data`, liens dans `links`. */
    commandes: Object,
});

const busyId = ref(null);
const pendingRefusal = ref(null);
const pendingCashPayment = ref(null);
const pendingRelance = ref(null);
const precision = ref('');

const reservations = computed(() => props.commandes?.data ?? []);

const STATUT_VARIANTS = {
    confirmee: 'emerald',
    terminee: 'emerald',
    refusee: 'rose',
    annulee: 'rose',
    no_show: 'rose',
    en_attente: 'amber',
};

/**
 * Actions proposees par le serveur, en fonction du statut de la commande.
 *
 * Le libelle est une cle de traduction : il est resolu au moment de
 * l'affichage, la langue active peut donc changer.
 */
const ACTIONS = {
    confirmee: { label: 'pages.prestataire.commandes.actions.confirmer', icon: Check, classes: 'bg-kc-inverse text-kc-inverse-text hover:bg-kc-inverse-hover' },
    refusee: { label: 'pages.prestataire.commandes.actions.refuser', icon: X, classes: 'bg-kc-danger text-white hover:bg-kc-danger-strong' },
    annulee: { label: 'pages.prestataire.commandes.actions.annuler', icon: X, classes: 'bg-kc-text-subtle text-kc-inverse-text hover:bg-kc-text-muted' },
    terminee: { label: 'pages.prestataire.commandes.actions.terminee', icon: CheckCircle2, classes: 'bg-kc-success text-white hover:bg-kc-success-strong' },
    no_show: { label: 'pages.prestataire.commandes.actions.no_show', icon: UserX, classes: 'bg-kc-text-body text-kc-inverse-text hover:bg-kc-text-strong' },
};

function actionLabel(action) {
    return t(ACTIONS[action].label);
}

function statutLabel(commande) {
    return commande.statut_libelle ?? commande.statut;
}

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

function actions(commande) {
    return (commande.actions ?? []).filter((statut) => ACTIONS[statut]);
}

/**
 * Lieu de realisation de la commande : le serveur renvoie la valeur brute,
 * le libelle traduit vient du dictionnaire partage.
 */
function lieuLabel(lieu) {
    return lieu === 'domicile' ? t('libelles.a_domicile') : t('libelles.au_salon');
}

function updateStatus(commande, statut) {
    busyId.value = commande.id;

    router.patch(route('prestataire.commandes.update', commande.id), { statut }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRefusal.value = null;
        },
        onError: () => {
                pushToast('error', t('pages.prestataire.commandes.error_status'));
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

    updateStatus(pendingRefusal.value, 'refusee');
}

/**
 * Encaissement au salon : le professionnel declare avoir recu l'argent sur
 * place. Le montant est recalcule par le serveur (il n'est jamais accepte
 * depuis le navigateur) et la commande ne peut etre enregistree qu'une fois.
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

    router.post(route('prestataire.commandes.paiement.store', commande.id), { moyen_paiement: 'especes' }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingCashPayment.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.prestataire.commandes.error_paiement'));
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Rappel client : le message est compose par la plateforme, le
 * professionnel peut seulement y ajouter une precision libre.
 */
function requestRelance(commande) {
    pendingRelance.value = commande;
    precision.value = '';
}

function cancelRelance() {
    pendingRelance.value = null;
    precision.value = '';
}

function confirmRelance() {
    if (!pendingRelance.value) {
        return;
    }

    const commande = pendingRelance.value;
    busyId.value = commande.id;

    router.post(route('prestataire.relances.store', commande.id), { message: precision.value }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRelance.value = null;
            precision.value = '';
        },
        onError: () => {
            pushToast('error', t('pages.prestataire.relances.error_send'));
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}
</script>

<template>
    <Head :title="t('pages.prestataire.commandes.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.commandes.eyebrow')"
                :title="t('pages.prestataire.commandes.title')"
                :subtitle="t('pages.prestataire.commandes.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        {{ t('pages.prestataire.common.back_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <template v-if="reservations.length">
                    <!-- Version tableau : à partir de md -->
                    <div class="hidden md:block">
                        <KcTable :caption="t('pages.prestataire.commandes.table_caption')">
                            <template #head>
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.client') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.service') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.appointment') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.lieu') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.amount') }}</th>
                                    <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.status') }}</th>
                                    <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.prestataire.commandes.columns.actions') }}</th>
                                </tr>
                            </template>

                            <tr v-for="commande in reservations" :key="commande.id" class="align-top">
                                <td class="px-4 py-4">
                                    <p class="text-sm font-black text-kc-text">{{ commande.client }}</p>
                                    <p class="mt-1 text-xs text-kc-text-subtle">{{ t('pages.prestataire.commandes.reservation_ref', { id: commande.id }) }}</p>
                                </td>
                                <td class="px-4 py-4 text-sm leading-6 text-kc-text-muted">{{ commande.service }}</td>
                                <td class="px-4 py-4 text-sm text-kc-text-body">{{ commande.date ?? '—' }}</td>
                                <td class="px-4 py-4">
                                    <p class="text-sm text-kc-text-body">{{ lieuLabel(commande.lieu) }}</p>
                                    <p v-if="commande.adresse" class="mt-1 max-w-xs text-xs leading-5 text-kc-text-subtle">
                                        {{ commande.adresse }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 text-sm font-black text-kc-text">{{ commande.montant }}</td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <KcBadge :variant="statutVariant(commande.statut)" dot>
                                            {{ statutLabel(commande) }}
                                        </KcBadge>
                                        <KcBadge v-if="commande.paiement_existe" variant="emerald">
                                            {{ t('pages.prestataire.commandes.paid_badge') }}
                                        </KcBadge>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <!-- Encaissement du reglement recu au salon. -->
                                        <KcButton
                                            v-if="commande.payable"
                                            variant="outline"
                                            size="sm"
                                            :disabled="busyId !== null"
                                            @click="requestCashPayment(commande)"
                                        >
                                            <Banknote class="h-4 w-4" aria-hidden="true" />
                                            <span class="sr-only">{{ t('pages.prestataire.commandes.encaisser') }}</span>
                                        </KcButton>

                                        <!-- Rappel client avant le rendez-vous. -->
                                        <KcButton
                                            v-if="commande.relanceable"
                                            variant="outline"
                                            size="sm"
                                            :disabled="busyId !== null"
                                            @click="requestRelance(commande)"
                                        >
                                            <BellRing class="h-4 w-4" aria-hidden="true" />
                                            <span class="sr-only">{{ t('pages.prestataire.relances.action_remind') }}</span>
                                        </KcButton>

                                        <KcButton
                                            :href="route('prestataire.messagerie.show', commande.id)"
                                            variant="outline"
                                            size="sm"
                                        >
                                            <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                            <span class="sr-only">{{ t('pages.prestataire.commandes.write_to', { client: commande.client }) }}</span>
                                        </KcButton>

                                        <template v-for="action in actions(commande)" :key="action">
                                            <button
                                                type="button"
                                                :title="actionLabel(action)"
                                                :aria-label="actionLabel(action)"
                                                :disabled="busyId !== null"
                                                class="inline-flex h-10 w-10 items-center justify-center rounded-lg shadow-sm transition focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/20 disabled:opacity-60"
                                                :class="ACTIONS[action].classes"
                                                @click="action === 'refusee' ? requestRefusal(commande) : updateStatus(commande, action)"
                                            >
                                                <component :is="ACTIONS[action].icon" class="h-4 w-4" aria-hidden="true" />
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
                            class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-base font-black text-kc-text">{{ commande.client }}</p>
                                    <p class="mt-1 text-xs text-kc-text-subtle">{{ t('pages.prestataire.commandes.reservation_ref', { id: commande.id }) }}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ statutLabel(commande) }}
                                    </KcBadge>
                                    <KcBadge v-if="commande.paiement_existe" variant="emerald">
                                        {{ t('pages.prestataire.commandes.paid_badge') }}
                                    </KcBadge>
                                </div>
                            </div>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ commande.service }}</p>

                            <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                {{ commande.date ?? '—' }}
                            </p>

                            <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                <MapPin class="h-4 w-4" aria-hidden="true" />
                                {{ lieuLabel(commande.lieu) }}
                            </p>

                            <p v-if="commande.adresse" class="mt-1 text-sm leading-6 text-kc-text-muted">
                                {{ commande.adresse }}
                            </p>

                            <p class="mt-3 text-lg font-black text-kc-text">{{ commande.montant }}</p>

                            <div class="mt-4 flex flex-wrap items-center gap-2">
                                <!-- Encaissement du reglement recu au salon. -->
                                <KcButton
                                    v-if="commande.payable"
                                    variant="primary"
                                    size="sm"
                                    :disabled="busyId !== null"
                                    @click="requestCashPayment(commande)"
                                >
                                    <Banknote class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.commandes.encaisser') }}
                                </KcButton>

                                <!-- Rappel client avant le rendez-vous. -->
                                <KcButton
                                    v-if="commande.relanceable"
                                    variant="outline"
                                    size="sm"
                                    :disabled="busyId !== null"
                                    @click="requestRelance(commande)"
                                >
                                    <BellRing class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.relances.action_remind') }}
                                </KcButton>

                                <KcButton
                                    :href="route('prestataire.messagerie.show', commande.id)"
                                    variant="outline"
                                    size="sm"
                                >
                                    <MessageCircle class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.prestataire.commandes.write_client') }}
                                </KcButton>

                                <template v-for="action in actions(commande)" :key="action">
                                    <KcButton
                                        :variant="action === 'confirmee' ? 'dark' : (action === 'refusee' ? 'danger' : 'outline')"
                                        size="sm"
                                        :loading="busyId === commande.id"
                                        :disabled="busyId !== null"
                                        @click="action === 'refusee' ? requestRefusal(commande) : updateStatus(commande, action)"
                                    >
                                        <component :is="ACTIONS[action].icon" class="h-4 w-4" aria-hidden="true" />
                                        {{ actionLabel(action) }}
                                    </KcButton>
                                </template>
                            </div>
                        </article>
                    </div>
                </template>

                <KcEmptyState
                    v-else
                    :title="t('pages.prestataire.commandes.empty_title')"
                    :description="t('pages.prestataire.commandes.empty_description')"
                >
                    <template #icon>
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('prestataire.services')" variant="primary" size="lg">
                            {{ t('pages.prestataire.commandes.check_services') }}
                        </KcButton>
                    </template>
                </KcEmptyState>

                <KcPagination
                    v-if="props.commandes?.data?.length"
                    class="mt-8"
                    :paginator="props.commandes"
                />

                <!--
                    Refuser une reservation est irreversible : la confirmation
                    passe par une modale explicite, l'annulation ne decline rien.
                -->
                <KcModal
                    :open="pendingRefusal !== null"
                    :title="t('pages.prestataire.commandes.refusal.title')"
                    :description="pendingRefusal
                        ? t('pages.prestataire.commandes.refusal.message', {
                            client: pendingRefusal.client,
                            service: pendingRefusal.service,
                        })
                        : null"
                    size="md"
                    @close="cancelRefusal"
                >
                    <template #footer>
                        <KcButton variant="outline" :disabled="busyId !== null" @click="cancelRefusal">
                            {{ t('pages.prestataire.common.cancel') }}
                        </KcButton>
                        <KcButton
                            variant="danger"
                            :loading="busyId === pendingRefusal?.id"
                            :disabled="busyId !== null"
                            @click="confirmRefusal"
                        >
                            {{ t('pages.prestataire.commandes.refusal.confirm') }}
                        </KcButton>
                    </template>
                </KcModal>

                <!--
                    Encaissement au salon : le professionnel declare avoir
                    recu l'argent sur place. Le serveur recalcule le montant et
                    n'enregistre qu'un seul reglement par commande.
                -->
                <KcModal
                    :open="pendingCashPayment !== null"
                    :title="t('pages.prestataire.commandes.cash.title')"
                    :description="pendingCashPayment
                        ? t('pages.prestataire.commandes.cash.message', {
                            client: pendingCashPayment.client,
                            service: pendingCashPayment.service,
                            montant: pendingCashPayment.montant,
                        })
                        : null"
                    size="md"
                    @close="closeCashPayment"
                >
                    <template #footer>
                        <KcButton variant="outline" :disabled="busyId !== null" @click="closeCashPayment">
                            {{ t('pages.prestataire.commandes.cash.keep') }}
                        </KcButton>

                        <KcButton
                            variant="primary"
                            :loading="busyId === pendingCashPayment?.id"
                            :disabled="busyId !== null"
                            @click="confirmCashPayment"
                        >
                            {{ t('pages.prestataire.commandes.cash.confirm') }}
                        </KcButton>
                    </template>
                </KcModal>

                <!--
                    Rappel client : la plateforme compose le message, le
                    professionnel ajoute au besoin une precision libre.
                -->
                <KcModal
                    :open="pendingRelance !== null"
                    :title="t('pages.prestataire.relances.modal_title')"
                    :description="pendingRelance
                        ? t('pages.prestataire.relances.modal_description', {
                            client: pendingRelance.client,
                            service: pendingRelance.service,
                            date: pendingRelance.date,
                        })
                        : null"
                    size="md"
                    @close="cancelRelance"
                >
                    <KcTextarea
                        v-model="precision"
                        name="message"
                        rows="4"
                        :label="t('pages.prestataire.relances.label_message')"
                        :placeholder="t('pages.prestataire.relances.placeholder_message')"
                        :hint="t('pages.prestataire.relances.hint_message')"
                        maxlength="300"
                    />

                    <template #footer>
                        <KcButton variant="outline" :disabled="busyId !== null" @click="cancelRelance">
                            {{ t('pages.prestataire.common.cancel') }}
                        </KcButton>
                        <KcButton
                            variant="primary"
                            :loading="busyId === pendingRelance?.id"
                            :disabled="busyId !== null"
                            @click="confirmRelance"
                        >
                            <Send class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.prestataire.relances.action_confirm') }}
                        </KcButton>
                    </template>
                </KcModal>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
