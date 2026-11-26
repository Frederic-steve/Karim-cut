<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcRating from '@/Components/KcRating.vue';
import KcSelect from '@/Components/KcSelect.vue';
import KcTable from '@/Components/KcTable.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { MapPin, RotateCcw, Search } from 'lucide-vue-next';
import { noteNumerique } from '@/utils/note';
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

/**
 * La note arrive du backend au format francais (« 4,9 ») :
 * on la convertit en nombre pour l'affichage en etoiles.
 */

function noteDe(prestataire) {
    return noteNumerique(prestataire?.note);
}

function specialite(prestataire) {
    return prestataire?.type_professionnel || t('pages.client.rechercher.speciality_fallback');
}

function services(prestataire) {
    return prestataire?.services ?? [];
}

/**
 * Nombre de prestations listees dans la colonne « Prestations ».
 */
function servicesAffiches(prestataire) {
    return services(prestataire).slice(0, 2);
}

function servicesRestants(prestataire) {
    return Math.max(0, services(prestataire).length - servicesAffiches(prestataire).length);
}

function startingPrice(prestataire) {
    const prices = services(prestataire)
        .map((service) => Number(service.prix))
        .filter((prix) => Number.isFinite(prix));

    if (!prices.length) {
        return null;
    }

    return formatCurrency(Math.min(...prices));
}
</script>

