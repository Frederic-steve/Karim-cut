<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Check, Clock3, RefreshCw, ShieldCheck, Smartphone } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { t, tc } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcRadioCard from '@/Components/KcRadioCard.vue';
import KcSelect from '@/Components/KcSelect.vue';

const props = defineProps({
    plans: Array,
    current: Object,
    history: Array,
    /** Paiement automatique disponible (compte marchand branche). */
    paiementAutomatique: { type: Boolean, default: false },
    operateurs: { type: Array, default: () => [] },
    /** Numeros Mobile Money de la plateforme, pour le parcours manuel. */
    canauxPlateforme: { type: Array, default: () => [] },
    paiementEnCours: { type: Object, default: null },
});

const form = useForm({
    // La formule en cours est preselectionnee : la page montre d'abord ce qui est actif.
    offre: props.current?.statut === 'actif' ? props.current.offre : 'free',
    moyen_paiement: props.canauxPlateforme[0]?.value ?? 'orange_money',
    reference_paiement: '',
});

const autoForm = useForm({
    offre: '',
    operateur: props.operateurs[0]?.value ?? 'mtn_momo',
    numero: '',
});

const pendingPlan = ref(null);
const previousOffre = ref(form.offre);

const selectedPlan = computed(() => (props.plans ?? []).find((plan) => plan.code === form.offre) ?? null);
const isPaid = computed(() => Number(selectedPlan.value?.prix ?? 0) > 0);
const hasPending = computed(() => props.current?.statut === 'en_attente');
const hasPaidActive = computed(() => props.current?.statut === 'actif' && props.current?.offre !== 'free');
const freeAlreadyActive = computed(() => props.current?.statut === 'actif' && props.current?.offre === 'free' && form.offre === 'free');
const blocked = computed(() => pendingPlan.value !== null || hasPending.value || hasPaidActive.value);
const cannotSubmit = computed(() => form.processing || blocked.value || freeAlreadyActive.value);
const cannotPay = computed(() => autoForm.processing || blocked.value || !isPaid.value);
const isCurrentPlan = (code) => props.current?.offre === code && props.current?.statut === 'actif';

/** Numero de la plateforme pour l'operateur choisi (parcours manuel). */
const numeroPlateforme = computed(() => props.canauxPlateforme.find((canal) => canal.value === form.moyen_paiement) ?? null);

/**
 * Choisir une formule payante differente de la formule en cours demande
 * une confirmation explicite, annulable.
 */
function selectPlan(plan) {
    if (form.offre === plan.code) {
        return;
    }

    if (Number(plan.prix) > 0 && props.current?.offre !== plan.code) {
        if (pendingPlan.value === null) {
            previousOffre.value = form.offre;
        }

        pendingPlan.value = plan;
    }

    form.offre = plan.code;
}

function confirmPlanChange() {
    pendingPlan.value = null;
}

function cancelPlanChange() {
    form.offre = previousOffre.value;
    pendingPlan.value = null;
}

function subscribe() {
    form.post(route('prestataire.abonnements.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('reference_paiement'),
    });
}

function payAutomatically() {
    autoForm.offre = form.offre;
    autoForm.post(route('prestataire.abonnements.paiement'), {
        preserveScroll: true,
        onSuccess: () => autoForm.reset('numero'),
    });
}

function refresh() {
    router.reload({ preserveScroll: true });
}
</script>

