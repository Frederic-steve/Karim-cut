<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { BadgeCheck, LayoutDashboard, Sparkles, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { formatCurrency } from '@/utils/currency';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { pushToast } from '@/utils/toaster';
import { t, tc } from '@/utils/i18n';
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    summary: Object,
    abonnements: Object,
});

const busyId = ref(null);
const pendingRefusal = ref(null);

/**
 * Le backend renvoie deja un montant formate ("12 000 FCFA") :
 * on le normalise avec l'utilitaire de devise pour un affichage homogene.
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
 * Les libelles de formules proviennent de la configuration serveur
 * (config/abonnements.php) : on regroupe les abonnements par formule.
 */
const formules = computed(() => {
    const regroupement = new Map();

    for (const abonnement of props.abonnements?.data ?? []) {
        const nom = abonnement.offre ?? '—';

        if (!regroupement.has(nom)) {
            regroupement.set(nom, { nom, total: 0, actifs: 0, en_attente: 0, refuse: 0, expire: 0 });
        }

        const entree = regroupement.get(nom);

        entree.total += 1;

        if (abonnement.statut === 'actif') {
            entree.actifs += 1;
        } else if (abonnement.statut === 'en_attente') {
            entree.en_attente += 1;
        } else if (abonnement.statut === 'refuse') {
            entree.refuse += 1;
        } else if (abonnement.statut === 'expire') {
            entree.expire += 1;
        }
    }

    return Array.from(regroupement.values()).sort((a, b) => b.actifs - a.actifs || b.total - a.total);
});

/**
 * Statut d'une formule, deduit des abonnements qui lui appartiennent.
 */
function formuleStatut(formule) {
    if (formule.actifs > 0) {
        return 'actif';
    }

    if (formule.en_attente > 0) {
        return 'en_attente';
    }

    if (formule.refuse > 0) {
        return 'refuse';
    }

    return 'expire';
}

function moderate(subscription, statut) {
    busyId.value = subscription.id;

    router.patch(route('super-admin.abonnements.update', subscription.id), { statut }, {
        preserveScroll: true,
        onSuccess: () => {
            pendingRefusal.value = null;
        },
        onError: () => {
            pushToast('error', t('pages.superadmin.abonnements.error_update'));
        },
        onFinish: () => {
            busyId.value = null;
        },
    });
}

/**
 * Refuser une demande est irreversible : une confirmation explicite est
 * demandee avant l'envoi de la requete.
 */
function requestRefusal(subscription) {
    pendingRefusal.value = subscription;
}

function cancelRefusal() {
    pendingRefusal.value = null;
}

function confirmRefusal() {
    if (!pendingRefusal.value) {
        return;
    }

    moderate(pendingRefusal.value, 'refuse');
}
</script>

