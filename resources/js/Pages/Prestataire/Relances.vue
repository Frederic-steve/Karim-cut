<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { BellRing, CalendarClock, History, Send } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { t } from '@/utils/i18n';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { pushToast } from '@/utils/toaster';

const props = defineProps({
    /** Reservations a venir, releve par le serveur. */
    commandes: Array,
    /** Historique des rappels deja envoyes. */
    relances: Array,
});

const busyId = ref(null);
const pending = ref(null);
const precision = ref('');

const rendezVous = computed(() => props.commandes ?? []);
const historique = computed(() => props.relances ?? []);

const STATUT_VARIANTS = {
    en_attente: 'amber',
    confirmee: 'emerald',
};

function statutVariant(statut) {
    return STATUT_VARIANTS[statut] ?? 'neutral';
}

/**
 * Ouvre la modale de rappel pour une reservation.
 *
 * Le message libre est facultatif : la plateforme compose seule le rappel
 * (date, prestation, prix, salon).
 */
function requestRelance(commande) {
    pending.value = commande;
    precision.value = '';
}

function cancelRelance() {
    pending.value = null;
    precision.value = '';
}

function confirmRelance() {
    if (!pending.value) {
        return;
    }

    const commande = pending.value;
    busyId.value = commande.id;

    router.post(route('prestataire.relances.store', commande.id), { message: precision.value }, {
        preserveScroll: true,
        onSuccess: () => {
            pending.value = null;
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
    <Head :title="t('pages.prestataire.relances.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.relances.eyebrow')"
                :title="t('pages.prestataire.relances.title')"
                :subtitle="t('pages.prestataire.relances.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.commandes')" variant="outline" size="lg">
                        {{ t('pages.prestataire.relances.action_commandes') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <KcCard
                    :title="t('pages.prestataire.relances.upcoming_title')"
                    :subtitle="t('pages.prestataire.relances.upcoming_subtitle')"
                >
                    <template v-if="rendezVous.length">
                        <ul class="space-y-3">
                            <li
                                v-for="commande in rendezVous"
                                :key="commande.id"
                                class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-black text-kc-text">{{ commande.client }}</p>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ commande.service }}</p>
                                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-kc-text-subtle">
                                        <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                        {{ commande.date }}
                                        · {{ commande.montant }}
                                    </p>
                                    <p v-if="commande.derniere_relance" class="mt-1 text-xs text-kc-text-subtle">
                                        {{ t('pages.prestataire.relances.last_reminder', { date: commande.derniere_relance }) }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-3">
                                    <KcBadge :variant="statutVariant(commande.statut)" dot>
                                        {{ commande.statut_libelle }}
                                    </KcBadge>

                                    <KcButton
                                        v-if="commande.relance_possible"
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestRelance(commande)"
                                    >
                                        <BellRing class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.prestataire.relances.action_remind') }}
                                    </KcButton>

                                    <span v-else class="text-xs font-bold uppercase tracking-label text-kc-text-subtle">
                                        {{ t('pages.prestataire.relances.already_sent') }}
                                    </span>
                                </div>
                            </li>
                        </ul>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.prestataire.relances.empty_title')"
                        :description="t('pages.prestataire.relances.empty_description')"
                    >
                        <template #icon>
                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </KcCard>

                <KcCard
                    :title="t('pages.prestataire.relances.history_title')"
                    :subtitle="t('pages.prestataire.relances.history_subtitle')"
                >
                    <template v-if="historique.length">
                        <ul class="space-y-4">
                            <li
                                v-for="relance in historique"
                                :key="relance.id"
                                class="rounded-lg border border-kc-border bg-kc-surface-2 p-4"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-sm font-black text-kc-text">{{ relance.client }}</p>
                                    <p class="inline-flex items-center gap-1.5 text-xs text-kc-text-subtle">
                                        <History class="h-4 w-4" aria-hidden="true" />
                                        {{ relance.envoye_le }}
                                    </p>
                                </div>

                                <p class="mt-1 text-xs text-kc-text-subtle">
                                    {{ t('pages.prestataire.relances.appointment_on', { date: relance.date_rendez_vous }) }}
                                </p>

                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ relance.message }}</p>
                            </li>
                        </ul>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.prestataire.relances.empty_history_title')"
                        :description="t('pages.prestataire.relances.empty_history_description')"
                    >
                        <template #icon>
                            <History class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </KcCard>

                <div class="flex items-start gap-3 rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-kc-accent-soft text-kc-accent">
                        <BellRing class="h-4 w-4" aria-hidden="true" />
                    </span>
                    <p class="text-sm leading-6 text-kc-text-muted">
                        {{ t('pages.prestataire.relances.help_text') }}
                    </p>
                </div>
            </div>
        </div>

        <!--
            Rappel : le message est compose par la plateforme. Le
            professionnel peut seulement y ajouter une precision libre.
        -->
        <KcModal
            :open="pending !== null"
            size="md"
            :title="t('pages.prestataire.relances.modal_title')"
            :description="pending
                ? t('pages.prestataire.relances.modal_description', {
                    client: pending.client,
                    service: pending.service,
                    date: pending.date,
                })
                : null"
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
                    :loading="busyId === pending?.id"
                    :disabled="busyId !== null"
                    @click="confirmRelance"
                >
                    <Send class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.prestataire.relances.action_confirm') }}
                </KcButton>
            </template>
        </KcModal>
    </AuthenticatedLayout>
</template>