<template>
    <Head :title="t('pages.client.rechercher.title')" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-16">
            <KcPageHeader
                :eyebrow="t('pages.client.rechercher.eyebrow')"
                :title="t('pages.client.rechercher.headline')"
                :subtitle="t('pages.client.rechercher.subtitle')"
            >
                <template #actions>
                    <KcButton variant="outline" size="md" :href="route('home')">
                        {{ t('pages.client.rechercher.back_home') }}
                    </KcButton>
                </template>
            </KcPageHeader>

            <form
                class="mt-8 grid gap-4 rounded-lg border border-kc-border bg-kc-surface p-5 shadow-card sm:grid-cols-2 xl:grid-cols-[1.4fr_1fr_1fr_1fr_1fr_auto]"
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
                        <MapPin class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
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

                <KcButton type="submit" variant="primary" size="lg" class="self-end" :loading="form.processing">
                    <Search class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.client.rechercher.actions.search') }}
                </KcButton>
            </form>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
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

            <!-- Version mobile : une carte par professionnel. -->
            <div v-if="hasResults" class="mt-5 grid gap-4 md:hidden">
                <KcCard v-for="prestataire in results" :key="prestataire.id" :padded="false">
                    <div v-if="prestataire.photo_vitrine" class="aspect-[16/9] overflow-hidden bg-kc-surface-3">
                        <img
                            :src="prestataire.photo_vitrine"
                            :alt="t('pages.client.rechercher.salon_alt', { name: prestataire.nom })"
                            loading="lazy"
                            class="h-full w-full object-cover"
                        />
                    </div>

                    <div class="p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="font-display text-lg font-black leading-tight text-kc-text">
                                    {{ prestataire.nom }}
                                </h2>
                                <p class="mt-1 text-sm capitalize text-kc-text-subtle">
                                    {{ specialite(prestataire) }} · {{ prestataire.ville }}
                                </p>
                            </div>

                            <div class="shrink-0">
                                <KcRating
                                    v-if="noteDe(prestataire) !== null"
                                    :note="noteDe(prestataire)"
                                    :count="prestataire.nombre_avis ?? null"
                                    size="sm"
                                />
                                <span v-else class="text-sm text-kc-text-subtle">{{ t('pages.client.rechercher.no_review') }}</span>
                            </div>
                        </div>

                        <p class="mt-3 line-clamp-3 text-sm leading-6 text-kc-text-muted">
                            {{ prestataire.bio }}
                        </p>

                        <div v-if="services(prestataire).length" class="mt-4 flex flex-wrap gap-2">
                            <KcBadge
                                v-for="service in services(prestataire)"
                                :key="service.id"
                                variant="neutral"
                            >
                                {{ service.nom }}
                            </KcBadge>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-kc-border pt-4">
                            <span class="text-sm font-bold text-kc-text">
                                <template v-if="startingPrice(prestataire)">
                                    {{ t('pages.client.rechercher.from_price', { price: startingPrice(prestataire) }) }}
                                </template>
                                <template v-else>{{ t('pages.client.rechercher.on_quote') }}</template>
                            </span>

                            <KcButton
                                v-if="isClient"
                                variant="primary"
                                size="sm"
                                :href="route('client.prestataire.reserver', prestataire.id)"
                            >
                                {{ t('pages.client.rechercher.actions.book') }}
                            </KcButton>

                            <KcButton
                                variant="outline"
                                size="sm"
                                :href="route('client.prestataire.show', prestataire.id)"
                            >
                                {{ t('pages.client.rechercher.view_services') }}
                            </KcButton>
                        </div>
                    </div>
                </KcCard>
            </div>

            <!-- Version tablette et plus : tableau complet. -->
            <div v-if="hasResults" class="mt-5 hidden md:block">
                <KcTable :caption="t('pages.client.rechercher.table_caption')">
                    <template #head>
                        <tr>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.provider') }}</th>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.city') }}</th>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.speciality') }}</th>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.rating') }}</th>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.services') }}</th>
                            <th scope="col" class="px-4 py-3 text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.prices') }}</th>
                            <th scope="col" class="px-4 py-3 text-right text-2xs font-bold uppercase tracking-label text-kc-text-subtle">{{ t('pages.client.rechercher.columns.action') }}</th>
                        </tr>
                    </template>

                    <tr v-for="prestataire in results" :key="prestataire.id" class="align-top">
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-3">
                                <img
                                    v-if="prestataire.photo_vitrine"
                                    :src="prestataire.photo_vitrine"
                                    :alt="t('pages.client.rechercher.salon_alt', { name: prestataire.nom })"
                                    loading="lazy"
                                    class="h-12 w-12 shrink-0 rounded-lg object-cover"
                                />
                                <div class="min-w-0">
                                    <p class="font-black leading-tight text-kc-text">{{ prestataire.nom }}</p>
                                    <p class="mt-1 line-clamp-2 max-w-xs text-xs leading-5 text-kc-text-subtle">
                                        {{ prestataire.bio }}
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-sm capitalize text-kc-text-body">{{ prestataire.ville }}</td>
                        <td class="px-4 py-4 text-sm text-kc-text-body">{{ specialite(prestataire) }}</td>
                        <td class="px-4 py-4">
                            <KcRating
                                v-if="noteDe(prestataire) !== null"
                                :note="noteDe(prestataire)"
                                :count="prestataire.nombre_avis ?? null"
                                size="sm"
                            />
                            <span v-else class="text-sm text-kc-text-subtle">{{ t('pages.client.rechercher.no_review') }}</span>
                        </td>
                        <td class="px-4 py-4">
                            <div v-if="services(prestataire).length" class="flex flex-wrap gap-1.5">
                                <KcBadge
                                    v-for="service in servicesAffiches(prestataire)"
                                    :key="service.id"
                                    variant="neutral"
                                >
                                    {{ service.nom }}
                                </KcBadge>
                                <span
                                    v-if="servicesRestants(prestataire) > 0"
                                    class="inline-flex items-center rounded-full bg-kc-surface-3 px-2.5 py-1 text-2xs font-bold text-kc-text-muted"
                                >
                                    +{{ servicesRestants(prestataire) }}
                                </span>
                            </div>
                            <span v-else class="text-sm text-kc-text-subtle">{{ t('pages.client.rechercher.on_quote') }}</span>
                        </td>
                        <td class="px-4 py-4 text-sm font-bold text-kc-text">
                            <template v-if="startingPrice(prestataire)">
                                {{ t('pages.client.rechercher.from_price', { price: startingPrice(prestataire) }) }}
                            </template>
                            <template v-else>—</template>
                        </td>
                        <td class="px-4 py-4 text-right">
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <KcButton
                                    v-if="isClient"
                                    variant="primary"
                                    size="sm"
                                    :href="route('client.prestataire.reserver', prestataire.id)"
                                >
                                    {{ t('pages.client.rechercher.actions.book') }}
                                </KcButton>

                                <KcButton
                                    variant="outline"
                                    size="sm"
                                    :href="route('client.prestataire.show', prestataire.id)"
                                >
                                    {{ t('pages.client.rechercher.view_services') }}
                                </KcButton>
                            </div>
                        </td>
                    </tr>
                </KcTable>
            </div>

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
