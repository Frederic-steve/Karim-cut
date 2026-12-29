<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCartePrestation from '@/Components/KcCartePrestation.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcInput from '@/Components/KcInput.vue';
import KcRating from '@/Components/KcRating.vue';
import KcSalonCard from '@/Components/KcSalonCard.vue';
import KcSelect from '@/Components/KcSelect.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MapPin, Search, Store } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { t } from '@/utils/i18n';

const props = defineProps({
    stats: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    villes: { type: Array, default: () => [] },
    prestataires: { type: Array, default: () => [] },
    prestations: { type: Array, default: () => [] },
    temoignages: { type: Array, default: () => [] },
});

const page = usePage();
const searchForm = reactive({ q: '', ville: '', lieu: '' });

/**
 * Cles des libelles des chiffres cles, dans l'ordre ou le serveur les
 * renvoie : le libelle traduit remplace celui du serveur, avec repli sur
 * celui du serveur si la liste change.
 */
const STATS_KEYS = [
    'active_professionals',
    'published_services',
    'bookings',
    'clients',
];

function statLabel(stat, index) {
    const key = STATS_KEYS[index];

    if (!key) {
        return stat.label;
    }

    const cle = `pages.home.stats.${key}`;
    const libelle = t(cle);

    return libelle === cle ? stat.label : libelle;
}

const isLoggedIn = computed(() => Boolean(page.props.auth?.user));
const isClient = computed(() => page.props.auth?.user?.role === 'client');

/** Les trois temps de la reservation, dans l'ordre. */
const ETAPES = ['search', 'compare', 'book'];

const villePlaceholder = computed(() => {
    if (props.villes.length) {
        return props.villes.slice(0, 3).join(', ') + '…';
    }

    return 'Douala, Yaoundé…';
});

/**
 * Lieux proposés dans le filtre de recherche de la page d'accueil.
 */
const lieuOptions = computed(() => [
    { value: '', label: t('pages.home.search.place_any') },
    { value: 'salon', label: t('pages.home.search.place_salon') },
    { value: 'domicile', label: t('pages.home.search.place_home') },
]);

function searchProfessionals() {
    router.get(route('client.recherche'), searchForm, { preserveState: true, preserveScroll: true });
}

function searchInCategory(libelle) {
    searchForm.q = libelle;
    searchProfessionals();
}
</script>

