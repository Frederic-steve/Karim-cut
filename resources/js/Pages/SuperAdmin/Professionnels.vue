<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Eye, LayoutDashboard, Search, Store, XCircle } from 'lucide-vue-next';
import { computed } from 'vue';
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
import { statutLabel, statutVariant } from '@/utils/statut';

const props = defineProps({
    professionnels: Object,
    filters: Object,
    summary: Object,
});

const form = useForm({ ...props.filters });
const page = usePage();

const STATUT_OPTIONS = computed(() => [
    { value: '', label: t('pages.superadmin.professionnels.filter_all_statuses') },
    { value: 'en_attente', label: t('status.validation.en_attente') },
    { value: 'valide', label: t('pages.superadmin.professionnels.filter_validated') },
    { value: 'refuse', label: t('pages.superadmin.professionnels.filter_refused') },
]);

/**
 * Libelles produits par le serveur (metier du professionnel).
 *
 * Les controleurs historiques renvoient un libelle en francais : il est
 * traduit via le dictionnaire, la cle restant le libelle d'origine.
 */
function libelle(valeur) {
    const cle = `pages.superadmin.libelles.${valeur}`;

    const traduit = t(cle);

    return traduit === cle ? valeur : traduit;
}

const paginationParams = computed(() => ({
    q: form.q ?? '',
    statut: form.statut ?? '',
}));

function fieldError(field) {
    return form.errors[field] ?? page.props.errors?.[field] ?? null;
}

function search() {
    form.get(route('super-admin.professionnels.index'), { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="t('pages.superadmin.professionnels.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.superadmin.eyebrow')"
                :title="t('pages.superadmin.professionnels.title')"
                :subtitle="t('pages.superadmin.professionnels.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.superadmin.professionnels.action_dashboard') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" :aria-label="t('pages.superadmin.professionnels.aria_stats')">
                    <KcStat :label="t('pages.superadmin.professionnels.stat_total')" :value="props.summary.total" tone="brand">
                        <template #icon>
                            <Store class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.professionnels.stat_pending')" :value="props.summary.en_attente" tone="warning">
                        <template #icon>
                            <Search class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.professionnels.stat_validated')" :value="props.summary.valides" tone="success">
                        <template #icon>
                            <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat :label="t('pages.superadmin.professionnels.stat_refused')" :value="props.summary.refuses" tone="danger">
                        <template #icon>
                            <XCircle class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>
                </section>

                <form
                    class="grid gap-5 rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm lg:grid-cols-[minmax(0,1fr)_16rem_auto] lg:items-end"
                    @submit.prevent="search"
                >
                    <KcInput
                        v-model="form.q"
                        id="professionnels-recherche"
                        type="search"
                        :label="t('pages.superadmin.professionnels.search_label')"
                        :placeholder="t('pages.superadmin.professionnels.search_placeholder')"
                        :error="fieldError('q')"
                    >
                        <template #icon>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcSelect
                        v-model="form.statut"
                        id="professionnels-statut"
                        :label="t('pages.superadmin.professionnels.filter_status_label')"
                        :options="STATUT_OPTIONS"
                        :error="fieldError('statut')"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        {{ t('common.filter') }}
                    </KcButton>
                </form>

                <section :aria-label="t('pages.superadmin.professionnels.aria_list')">
                    <template v-if="props.professionnels.data && props.professionnels.data.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable :caption="t('pages.superadmin.professionnels.caption')">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_professional') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_job') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_city') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_services') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_registered') }}</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('common.status') }}</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.superadmin.professionnels.col_profile') }}</th>
                                    </tr>
                                </template>

                                <tr
                                    v-for="provider in props.professionnels.data"
                                    :key="provider.id"
                                    class="align-top transition hover:bg-kc-surface-2"
                                >
                                    <td class="px-4 py-4">
                                        <p class="text-sm font-bold text-kc-text">{{ provider.nom }}</p>
                                        <p class="mt-1 text-xs text-kc-text-subtle">{{ provider.email }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ libelle(provider.metier) }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.ville ?? '—' }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.services }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.inscrit }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="statutVariant(provider.statut, 'validation')" dot>
                                            {{ statutLabel(provider.statut, 'validation') }}
                                        </KcBadge>
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        <KcButton
                                            type="button"
                                            size="sm"
                                            variant="dark"
                                            :href="route('super-admin.professionnels.show', provider.id)"
                                        >
                                            <Eye class="h-4 w-4" aria-hidden="true" />
                                            {{ t('pages.superadmin.professionnels.action_view') }}
                                        </KcButton>
                                    </td>
                                </tr>
                            </KcTable>
                        </div>

                        <!-- Version carte : mobile -->
                        <div class="space-y-4 md:hidden">
                            <article
                                v-for="provider in props.professionnels.data"
                                :key="provider.id"
                                class="rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-black text-kc-text">{{ provider.nom }}</p>
                                        <p class="mt-1 break-all text-xs text-kc-text-subtle">{{ provider.email }}</p>
                                    </div>

                                    <KcBadge :variant="statutVariant(provider.statut, 'validation')" dot>
                                        {{ statutLabel(provider.statut, 'validation') }}
                                    </KBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnels.col_job') }}</dt>
                                        <dd class="text-right text-kc-text-body">{{ libelle(provider.metier) }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnels.col_city') }}</dt>
                                        <dd class="text-right text-kc-text-muted">{{ provider.ville ?? '—' }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnels.col_services') }}</dt>
                                        <dd class="text-right text-kc-text-muted">{{ provider.services }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">{{ t('pages.superadmin.professionnels.col_registered') }}</dt>
                                        <dd class="text-right text-kc-text-muted">{{ provider.inscrit }}</dd>
                                    </div>
                                </dl>

                                <div class="mt-4">
                                    <KcButton
                                        type="button"
                                        size="sm"
                                        variant="dark"
                                        class="w-full"
                                        :href="route('super-admin.professionnels.show', provider.id)"
                                    >
                                        <Eye class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.superadmin.professionnels.action_view_profile') }}
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        :title="t('pages.superadmin.professionnels.empty_title')"
                        :description="t('pages.superadmin.professionnels.empty_description')"
                    >
                        <template #icon>
                            <Store class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcEmptyState>

                    <div class="mt-8">
                        <KcPagination
                            :paginator="props.professionnels"
                            :params="paginationParams"
                        />
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
