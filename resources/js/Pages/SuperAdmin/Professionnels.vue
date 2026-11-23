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

const props = defineProps({
    professionnels: Object,
    filters: Object,
    summary: Object,
});

const form = useForm({ ...props.filters });
const page = usePage();

const STATUT_OPTIONS = [
    { value: '', label: 'Tous les statuts' },
    { value: 'en_attente', label: 'En attente' },
    { value: 'valide', label: 'Validés' },
    { value: 'refuse', label: 'Refusés' },
];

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
    <Head title="Gestion des professionnels" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace super administration"
                title="Professionnels"
                subtitle="Consultez la fiche complète d'un professionnel avant de valider ou de refuser son profil."
            >
                <template #actions>
                    <KcButton variant="outline" :href="route('super-admin.dashboard')">
                        <LayoutDashboard class="h-4 w-4" aria-hidden="true" />
                        Tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">

                <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Statistiques des professionnels">
                    <KcStat label="Professionnels" :value="props.summary.total" tone="brand">
                        <template #icon>
                            <Store class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="En attente de validation" :value="props.summary.en_attente" tone="warning">
                        <template #icon>
                            <Search class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Profils validés" :value="props.summary.valides" tone="success">
                        <template #icon>
                            <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                        </template>
                    </KcStat>

                    <KcStat label="Profils refusés" :value="props.summary.refuses" tone="danger">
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
                        label="Rechercher un professionnel"
                        placeholder="Nom du salon, nom du compte ou e-mail"
                        :error="fieldError('q')"
                    >
                        <template #icon>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcSelect
                        v-model="form.statut"
                        id="professionnels-statut"
                        label="Statut de validation"
                        :options="STATUT_OPTIONS"
                        :error="fieldError('statut')"
                    />

                    <KcButton type="submit" variant="primary" size="lg">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Filtrer
                    </KcButton>
                </form>

                <section aria-label="Liste des professionnels">
                    <template v-if="props.professionnels.data && props.professionnels.data.length">
                        <!-- Version tableau : à partir de md -->
                        <div class="hidden md:block">
                            <KcTable caption="Professionnels de la plateforme">
                                <template #head>
                                    <tr>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Professionnel</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Métier</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Ville</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Prestations</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Inscrit le</th>
                                        <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Statut</th>
                                        <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">Fiche</th>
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
                                    <td class="px-4 py-4 text-sm text-kc-text-body">{{ provider.metier }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.ville ?? '—' }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.services }}</td>
                                    <td class="px-4 py-4 text-sm text-kc-text-muted">{{ provider.inscrit }}</td>
                                    <td class="px-4 py-4">
                                        <KcBadge :variant="provider.statut_variant" dot>
                                            {{ provider.statut_libelle }}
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
                                            Consulter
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

                                    <KcBadge :variant="provider.statut_variant" dot>
                                        {{ provider.statut_libelle }}
                                    </KcBadge>
                                </div>

                                <dl class="mt-4 space-y-2 text-sm leading-6">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Métier</dt>
                                        <dd class="text-right text-kc-text-body">{{ provider.metier }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Ville</dt>
                                        <dd class="text-right text-kc-text-muted">{{ provider.ville ?? '—' }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Prestations</dt>
                                        <dd class="text-right text-kc-text-muted">{{ provider.services }}</dd>
                                    </div>
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="kc-label">Inscrit le</dt>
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
                                        Consulter la fiche
                                    </KcButton>
                                </div>
                            </article>
                        </div>
                    </template>

                    <KcEmptyState
                        v-else
                        title="Aucun professionnel trouvé"
                        description="Aucun professionnel ne correspond aux filtres sélectionnés. Modifiez votre recherche."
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