<template>
    <Head :title="t('pages.home.title')" />

    <PublicLayout>
        <!-- Accroche et recherche -->
        <section class="mx-auto grid max-w-7xl gap-8 px-4 pb-12 pt-8 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.82fr)] lg:items-center lg:gap-14 lg:px-8 lg:pb-20 lg:pt-12">
            <div class="min-w-0">
                <h1 class="font-display text-[2.5rem] font-medium leading-[1.04] text-kc-text sm:text-6xl xl:text-7xl">
                    {{ t('guest.headline') }}
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-kc-text-muted sm:text-lg">
                    {{ t('pages.home.hero.description') }}
                </p>

                <form
                    class="mt-8 grid items-end gap-4 rounded-2xl border border-kc-border bg-kc-surface p-4 shadow-raised sm:grid-cols-2 sm:p-5"
                    role="search"
                    :aria-label="t('public.find_professional')"
                    @submit.prevent="searchProfessionals"
                >
                    <KcInput
                        id="recherche-service"
                        v-model="searchForm.q"
                        type="search"
                        class="sm:col-span-2"
                        :label="t('pages.home.search.service_label')"
                        :placeholder="t('pages.home.search.service_placeholder')"
                    >
                        <template #icon>
                            <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcInput
                        id="recherche-ville"
                        v-model="searchForm.ville"
                        type="search"
                        :label="t('pages.home.search.city_label')"
                        :placeholder="villePlaceholder"
                    >
                        <template #icon>
                            <MapPin class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>

                    <KcSelect
                        id="recherche-lieu"
                        v-model="searchForm.lieu"
                        :label="t('pages.home.search.place_label')"
                        :options="lieuOptions"
                    />

                    <KcButton type="submit" variant="primary" size="lg" class="sm:col-span-2">
                        {{ t('public.find_professional') }}
                    </KcButton>
                </form>

                <ul v-if="categories.length" class="mt-5 flex flex-wrap gap-2" :aria-label="t('pages.home.categories.eyebrow')">
                    <li v-for="categorie in categories" :key="categorie.libelle">
                        <button
                            type="button"
                            class="min-h-9 rounded-lg border border-kc-border-strong px-3 py-1.5 text-sm font-medium text-kc-text-body transition-colors hover:border-kc-field hover:bg-kc-surface"
                            @click="searchInCategory(categorie.libelle)"
                        >
                            {{ categorie.libelle }}
                            <span class="ml-1 text-kc-text-subtle">{{ t(categorie.nombre > 1 ? 'pages.home.categories.pro_other' : 'pages.home.categories.pro_one', { count: categorie.nombre }) }}</span>
                        </button>
                    </li>
                </ul>
            </div>

            <figure class="relative overflow-hidden rounded-2xl bg-kc-surface-3">
                <img
                    src="/images/marque/salon-960.webp"
                    srcset="/images/marque/salon-960.webp 960w, /images/marque/salon-1920.webp 1920w"
                    sizes="(min-width: 1024px) 40vw, 100vw"
                    width="960"
                    height="640"
                    :alt="t('pages.home.hero.image_alt')"
                    class="aspect-[3/2] h-full w-full object-cover lg:aspect-[4/5]"
                    fetchpriority="high"
                />
                <figcaption class="dark absolute inset-x-0 bottom-0 hidden bg-black/65 p-6 text-kc-text lg:block">
                    <span class="kc-comb mb-4 block w-40 text-kc-accent" aria-hidden="true" />
                    <span class="block text-base font-semibold">{{ t('pages.home.hero.place_title') }}</span>
                    <span class="mt-1 block text-sm leading-6 text-kc-text-body">{{ t('pages.home.hero.place_description') }}</span>
                </figcaption>
            </figure>
        </section>

        <!-- Chiffres cles : valeurs reelles, fournies par le serveur -->
        <section v-if="stats.length" class="border-y border-kc-border">
            <dl class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-6 px-4 py-8 sm:px-6 lg:grid-cols-4 lg:px-8">
                <div v-for="(stat, index) in stats" :key="stat.label" class="flex flex-col-reverse">
                    <dt class="mt-1 text-sm text-kc-text-muted">{{ statLabel(stat, index) }}</dt>
                    <dd class="font-display text-3xl font-medium leading-none text-kc-text sm:text-4xl">{{ stat.value }}</dd>
                </div>
            </dl>
        </section>

        <!-- Professionnels -->
        <section id="professionnels" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8 lg:pt-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="font-display text-3xl font-medium leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.professionals.title') }}</h2>
                <KcButton variant="outline" :href="route('client.recherche')">
                    {{ t('pages.home.professionals.browse_all') }}
                </KcButton>
            </div>

            <ul v-if="prestataires.length" class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                <li v-for="prestataire in prestataires" :key="prestataire.id">
                    <KcSalonCard :prestataire="prestataire" :bookable="isClient" />
                </li>
            </ul>

            <KcEmptyState
                v-else
                class="mt-8"
                :title="t('pages.home.professionals.empty_title')"
                :description="t('pages.home.professionals.empty_description')"
            >
                <template #icon><Store aria-hidden="true" /></template>
                <template #action>
                    <KcButton variant="primary" :href="route('client.recherche')">{{ t('pages.home.professionals.explore') }}</KcButton>
                </template>
            </KcEmptyState>
        </section>

        <!-- Prestations -->
        <section v-if="prestations.length" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8 lg:pt-24">
            <h2 class="font-display text-3xl font-medium leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.prestations.title') }}</h2>

            <ul class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 lg:gap-5">
                <li v-for="prestation in prestations" :key="prestation.id">
                    <Link :href="route('client.prestataire.show', prestation.prestataire_id)" class="block h-full rounded-xl">
                        <KcCartePrestation
                            :nom="prestation.nom"
                            :description="prestation.description"
                            :image="prestation.image"
                            :prix="prestation.prix"
                            :duree="prestation.duree"
                            :lieu="prestation.lieu"
                            :prestataire="prestation.prestataire"
                        />
                    </Link>
                </li>
            </ul>
        </section>

        <!-- Comment ca marche : une vraie sequence, donc numerotee -->
        <section id="comment-ca-marche" class="mt-16 border-y border-kc-border bg-kc-surface lg:mt-24">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16 lg:px-8 lg:py-20">
                <div>
                    <h2 class="max-w-md font-display text-3xl font-medium leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.how.title') }}</h2>
                    <p class="mt-4 max-w-md text-base leading-7 text-kc-text-muted">{{ t('pages.home.how.description') }}</p>
                </div>

                <ol class="divide-y divide-kc-border border-t border-kc-border lg:border-t-0">
                    <li v-for="(etape, index) in ETAPES" :key="etape" class="flex gap-5 py-5 first:lg:pt-0">
                        <span class="w-8 shrink-0 font-display text-3xl font-medium leading-none text-kc-accent-strong" aria-hidden="true">{{ index + 1 }}</span>
                        <div>
                            <h3 class="text-lg font-semibold leading-snug text-kc-text">{{ t(`pages.home.steps.${etape}.title`) }}</h3>
                            <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ t(`pages.home.steps.${etape}.description`) }}</p>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <!-- Temoignages -->
        <section v-if="temoignages.length" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8 lg:pt-20">
            <h2 class="font-display text-3xl font-medium leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.testimonials.title') }}</h2>

            <ul class="mt-8 grid grid-cols-1 gap-8 md:grid-cols-3">
                <li v-for="temoignage in temoignages" :key="temoignage.id" class="flex flex-col border-t border-kc-border-strong pt-5">
                    <KcRating :note="temoignage.note" readonly size="sm" />
                    <blockquote class="mt-3 flex-1 font-display text-xl leading-8 text-kc-text">« {{ temoignage.commentaire }} »</blockquote>
                    <p class="mt-4 text-sm text-kc-text-subtle">
                        <span class="font-medium text-kc-text">{{ temoignage.auteur }}</span><br />
                        {{ temoignage.salon }} · {{ temoignage.date }}
                    </p>
                </li>
            </ul>
        </section>

        <!-- Appel aux professionnels -->
        <section v-if="! isLoggedIn" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8 lg:py-20">
            <div class="dark flex flex-col gap-6 rounded-2xl bg-kc-surface p-6 text-kc-text sm:p-10 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-2xl">
                    <h2 class="font-display text-3xl font-medium leading-tight sm:text-4xl">{{ t('pages.home.professional.title') }}</h2>
                    <p class="mt-3 text-base leading-7 text-kc-text-muted">{{ t('pages.home.professional.description') }}</p>
                </div>
                <KcButton variant="primary" size="lg" class="shrink-0" :href="route('register')">
                    {{ t('pages.home.professional.cta') }}
                </KcButton>
            </div>
        </section>
        <div v-else class="pb-16" />
    </PublicLayout>
</template>