<template>
    <Head :title="t('pages.prestataire.abonnements.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.prestataire.abonnements.title')"
                :subtitle="t('pages.prestataire.abonnements.subtitle')"
            />
        </template>

        <div class="space-y-10">
            <!-- Formule en cours : nom, statut et echeance en un coup d'oeil. -->
            <section
                v-if="props.current"
                class="flex flex-col gap-4 rounded-xl border border-kc-border bg-kc-surface p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6"
                :aria-label="t('pages.prestataire.abonnements.current.title')"
            >
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-kc-accent-soft text-kc-accent-strong">
                        <Clock3 v-if="props.current.statut === 'en_attente'" class="h-5 w-5" aria-hidden="true" />
                        <BadgeCheck v-else class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <div>
                        <p class="text-sm text-kc-text-muted">{{ t('pages.prestataire.abonnements.current.title') }}</p>
                        <p class="mt-0.5 text-lg font-semibold text-kc-text">
                            {{ props.current.nom }}
                            <span class="tabular whitespace-nowrap font-normal text-kc-text-muted">· {{ props.current.montant }}</span>
                        </p>
                        <p class="mt-1 text-sm text-kc-text-subtle">
                            <template v-if="props.current.fin">{{ t('pages.prestataire.abonnements.current.ends', { date: props.current.fin }) }}</template>
                            <template v-else-if="props.current.statut === 'actif'">{{ t('pages.prestataire.abonnements.current.no_end') }}</template>
                            <template v-if="props.current.reference"> · {{ t('pages.prestataire.abonnements.current.reference', { reference: props.current.reference }) }}</template>
                        </p>
                    </div>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <KcBadge :variant="props.current.statut === 'en_attente' ? 'amber' : 'emerald'" dot>
                        {{ props.current.statut_label }}
                    </KcBadge>
                    <p v-if="props.current.jours_restants !== null && props.current.jours_restants !== undefined" class="tabular text-sm font-medium text-kc-text-body">
                        {{ tc('pages.prestataire.abonnements.current.days_left', props.current.jours_restants) }}
                    </p>
                </div>
            </section>

            <KcAlert
                v-if="props.paiementEnCours"
                variant="info"
                :title="t('pages.prestataire.abonnements.payment.pending_auto_title')"
            >
                <p>{{ t('pages.prestataire.abonnements.payment.pending_auto_message', props.paiementEnCours) }}</p>
                <KcButton class="mt-3" variant="outline" size="sm" @click="refresh">
                    <RefreshCw class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.prestataire.abonnements.payment.refresh') }}
                </KcButton>
            </KcAlert>

            <KcAlert
                v-else-if="hasPending || hasPaidActive"
                variant="info"
                :title="t('pages.prestataire.abonnements.plans.pending_title')"
            >
                {{ hasPending
                    ? t('pages.prestataire.abonnements.plans.pending_message')
                    : t('pages.prestataire.abonnements.plans.active_message') }}
            </KcAlert>

            <!-- Formules : une carte par offre, le prix en premier. -->
            <section aria-labelledby="titre-formules">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 id="titre-formules" class="font-display text-xl font-medium leading-tight text-kc-text">
                        {{ t('pages.prestataire.abonnements.plans.title') }}
                    </h2>
                    <p class="text-sm text-kc-text-muted">{{ t('pages.prestataire.abonnements.plans.only_one') }}</p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" role="radiogroup" :aria-label="t('pages.prestataire.abonnements.plans.title')">
                    <button
                        v-for="plan in props.plans"
                        :key="plan.code"
                        type="button"
                        role="radio"
                        :aria-checked="form.offre === plan.code"
                        class="flex h-full flex-col rounded-xl border bg-kc-surface p-5 text-left transition-colors duration-fast"
                        :class="form.offre === plan.code
                            ? 'border-kc-accent ring-1 ring-kc-accent'
                            : 'border-kc-border hover:border-kc-field'"
                        @click="selectPlan(plan)"
                    >
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-base font-semibold text-kc-text">{{ plan.nom }}</span>
                            <KcBadge v-if="isCurrentPlan(plan.code)" variant="dark">
                                {{ t('pages.prestataire.abonnements.plans.current_badge') }}
                            </KcBadge>
                            <span
                                v-else
                                class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border"
                                :class="form.offre === plan.code ? 'border-kc-accent bg-kc-accent text-kc-accent-contrast' : 'border-kc-field'"
                                aria-hidden="true"
                            >
                                <Check v-if="form.offre === plan.code" class="h-3 w-3" />
                            </span>
                        </span>
                        <span class="mt-4 flex items-baseline gap-1.5">
                            <span class="tabular whitespace-nowrap text-2xl font-semibold text-kc-text">{{ plan.prix_formate }}</span>
                            <span v-if="Number(plan.prix) > 0" class="text-sm text-kc-text-subtle">{{ t('pages.prestataire.abonnements.payment.per_period', { periode: plan.periode }) }}</span>
                        </span>
                        <span class="mt-4 block border-t border-kc-border pt-4">
                            <span v-for="avantage in plan.avantages" :key="avantage" class="flex gap-2 py-1 text-sm leading-6 text-kc-text-body">
                                <Check class="mt-1 h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                                <span>{{ avantage }}</span>
                            </span>
                        </span>
                    </button>
                </div>

                <KcModal
                    :open="pendingPlan !== null"
                    :title="t('pages.prestataire.abonnements.plans.change.title')"
                    :description="pendingPlan
                        ? t('pages.prestataire.abonnements.plans.change.message', {
                            nom: pendingPlan.nom,
                            prix: pendingPlan.prix_formate,
                            periode: pendingPlan.periode,
                        })
                        : null"
                    size="md"
                    @close="cancelPlanChange"
                >
                    <template #footer>
                        <KcButton variant="outline" @click="cancelPlanChange">
                            {{ t('pages.prestataire.common.cancel') }}
                        </KcButton>
                        <KcButton variant="primary" @click="confirmPlanChange">
                            {{ t('pages.prestataire.abonnements.plans.change.confirm') }}
                        </KcButton>
                    </template>
                </KcModal>
            </section>

            <!-- Paiement : recapitulatif a droite, etapes a gauche. -->
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]" aria-labelledby="titre-paiement">
                <div class="rounded-xl border border-kc-border bg-kc-surface p-5 sm:p-6">
                    <h2 id="titre-paiement" class="text-lg font-semibold text-kc-text">
                        {{ !isPaid
                            ? t('pages.prestataire.abonnements.payment.free_title')
                            : (props.paiementAutomatique
                                ? t('pages.prestataire.abonnements.payment.auto_title')
                                : t('pages.prestataire.abonnements.payment.title')) }}
                    </h2>

                    <!-- Offre gratuite : activation immediate. -->
                    <form v-if="!isPaid" class="mt-4 space-y-4" @submit.prevent="subscribe">
                        <p class="text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.free_subtitle') }}</p>
                        <p v-if="form.errors.offre" class="text-sm text-kc-danger">{{ form.errors.offre }}</p>
                        <KcButton type="submit" variant="primary" size="lg" :loading="form.processing" :disabled="cannotSubmit">
                            {{ t('pages.prestataire.abonnements.payment.activate_plan', { nom: selectedPlan?.nom ?? t('pages.prestataire.abonnements.payment.free_offer') }) }}
                        </KcButton>
                    </form>

                    <!-- Paiement automatique : operateur, numero, validation sur le telephone. -->
                    <form v-else-if="props.paiementAutomatique" class="mt-4 space-y-5" @submit.prevent="payAutomatically">
                        <p class="text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.auto_help') }}</p>

                        <fieldset>
                            <legend class="kc-label">{{ t('pages.prestataire.abonnements.payment.label_operateur') }}</legend>
                            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <KcRadioCard
                                    v-for="operateur in props.operateurs"
                                    :key="operateur.value"
                                    v-model="autoForm.operateur"
                                    :value="operateur.value"
                                    name="operateur"
                                >
                                    <template #title>{{ operateur.label }}</template>
                                </KcRadioCard>
                            </div>
                            <p v-if="autoForm.errors.operateur" class="mt-2 text-sm text-kc-danger">{{ autoForm.errors.operateur }}</p>
                        </fieldset>

                        <KcInput
                            id="numero_mobile_money"
                            v-model="autoForm.numero"
                            name="numero"
                            type="tel"
                            inputmode="numeric"
                            autocomplete="tel"
                            maxlength="20"
                            required
                            :label="t('pages.prestataire.abonnements.payment.label_numero')"
                            :hint="t('pages.prestataire.abonnements.payment.hint_numero')"
                            :error="autoForm.errors.numero"
                        />

                        <p v-if="autoForm.errors.offre" class="text-sm text-kc-danger">{{ autoForm.errors.offre }}</p>

                        <KcButton type="submit" variant="primary" size="lg" :loading="autoForm.processing" :disabled="cannotPay">
                            <Smartphone class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.prestataire.abonnements.payment.pay', { montant: selectedPlan?.prix_formate }) }}
                        </KcButton>
                    </form>

                    <!-- Parcours manuel : transfert vers la plateforme, puis reference. -->
                    <form v-else class="mt-5" @submit.prevent="subscribe">
                        <ol class="space-y-6">
                            <li class="flex gap-4">
                                <span class="tabular flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-kc-inverse text-sm font-semibold text-kc-inverse-text" aria-hidden="true">1</span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-kc-text">{{ t('pages.prestataire.abonnements.payment.manual_step1', { montant: selectedPlan?.prix_formate }) }}</p>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.manual_step1_help') }}</p>

                                    <div v-if="props.canauxPlateforme.length" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <KcRadioCard
                                            v-for="canal in props.canauxPlateforme"
                                            :key="canal.value"
                                            v-model="form.moyen_paiement"
                                            :value="canal.value"
                                            name="moyen_paiement"
                                        >
                                            <template #title><span class="tabular text-lg tracking-wide">{{ canal.numero }}</span></template>
                                            <template #description>{{ t('pages.prestataire.abonnements.payment.platform_number', { operateur: canal.label }) }}</template>
                                        </KcRadioCard>
                                    </div>
                                    <template v-else>
                                        <KcAlert class="mt-3" variant="warning">{{ t('pages.prestataire.abonnements.payment.no_numbers') }}</KcAlert>
                                        <KcSelect
                                            v-model="form.moyen_paiement"
                                            class="mt-3"
                                            name="moyen_paiement"
                                            :label="t('pages.prestataire.abonnements.payment.label_moyen')"
                                            :error="form.errors.moyen_paiement"
                                            required
                                        >
                                            <option value="orange_money">{{ t('moyen_paiement.orange_money') }}</option>
                                            <option value="mtn_momo">{{ t('moyen_paiement.mtn_momo') }}</option>
                                            <option value="virement">{{ t('moyen_paiement.virement') }}</option>
                                        </KcSelect>
                                    </template>
                                    <p v-if="form.errors.moyen_paiement && props.canauxPlateforme.length" class="mt-2 text-sm text-kc-danger">{{ form.errors.moyen_paiement }}</p>
                                </div>
                            </li>
                            <li class="flex gap-4">
                                <span class="tabular flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-kc-inverse text-sm font-semibold text-kc-inverse-text" aria-hidden="true">2</span>
                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold text-kc-text">{{ t('pages.prestataire.abonnements.payment.manual_step2') }}</p>
                                    <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.manual_step2_help') }}</p>
                                    <KcInput
                                        id="reference_paiement"
                                        v-model="form.reference_paiement"
                                        class="mt-3"
                                        name="reference_paiement"
                                        type="text"
                                        maxlength="120"
                                        autocomplete="off"
                                        required
                                        :label="t('pages.prestataire.abonnements.payment.label_reference')"
                                        :placeholder="t('pages.prestataire.abonnements.payment.placeholder_reference')"
                                        :error="form.errors.reference_paiement"
                                    />
                                </div>
                            </li>
                        </ol>

                        <p v-if="form.errors.offre" class="mt-4 text-sm text-kc-danger">{{ form.errors.offre }}</p>

                        <KcButton type="submit" class="mt-6" variant="primary" size="lg" :loading="form.processing" :disabled="cannotSubmit">
                            {{ form.processing
                                ? t('pages.prestataire.abonnements.payment.sending')
                                : t('pages.prestataire.abonnements.payment.request_plan', { nom: selectedPlan?.nom }) }}
                        </KcButton>
                    </form>
                </div>

                <aside class="space-y-4 self-start">
                    <div class="rounded-xl border border-kc-border bg-kc-surface p-5">
                        <p class="text-sm text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.step_plan') }}</p>
                        <p class="mt-1 font-semibold text-kc-text">{{ selectedPlan?.nom }}</p>
                        <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-kc-border pt-4">
                            <span class="text-sm text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.total') }}</span>
                            <span class="tabular whitespace-nowrap text-xl font-semibold text-kc-text">{{ selectedPlan?.prix_formate }}</span>
                        </div>
                        <p v-if="isPaid" class="mt-1 text-right text-sm text-kc-text-subtle">{{ t('pages.prestataire.abonnements.payment.per_period', { periode: selectedPlan?.periode }) }}</p>
                    </div>

                    <div v-if="isPaid" class="rounded-xl border border-kc-border bg-kc-surface-2 p-5 text-sm leading-6 text-kc-text-body">
                        <p class="flex items-center gap-2 font-semibold text-kc-text">
                            <ShieldCheck class="h-4 w-4 text-kc-success" aria-hidden="true" />
                            {{ t('pages.prestataire.abonnements.payment.secure_title') }}
                        </p>
                        <p class="mt-2">
                            {{ props.paiementAutomatique
                                ? t('pages.prestataire.abonnements.payment.secure_message_auto')
                                : t('pages.prestataire.abonnements.payment.secure_message') }}
                        </p>
                        <p class="mt-3 font-medium text-kc-warning">{{ t('pages.prestataire.abonnements.payment.pin_warning') }}</p>
                    </div>
                </aside>
            </section>

            <section v-if="props.history && props.history.length" aria-labelledby="titre-historique">
                <h2 id="titre-historique" class="font-display text-xl font-medium leading-tight text-kc-text">{{ t('pages.prestataire.abonnements.history.title') }}</h2>

                <ul class="mt-4 divide-y divide-kc-border rounded-xl border border-kc-border bg-kc-surface">
                    <li
                        v-for="item in props.history"
                        :key="item.id"
                        class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1 px-5 py-4 text-sm"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold text-kc-text">{{ item.nom }}</p>
                            <p class="text-kc-text-subtle">
                                {{ item.created_at }}<template v-if="item.fin"> · {{ t('pages.prestataire.abonnements.current.ends', { date: item.fin }) }}</template>
                            </p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="tabular whitespace-nowrap font-semibold text-kc-text">{{ item.montant }}</span>
                            <KcBadge :variant="item.statut === 'actif' ? 'emerald' : (item.statut === 'en_attente' ? 'amber' : 'neutral')">{{ item.statut_label }}</KcBadge>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
