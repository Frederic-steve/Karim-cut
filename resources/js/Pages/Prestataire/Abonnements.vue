<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { BadgeCheck, Check, Clock3, CreditCard, History, ShieldCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { t } from '@/utils/i18n';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcSwitch from '@/Components/KcSwitch.vue';

const props = defineProps({
    plans: Array,
    current: Object,
    history: Array,
});

const form = useForm({
    offre: 'free',
    moyen_paiement: 'orange_money',
    reference_paiement: '',
});

const pendingPlan = ref(null);
const previousOffre = ref(form.offre);

const fieldClass = 'w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10';

const selectedPlan = computed(() => (props.plans ?? []).find((plan) => plan.code === form.offre) ?? null);
const hasPending = computed(() => props.current?.statut === 'en_attente');
const hasPaidActive = computed(() => props.current?.statut === 'actif' && props.current?.offre !== 'free');
const freeAlreadyActive = computed(() => props.current?.statut === 'actif' && props.current?.offre === 'free' && form.offre === 'free');
const cannotSubmit = computed(() => form.processing || pendingPlan.value !== null || hasPending.value || hasPaidActive.value || freeAlreadyActive.value);
const isCurrentPlan = (code) => props.current?.offre === code;

/**
 * Selection d'une formule. Choisir une formule payante qui n'est pas la
 * formule en cours demande une confirmation explicite : la demande reste
 * en attente de confirmation et la soumission est bloquee tant que
 * l'utilisateur n'a pas repondu.
 */
function selectPlan(plan, active) {
    if (!active) {
        return;
    }

    const formulePayante = Number(plan.prix) > 0;
    const changementPayant = formulePayante && props.current?.offre !== plan.code;

    if (changementPayant) {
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
        onError: () => {
            // Les erreurs renvoyees par le serveur restent visibles dans la page.
        },
    });
}
</script>