<template>
    <Head :title="t('pages.superadmin.abonnements.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.abonnements.title')"
                :subtitle="t('pages.superadmin.abonnements.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.abonnements.action_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-3" :aria-label="t('pages.superadmin.abonnements.aria_stats')">
                    <KcStat :label="t('pages.superadmin.abonnements.stat_pending')" :value="props.summary.pending" tone="warning">
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.abonnements.stat_active')" :value="props.summary.active" tone="success">
                        <template #icon>
                            <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.abonnements.stat_monthly_revenue')" :value="montantLabel(props.summary.monthly_revenue)" tone="brand">
                        <template #icon>
                            <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <section :aria-label="t('pages.superadmin.abonnements.aria_formules')" class="space-y-4">
                    <div>
                        <p class="kc-eyebrow">{{ t('pages.superadmin.abonnements.eyebrow_formules') }}</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">
                            {{ t('pages.superadmin.abonnements.formules_title') }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                            {{ t('pages.superadmin.abonnements.formules_subtitle') }}
                        </p>
                    </div>

                    <div v-if="formules.length" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        <KcCard
                            v-for="formule in formules"
                            :key="formule.nom"
                            :featured="formule.actifs > 0"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <h3 class="text-base font-black leading-tight text-kc-text">{{ formule.nom }}</h3>

                                <KcBadge :variant="statutVariant(formuleStatut(formule), 'abonnement')" dot>
                                    {{ statutLabel(formuleStatut(formule), 'abonnement') }}
                                </KcBadge>
                            </div>

                            <p class="mt-3 text-sm leading-6 text-kc-text-muted">
                                {{ tc('pages.superadmin.abonnements.formule_total', formule.total) }}
                            </p>

                            <p class="mt-1 text-xs text-kc-text-subtle">
                                {{ tc('pages.superadmin.abonnements.formule_actifs', formule.actifs) }} ·
                                {{ tc('pages.superadmin.abonnements.formule_en_attente', formule.en_attente) }}
                            </p>
                        </KcCard>
                    </div>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.abonnements.empty_formules_title')"
                        :description="t('pages.superadmin.abonnements.empty_formules_description')"
                    >
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>
                </section>

                <section :aria-label="t('pages.superadmin.abonnements.aria_demandes')">
                    <div class="mb-4">
                        <p class="kc-eyebrow">{{ t('pages.superadmin.abonnements.moderation_eyebrow') }}</p>
                        <h2 class="mt-2 text-lg font-black leading-tight text-kc-text">
                            {{ t('pages.superadmin.abonnements.moderation_title') }}
                        </h2>
                        <p class="mt-1 text-sm leading-6 text-kc-text-muted">
                            {{ t('pages.superadmin.abonnements.moderation_subtitle') }}
                        </p>
                    </div>

                    <KcAlert
                        v-if="pendingRefusal"
                        variant="error"
                        :title="t('pages.superadmin.abonnements.refusal_title')"
                        class="mb-6"
                    >
                        <p>
                            {{ t('pages.superadmin.abonnements.refusal_text', {
                                offre: pendingRefusal.offre,
                                prestataire: pendingRefusal.prestataire,
                            }) }}
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <KcButton
                                variant="danger"
                                size="sm"
                                :loading="busyId === pendingRefusal.id"
                                :disabled="busyId !== null"
                                @click="confirmRefusal"
                            >
                                {{ t('pages.superadmin.abonnements.action_confirm_refusal') }}
                            </KcButton>
                            <KcButton
                                variant="outline"
                                size="sm"
                                :disabled="busyId !== null"
                                @click="cancelRefusal"
                            >
                                {{ t('pages.superadmin.abonnements.action_cancel') }}
                            </KcButton>
                        </div>
                    </KcAlert>

                    <template v-if="props.abonnements?.data?.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.abonnements.caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_provider') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_formule') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_payment_ref') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_amount') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_request') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.abonnements.col_action') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="item in props.abonnements.data"
                                    :key="item.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ item.prestataire }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ item.email }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-text-strong">{{ item.offre }}</td>
                                    <td class="px-4 py-4">
                                        <p class="text-sm capitalize text-kc-text-body">{{ item.moyen_paiement }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ item.reference }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ montantLabel(item.montant) }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(item.statut, 'abonnement')" dot>
                                            {{ statutLabel(item.statut, 'abonnement') }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ item.date }}</td>
                                    <td class="px-4 py-4 text-right">
                                        <div v-if="item.modifiable" class="flex flex-wrap justify-end gap-2">
                                            <KcButton
                                                type="button"
                                                variant="dark"
                                                size="sm"
                                                :loading="busyId === item.id"
                                                :disabled="busyId !== null"
                                                @click="moderate(item, 'actif')"
                                            >
                                                <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                                <span>{{ t('pages.superadmin.abonnements.action_validate') }}</span>
                                            </KcButton>
                                            <KcButton
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                :disabled="busyId !== null"
                                                @click="requestRefusal(item)"
                                            >
                                                <X class="h-4 w-4" aria-hidden="true" />
                                                <span>{{ t('pages.superadmin.abonnements.action_refuse') }}</span>
                                            </KcButton>
                                        </div>
                                        <span v-else class="text-xs font-bold uppercase tracking-label text-kc-text-subtle">—</span>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="item in props.abonnements.data"
                                :key="item.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ item.prestataire }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ item.email }}</p>
                                    </div>

                                    <KcBadge :variant="statutVariant(item.statut, 'abonnement')" dot>
                                        {{ statutLabel(item.statut, 'abonnement') }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.abonnements.label_formule') }}</dt>
                                        <dd class="text-right font-bold text-kc-text-strong">{{ item.offre }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.abonnements.label_payment') }}</dt>
                                        <dd class="text-right capitalize text-kc-text-body">{{ item.moyen_paiement }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.abonnements.label_reference') }}</dt>
                                        <dd class="text-right break-all text-kc-text-subtle">{{ item.reference }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.abonnements.label_amount') }}</dt>
                                        <dd class="text-right font-black text-kc-text">{{ montantLabel(item.montant) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.abonnements.label_request') }}</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ item.date }}</dd>
                                    </div>
                                </dl>

                                <div v-if="item.modifiable" class="mt-4 flex flex-wrap gap-2">
                                    <KcButton
                                        type="button"
                                        variant="dark"
                                        size="sm"
                                        :loading="busyId === item.id"
                                        :disabled="busyId !== null"
                                        @click="moderate(item, 'actif')"
                                    >
                                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.abonnements.action_validate') }}
                                    </KcButton>
                                    <KcButton
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        :disabled="busyId !== null"
                                        @click="requestRefusal(item)"
                                    >
                                        <X class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.abonnements.action_refuse') }}
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.abonnements.empty_title')"
                        :description="t('pages.superadmin.abonnements.empty_description')"
                    >
                        <template #icon>
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>

                    <KcPagination
                        v-if="props.abonnements?.data?.length"
                        class="mt-6"
                        :paginator="props.abonnements"
                    />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
