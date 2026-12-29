<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSalonCard from '@/Components/KcSalonCard.vue';
import KcSelect from '@/Components/KcSelect.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { MapPin, RotateCcw, Search } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

const props = defineProps({
    prestataires: Object,
    filters: Object,
    /** Categories actives proposees dans le filtre (spec §6). */
    categories: Array,
});

const form = useForm({ ...props.filters });

/**
 * Seul un compte client peut reserver en ligne : le bouton « Reserver »
 * n'est propose qu'a cette session. Les autres visiteurs passent par la
 * fiche du professionnel.
 */
const page = usePage();
const isClient = computed(() => page.props.auth?.user?.role === 'client');

/**
 * Messages d'erreur associes aux champs du formulaire de recherche.
 */
const errorMessages = {
    q: 'pages.client.rechercher.errors.q',
    ville: 'pages.client.rechercher.errors.ville',
    lieu: 'pages.client.rechercher.errors.lieu',
    prix_max: 'pages.client.rechercher.errors.prix_max',
    categorie: 'pages.client.rechercher.errors.categorie',
};

const results = computed(() => props.prestataires?.data ?? []);
const hasResults = computed(() => results.value.length > 0);

const resultCount = computed(() => Number(props.prestataires?.total ?? 0));

const resultLabel = computed(() => resultCount.value > 1
    ? t('pages.client.rechercher.results_many', { count: resultCount.value })
    : t('pages.client.rechercher.results_one', { count: resultCount.value }));

const lieuOptions = computed(() => [
    { value: '', label: t('pages.client.rechercher.places.any') },
    { value: 'salon', label: t('pages.client.rechercher.places.salon') },
    { value: 'domicile', label: t('pages.client.rechercher.places.home') },
]);

/**
 * Categories disponibles dans le filtre (spec §6) : la liste vient de la
 * taxonomie globale de la plateforme, aucune categorie n'est inventee.
 */
const categorieOptions = computed(() => [
    { value: '', label: t('pages.client.rechercher.categories.any') },
    ...(props.categories ?? []).map((categorie) => ({
        value: String(categorie.id),
        label: categorie.nom,
    })),
]);

/**
 * Filtres actifs, transmis a la pagination pour conserver le contexte.
 */
const activeFilters = computed(() => ({
    q: props.filters?.q ?? '',
    ville: props.filters?.ville ?? '',
    lieu: props.filters?.lieu ?? '',
    prix_max: props.filters?.prix_max ?? '',
    categorie: props.filters?.categorie ?? '',
}));

function search() {
    form.get(route('client.recherche'), { preserveState: true, preserveScroll: true });
}

function resetFilters() {
    form.q = '';
    form.ville = '';
    form.lieu = '';
    form.prix_max = '';
    form.categorie = '';

    search();
}

function fieldError(field) {
    if (!form.errors[field]) {
        return '';
    }

    return errorMessages[field] ? t(errorMessages[field]) : form.errors[field];
}
</script>

<template>
    <Head :title="t('pages.client.rechercher.title')" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 pb-16 pt-8 sm:px-6 lg:px-8 lg:pb-24 lg:pt-12">
            <KcPageHeader
                :title="t('pages.client.rechercher.headline')"
                :subtitle="t('pages.client.rechercher.subtitle')"
            />

            <form
                class="mt-6 grid items-end gap-4 rounded-xl border border-kc-border bg-kc-surface p-4 sm:grid-cols-2 sm:p-5 xl:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_auto]"
                @submit.prevent="search"
            >
                <KcInput
                    v-model="form.q"
                    type="search"
                    name="q"
                    :label="t('pages.client.rechercher.fields.service')"
                    :placeholder="t('pages.client.rechercher.fields.service_placeholder')"
                    :error="fieldError('q')"
                />

                <KcInput
                    v-model="form.ville"
                    type="search"
                    name="ville"
                    :label="t('pages.client.rechercher.fields.city')"
                    :placeholder="t('pages.client.rechercher.fields.city_placeholder')"
                    :error="fieldError('ville')"
                >
                    <template #icon>
                        <MapPin class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                    </template>
                </KcInput>

                <KcSelect
                    v-model="form.lieu"
                    name="lieu"
                    :label="t('pages.client.rechercher.fields.place')"
                    :options="lieuOptions"
                    :error="fieldError('lieu')"
                />

                <KcSelect
                    v-model="form.categorie"
                    name="categorie"
                    :label="t('pages.client.rechercher.fields.category')"
                    :options="categorieOptions"
                    :error="fieldError('categorie')"
                />

                <KcInput
                    v-model="form.prix_max"
                    type="number"
                    name="prix_max"
                    :label="t('pages.client.rechercher.fields.budget')"
                    :placeholder="t('pages.client.rechercher.fields.budget_placeholder')"
                    :error="fieldError('prix_max')"
                />

                <KcButton type="submit" variant="primary" size="lg" class="w-full sm:col-span-2 xl:col-span-1" :loading="form.processing">
                    <Search class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.client.rechercher.actions.search') }}
                </KcButton>
            </form>

            <div class="mt-8 flex min-h-9 flex-wrap items-center justify-between gap-3">
                <p class="kc-label">
                    {{ resultLabel }}
                </p>

                <KcButton
                    v-if="hasResults"
                    variant="ghost"
                    size="sm"
                    :disabled="form.processing"
                    @click="resetFilters"
                >
                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.client.rechercher.reset_filters') }}
                </KcButton>
            </div>

            <ul v-if="hasResults" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                <li v-for="prestataire in results" :key="prestataire.id">
                    <KcSalonCard heading-tag="h2" :prestataire="prestataire" :bookable="isClient" />
                </li>
            </ul>

            <div v-else class="mt-5">
                <KcEmptyState
                    :title="t('pages.client.rechercher.empty.title')"
                    :description="t('pages.client.rechercher.empty.description')"
                >
                    <template #icon>
                        <Search class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton
                            variant="outline"
                            size="md"
                            :disabled="form.processing"
                            @click="resetFilters"
                        >
                            <RotateCcw class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.client.rechercher.reset_filters') }}
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>

            <KcPagination
                v-if="hasResults"
                class="mt-10"
                :paginator="props.prestataires"
                :params="activeFilters"
            />
        </div>
    </PublicLayout>
</template>