<template>
    <Head :title="t('pages.prestataire.abonnements.head_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.prestataire.abonnements.eyebrow')"
                :title="t('pages.prestataire.abonnements.title')"
                :subtitle="t('pages.prestataire.abonnements.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('prestataire.dashboard')" variant="outline" size="lg">
                        {{ t('pages.prestataire.common.back_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcCard
                    v-if="props.current"
                    :title="t('pages.prestataire.abonnements.current.title')"
                    :subtitle="t('pages.prestataire.abonnements.current.subtitle')"
                >
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <Clock3 v-if="props.current.statut === 'en_attente'" class="mt-0.5 h-4 w-4 shrink-0 text-kc-warning" aria-hidden="true" />
                            <BadgeCheck v-else class="mt-0.5 h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                            <div>
                                <p class="text-sm font-black text-kc-text">{{ props.current.nom }} · {{ props.current.statut_label }}</p>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                                    {{ props.current.montant }}<span v-if="props.current.reference"> · {{ t('pages.prestataire.abonnements.current.reference', { reference: props.current.reference }) }}</span>
                                </p>
                            </div>
                        </div>
                        <KcBadge :variant="props.current.statut === 'en_attente' ? 'amber' : 'emerald'" dot>
                            {{ props.current.statut_label }}
                        </KcBadge>
                    </div>
                </KcCard>

                <section :aria-label="t('pages.prestataire.abonnements.plans.eyebrow')">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="kc-eyebrow">{{ t('pages.prestataire.abonnements.plans.eyebrow') }}</p>
                            <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">
                                {{ t('pages.prestataire.abonnements.plans.title') }}
                            </h2>
                        </div>
                        <p class="kc-label">{{ t('pages.prestataire.abonnements.plans.only_one') }}</p>
                    </div>

                    <KcAlert
                        v-if="hasPending || hasPaidActive"
                        variant="info"
                        :title="t('pages.prestataire.abonnements.plans.pending_title')"
                        class="mt-4"
                    >
                        {{ hasPending
                            ? t('pages.prestataire.abonnements.plans.pending_message')
                            : t('pages.prestataire.abonnements.plans.active_message') }}
                    </KcAlert>

                    <KcAlert
                        v-if="pendingPlan"
                        variant="error"
                        :title="t('pages.prestataire.abonnements.plans.change.title')"
                        class="mt-4"
                    >
                        <p>
                            {{ t('pages.prestataire.abonnements.plans.change.message', { nom: pendingPlan.nom, prix: pendingPlan.prix_formate, periode: pendingPlan.periode }) }}
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <KcButton
                                variant="danger"
                                size="sm"
                                @click="confirmPlanChange"
                            >
                                {{ t('pages.prestataire.abonnements.plans.change.confirm') }}
                            </KcButton>
                            <KcButton
                                variant="outline"
                                size="sm"
                                @click="cancelPlanChange"
                            >
                                {{ t('pages.prestataire.common.cancel') }}
                            </KcButton>
                        </div>
                    </KcAlert>

                    <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <KcCard
                            v-for="plan in props.plans"
                            :key="plan.code"
                            :featured="isCurrentPlan(plan.code)"
                            :padded="false"
                        >
                            <template #header>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="kc-label">{{ plan.nom }}</p>
                                        <p class="mt-2 font-display text-2xl font-black text-kc-text">
                                            {{ plan.prix_formate }}
                                        </p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ plan.periode }}</p>
                                    </div>
                                    <KcBadge v-if="isCurrentPlan(plan.code)" variant="dark" dot>
                                        {{ t('pages.prestataire.abonnements.plans.current_badge') }}
                                    </KcBadge>
                                </div>
                            </template>

                            <ul class="space-y-3 px-5 py-5 text-sm leading-6 text-kc-text-body sm:px-6">
                                <li v-for="avantage in plan.avantages" :key="avantage" class="flex gap-2">
                                    <Check class="mt-0.5 h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                                    <span>{{ avantage }}</span>
                                </li>
                            </ul>

                            <template #footer>
                                <KcSwitch
                                    :model-value="form.offre === plan.code"
                                    :id="`formule-${plan.code}`"
                                    :label="t('pages.prestataire.abonnements.plans.choose_label', { nom: plan.nom })"
                                    @update:model-value="(value) => selectPlan(plan, value)"
                                />
                            </template>
                        </KcCard>
                    </div>
                </section>

                <section class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <KcCard
                        :title="selectedPlan?.prix ? t('pages.prestataire.abonnements.payment.title') : t('pages.prestataire.abonnements.payment.free_title')"
                        :subtitle="selectedPlan?.prix ? t('pages.prestataire.abonnements.payment.subtitle') : t('pages.prestataire.abonnements.payment.free_subtitle')"
                    >
                        <form class="space-y-5" @submit.prevent="subscribe">
                            <template v-if="selectedPlan?.prix">
                                <KcSelect
                                    v-model="form.moyen_paiement"
                                    name="moyen_paiement"
                                    :label="t('pages.prestataire.abonnements.payment.label_moyen')"
                                    :error="form.errors.moyen_paiement"
                                    required
                                >
                                    <option value="orange_money">{{ t('moyen_paiement.orange_money') }}</option>
                                    <option value="mtn_momo">{{ t('moyen_paiement.mtn_momo') }}</option>
                                    <option value="virement">{{ t('moyen_paiement.virement') }}</option>
                                </KcSelect>

                                <KcField
                                    :label="t('pages.prestataire.abonnements.payment.label_reference')"
                                    for="reference_paiement"
                                    :error="form.errors.reference_paiement"
                                    required
                                >
                                    <input
                                        id="reference_paiement"
                                        v-model="form.reference_paiement"
                                        name="reference_paiement"
                                        type="text"
                                        maxlength="120"
                                        autocomplete="off"
                                        required
                                        :placeholder="t('pages.prestataire.abonnements.payment.placeholder_reference')"
                                        :class="fieldClass"
                                        :aria-invalid="form.errors.reference_paiement ? 'true' : undefined"
                                    />
                                </KcField>
                            </template>

                            <p v-if="form.errors.offre" class="text-sm text-kc-danger">{{ form.errors.offre }}</p>

                            <KcButton type="submit" variant="primary" size="lg" :loading="form.processing" :disabled="cannotSubmit">
                                {{ form.processing
                                    ? t('pages.prestataire.abonnements.payment.sending')
                                    : (selectedPlan?.prix
                                        ? t('pages.prestataire.abonnements.payment.request_plan', { nom: selectedPlan.nom })
                                        : t('pages.prestataire.abonnements.payment.activate_plan', { nom: selectedPlan?.nom ?? t('pages.prestataire.abonnements.payment.free_offer') })) }}
                            </KcButton>
                        </form>
                    </KcCard>

                    <aside class="self-start rounded-lg border border-kc-warning-border bg-kc-warning-soft p-5 text-sm leading-6 text-kc-text-body">
                        <h2 class="flex items-center gap-2 text-sm font-black text-kc-text">
                            <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.prestataire.abonnements.payment.secure_title') }}
                        </h2>
                        <p class="mt-2">
                            {{ t('pages.prestataire.abonnements.payment.secure_message') }}
                        </p>
                        <p class="mt-3 text-xs text-kc-text-muted">{{ t('pages.prestataire.abonnements.payment.pin_warning') }}</p>
                    </aside>
                </section>

                <section v-if="props.history && props.history.length">
                    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <p class="kc-eyebrow">
                                <History class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.prestataire.abonnements.history.eyebrow') }}
                            </p>
                            <h2 class="mt-2 font-display text-xl font-black leading-tight text-kc-text">{{ t('pages.prestataire.abonnements.history.title') }}</h2>
                        </div>
                        <KcBadge variant="neutral">
                            <CreditCard class="h-3 w-3" aria-hidden="true" />
                            {{ props.history.length }}
                        </KcBadge>
                    </div>

                    <div class="divide-y divide-kc-border rounded-lg border border-kc-border bg-kc-surface px-5 shadow-sm">
                        <div
                            v-for="item in props.history"
                            :key="item.id"
                            class="flex flex-wrap items-center justify-between gap-3 py-4 text-sm"
                        >
                            <div>
                                <span class="font-bold text-kc-text">{{ item.nom }}</span>
                                <span class="ml-3 text-kc-text-subtle">{{ item.created_at }}</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="font-bold text-kc-text-strong">{{ item.montant }}</span>
                                <span class="text-kc-text-muted">{{ item.statut_label }}</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
