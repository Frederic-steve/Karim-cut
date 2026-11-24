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
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcStat from '@/Components/KcStat.vue';
import KcTable from '@/Components/KcTable.vue';
import { t } from '@/utils/i18n';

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
    { value: '', label: t('pages.superadmin.reversements.filter_status_all') },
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
                pushToast('success', t('pages.superadmin.reversements.success_transferred'));
            },
            onError: (errors) => {
                pushToast('error', errors?.numero_destinataire ?? t('pages.superadmin.reversements.error_update'));
            },
            onFinish: () => {
                busyId.value = null;
            },
        },
    );
}
</script>

<template>
    <Head :title="t('pages.superadmin.reversements.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.reversements.title')"
                :subtitle="t('pages.superadmin.reversements.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.reversements.action_dashboard') }}
                    </KcButton>
                    <KcButton variant="primary" :href="route('super-admin.paiements')">
                        <Banknote class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.reversements.action_payments') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <KcAlert variant="info" :title="t('pages.superadmin.reversements.alert_title')">
                    <p>
                        {{ t('pages.superadmin.reversements.alert_text') }}
                    </p>
                </KcAlert>

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" :aria-label="t('pages.superadmin.reversements.aria_stats')">
                    <KcStat
                        :label="t('pages.superadmin.reversements.stat_to_transfer')"
                        :value="props.summary.a_virer"
                        :hint="t('pages.superadmin.reversements.hint_pending', { count: props.summary.a_virer_count })"
                        tone="warning"
                    >
                        <template #icon>
                            <ArrowLeftRight class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.reversements.stat_transferred')" :value="props.summary.vire" tone="success">
                        <template #icon>
                            <CheckCheck class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.reversements.stat_commissions')" :value="props.summary.commissions" tone="brand">
                        <template #icon>
                            <Percent class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.reversements.stat_tracked')" :value="props.virements?.total ?? 0" tone="neutral">
                        <template #icon>
                            <Wallet class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <form
                    class="grid gap-5 rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm lg:grid-cols-[16rem_auto] lg:items-end"
                    @submit.prevent="filtrer"
                >
                    <KcSelect
                        v-model="form.statut"
                        id="reversements-statut"
                        :label="t('pages.superadmin.reversements.filter_status_label')"
                        :options="statutOptions"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        {{ t('common.filter') }}
                    </KcButton>
                </form>

                <section :aria-label="t('pages.superadmin.reversements.aria_list')">
                    <template v-if="virements.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.reversements.caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_reference') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_provider') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_net_amount') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_commission') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_destination') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_date') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.reversements.col_action') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="virement in virements"
                                    :key="virement.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ virement.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">
                                            {{ t('pages.superadmin.reversements.label_client') }} : {{ virement.client }}
                                        </p>
                                        <p v-if="virement.reference_transaction" class="mt-1 text-xs text-kc-text-subtle">
                                            {{ t('pages.superadmin.reversements.label_operator') }} : {{ virement.reference_transaction }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ virement.prestataire }}</td>
                                    <td class="px-4 py-4 text-sm font-black text-kc-text">{{ virement.montant }}</td>
                                    <td class="px-4 py-4 text-sm font-bold text-kc-success">{{ virement.commission }}</td>
                                    <td class="px-4 py-4">
                                        <!--
                                            Version tableau : le libelle visuel tient dans
                                            l'en-tete de colonne, le nom accessible est
                                            porte par `aria-label`.
                                        -->
                                        <KcInput
                                            :id="`numero-virement-${virement.id}`"
                                            v-model="numeroSaisi[virement.id]"
                                            type="tel"
                                            :aria-label="t('pages.superadmin.reversements.label_mobile_money')"
                                            :placeholder="virement.numero_destinataire ?? t('pages.superadmin.reversements.placeholder_mobile_money')"
                                        />
                                    </td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="virement.statut_variant" dot>
                                            {{ virement.statut_libelle }}
                                        </KcBadge>
                                        <p v-if="virement.date_virement" class="mt-1 text-xs text-kc-text-subtle">
                                            {{ t('pages.superadmin.reversements.transferred_on', { date: virement.date_virement }) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-subtle">{{ virement.date }}</td>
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
                                            {{ t('pages.superadmin.reversements.action_mark_transferred') }}
                                        </KcButton>
                                        <span v-else class="text-xs font-bold uppercase tracking-label text-kc-success">
                                            {{ t('pages.superadmin.reversements.reversed_label') }}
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
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ virement.reference }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ virement.prestataire }}</p>
                                    </div>

                                    <KcBadge :variant="virement.statut_variant" dot>
                                        {{ virement.statut_libelle }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.reversements.label_net_amount') }}</dt>
                                        <dd class="text-right font-black text-kc-text">{{ virement.montant }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.reversements.label_commission') }}</dt>
                                        <dd class="text-right font-bold text-kc-success">{{ virement.commission }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.reversements.label_client') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ virement.client }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.reversements.col_date') }}</dt>
                                        <dd class="text-right text-kc-text-subtle">{{ virement.date }}</dd>
                                    </div>
                                </dl>

                                <div v-if="virement.statut !== 'vire'" class="mt-4">
                                    <KcInput
                                        :id="`numero-mobile-money-${virement.id}`"
                                        v-model="numeroSaisi[virement.id]"
                                        type="tel"
                                        :label="t('pages.superadmin.reversements.label_mobile_money')"
                                        :placeholder="virement.numero_destinataire ?? t('pages.superadmin.reversements.placeholder_mobile_money')"
                                    />

                                    <KcButton
                                        class="mt-3 w-full"
                                        variant="primary"
                                        :loading="busyId === virement.id"
                                        :disabled="busyId !== null"
                                        @click="marquerVire(virement)"
                                    >
                                        <CheckCheck class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.reversements.action_mark_transferred') }}
                                    </KcButton>
                                </div>

                                <p v-else class="mt-4 text-xs text-kc-text-subtle">
                                    {{ t('pages.superadmin.reversements.reversed_on', { date: virement.date_virement }) }}
                                </p>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.reversements.empty_title')"
                        :description="t('pages.superadmin.reversements.empty_description')"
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
