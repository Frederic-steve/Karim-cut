<script setup>
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCartePrestation from '@/Components/KcCartePrestation.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcRating from '@/Components/KcRating.vue';
import KcStat from '@/Components/KcStat.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUpRight, MapPin, Search, Sparkles, Store } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { formatCurrency } from '@/utils/currency';
import { t } from '@/utils/i18n';
import { noteNumerique } from '@/utils/note';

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

const workspaceHref = computed(() => {
    const routeByRole = {
        client: 'client.dashboard',
        prestataire: 'prestataire.dashboard',
        admin: 'admin.dashboard',
        super_admin: 'super-admin.dashboard',
    };

    return route(routeByRole[page.props.auth?.user?.role] ?? 'client.dashboard');
});

const villePlaceholder = computed(() => {
    if (props.villes.length) {
        return props.villes.slice(0, 3).join(', ') + '…';
    }

    return 'Douala, Yaoundé…';
});

/**
 * La note arrive du backend au format francais (« 4,9 ») :
 * on la convertit en nombre pour l'affichage en etoiles.
 */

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

    <div class="min-h-screen bg-kc-cream text-kc-text">
        <header class="absolute inset-x-0 top-0 z-20 border-b border-white/20 bg-stone-950/20 text-white backdrop-blur-sm">
            <div class="mx-auto flex min-h-[72px] max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <KcLogo :href="route('home')" inverted :subtitle="t('public.tagline')" />
                <nav class="flex flex-wrap items-center gap-1 sm:gap-3" :aria-label="t('public.nav_aria')">
                    <a href="#decouvrir" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">{{ t('pages.home.nav.discover') }}</a>
                    <a href="#professionnels" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">{{ t('nav.professionals') }}</a>
                    <Link v-if="page.props.auth?.user" :href="workspaceHref" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20">{{ t('user_menu.my_space') }}</Link>
                    <template v-else>
                        <Link :href="route('login')" class="px-2 py-2 text-sm font-semibold text-white transition hover:text-amber-200">{{ t('actions.login') }}</Link>
                        <KcButton variant="primary" size="md" :href="route('register')">{{ t('actions.register') }}</KcButton>
                    </template>

                    <KcThemeToggle inverted />
                </nav>
            </div>
        </header>

        <main>
            <section class="relative isolate flex min-h-[690px] items-end overflow-hidden bg-stone-950 text-white sm:min-h-[730px]">
                <img src="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&amp;fit=crop&amp;w=2200&amp;q=90" :alt="t('pages.home.hero.image_alt')" class="absolute inset-0 -z-20 h-full w-full object-cover object-center" fetchpriority="high" />
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-kc-ink/90 via-kc-ink/60 to-kc-ink/10"></div>
                <div class="absolute inset-x-0 bottom-0 -z-10 h-44 bg-gradient-to-t from-kc-ink/70 to-transparent"></div>

                <div class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-16 pt-36 sm:px-6 sm:pb-20 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-end lg:px-8">
                    <div class="max-w-3xl">
                        <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.19em] text-amber-200">
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                            {{ t('guest.slogan') }}
                        </p>
                        <h1 class="mt-5 max-w-2xl font-display text-5xl font-semibold leading-[1.02] text-white sm:text-6xl lg:text-7xl">KARIM CUT</h1>
                        <p class="mt-5 max-w-xl text-lg leading-7 text-white/90 sm:text-xl sm:leading-8">
                            {{ t('pages.home.hero.description') }}
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <KcButton variant="primary" size="lg" :href="route('client.recherche')">
                                {{ t('public.find_professional') }}
                                <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                            <a href="#comment-ca-marche" class="inline-flex min-h-12 items-center gap-2 rounded-lg border border-white/50 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20 focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-300/60">
                                {{ t('pages.home.hero.how_it_works') }}
                                <ArrowDown class="h-4 w-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>

                    <div class="hidden border-l border-white/40 pl-5 text-sm leading-6 text-white/85 lg:block">
                        <p class="font-semibold text-white">{{ t('pages.home.hero.place_title') }}</p>
                        <p class="mt-1">{{ t('pages.home.hero.place_description') }}</p>
                    </div>
                </div>
            </section>

            <!-- Recherche -->
            <section id="decouvrir" class="relative z-10 mx-auto -mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                <form class="grid gap-3 rounded-lg border border-kc-border bg-kc-surface p-4 shadow-xl shadow-stone-900/5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto] lg:p-5" @submit.prevent="searchProfessionals">
                    <label class="kc-label" for="recherche-service">
                        {{ t('pages.home.search.service_label') }}
                        <input id="recherche-service" v-model="searchForm.q" type="search" :placeholder="t('pages.home.search.service_placeholder')" class="mt-2 block w-full rounded-lg border-kc-border-strong px-3 py-3 text-sm font-normal normal-case tracking-normal text-kc-text shadow-sm transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10" />
                    </label>
                    <label class="kc-label" for="recherche-ville">
                        {{ t('pages.home.search.city_label') }}
                        <span class="relative mt-2 block">
                            <MapPin class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                            <input id="recherche-ville" v-model="searchForm.ville" type="search" :placeholder="villePlaceholder" class="block w-full rounded-lg border-kc-border-strong py-3 pl-9 pr-3 text-sm font-normal normal-case tracking-normal text-kc-text shadow-sm transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10" />
                        </span>
                    </label>
                    <label class="kc-label" for="recherche-lieu">
                        {{ t('pages.home.search.place_label') }}
                        <select id="recherche-lieu" v-model="searchForm.lieu" class="mt-2 block w-full rounded-lg border-kc-border-strong px-3 py-3 text-sm font-normal normal-case tracking-normal text-kc-text shadow-sm transition focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10">
                            <option value="">{{ t('pages.home.search.place_any') }}</option>
                            <option value="salon">{{ t('pages.home.search.place_salon') }}</option>
                            <option value="domicile">{{ t('pages.home.search.place_home') }}</option>
                        </select>
                    </label>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 self-end rounded-lg bg-gradient-to-r from-kc-accent-strong to-kc-accent px-5 py-3 text-sm font-bold text-kc-accent-contrast shadow-lg shadow-black/25 transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        {{ t('common.search') }}
                    </button>
                </form>
            </section>

            <!-- Chiffres cles -->
            <section v-if="stats.length" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KcStat v-for="(stat, index) in stats" :key="stat.label" :label="statLabel(stat, index)" :value="stat.value" />
                </div>
            </section>

            <!-- Categories -->
            <section v-if="categories.length" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
                <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.categories.eyebrow') }}</p>
                <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.categories.title') }}</h2>

                <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="categorie in categories" :key="categorie.libelle">
                        <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg border border-kc-border bg-kc-surface px-5 py-4 text-left shadow-sm transition hover:border-kc-accent-border hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30" @click="searchInCategory(categorie.libelle)">
                            <span class="text-sm font-bold text-kc-text">{{ categorie.libelle }}</span>
                            <KcBadge variant="rose">{{ t(categorie.nombre > 1 ? 'pages.home.categories.pro_other' : 'pages.home.categories.pro_one', { count: categorie.nombre }) }}</KcBadge>
                        </button>
                    </li>
                </ul>
            </section>

            <!-- Professionnels -->
            <section id="professionnels" class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.professionals.eyebrow') }}</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.professionals.title') }}</h2>
                    </div>
                    <KcButton variant="outline" size="md" :href="route('client.recherche')">
                        {{ t('pages.home.professionals.browse_all') }}
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </KcButton>
                </div>

                <div v-if="prestataires.length" class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <article v-for="prestataire in prestataires" :key="prestataire.id" class="flex flex-col rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm transition hover:border-kc-accent-border hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-black text-kc-text">{{ prestataire.nom }}</h3>
                                <p class="mt-1 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">{{ prestataire.type }}</p>
                            </div>
                            <KcRating v-if="noteNumerique(prestataire.note)" :note="noteNumerique(prestataire.note)" :count="prestataire.nombre_avis" size="sm" />
                        </div>

                        <p class="mt-3 inline-flex items-center gap-1.5 text-sm text-kc-text-muted">
                            <Store class="h-4 w-4 text-kc-text-faint" aria-hidden="true" />
                            {{ prestataire.ville }}<template v-if="prestataire.quartier"> · {{ prestataire.quartier }}</template>
                        </p>

                        <ul v-if="prestataire.services.length" class="mt-4 space-y-1.5">
                            <li v-for="service in prestataire.services" :key="service.nom" class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate text-kc-text-muted">{{ service.nom }}</span>
                                <span class="shrink-0 font-bold text-kc-text">{{ formatCurrency(service.prix) }}</span>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-sm italic text-kc-text-subtle">{{ t('pages.home.professionals.services_soon') }}</p>

                        <div class="mt-auto pt-5">
                            <KcButton variant="outline" size="sm" :href="route('client.prestataire.show', prestataire.id)">
                                {{ t('pages.home.professionals.view_profile') }}
                                <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                    </article>
                </div>

                <KcEmptyState v-else class="mt-8" :title="t('pages.home.professionals.empty_title')" :description="t('pages.home.professionals.empty_description')">
                    <template #icon>
                        <Store class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton variant="primary" size="md" :href="route('client.recherche')">{{ t('pages.home.professionals.explore') }}</KcButton>
                    </template>
                </KcEmptyState>
            </section>

            <!-- Prestations -->
            <section v-if="prestations.length" class="mt-20 border-y border-kc-border bg-kc-sand">
                <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                    <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.prestations.eyebrow') }}</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.prestations.title') }}</h2>

                    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <li v-for="prestation in prestations" :key="prestation.id">
                            <KcCartePrestation
                                :nom="prestation.nom"
                                :description="prestation.description"
                                :image="prestation.image"
                                :prix="prestation.prix"
                                :duree="prestation.duree"
                                :lieu="prestation.lieu"
                                :prestataire="prestation.prestataire"
                            />
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Temoignages -->
            <section v-if="temoignages.length" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.testimonials.eyebrow') }}</p>
                <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.testimonials.title') }}</h2>

                <ul class="mt-8 grid gap-5 md:grid-cols-3">
                    <li v-for="temoignage in temoignages" :key="temoignage.id" class="flex flex-col rounded-lg border border-kc-border bg-kc-surface p-6 shadow-sm">
                        <KcRating :note="temoignage.note" readonly size="sm" />
                        <blockquote class="mt-4 flex-1 text-sm leading-6 text-kc-text-body">« {{ temoignage.commentaire }} »</blockquote>
                        <footer class="mt-5 border-t border-kc-border-soft pt-4 text-xs text-kc-text-subtle">
                            <p class="font-bold text-kc-text">{{ temoignage.auteur }}</p>
                            <p>{{ temoignage.salon }} · {{ temoignage.date }}</p>
                        </footer>
                    </li>
                </ul>
            </section>

            <!-- Comment ca marche -->
            <section id="comment-ca-marche" class="border-t border-kc-border bg-kc-surface">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                    <div class="grid gap-12 lg:grid-cols-[0.75fr_1.25fr]">
                        <div>
                            <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.how.eyebrow') }}</p>
                            <h2 class="mt-3 max-w-md font-display text-3xl font-semibold leading-tight text-kc-text sm:text-4xl">{{ t('pages.home.how.title') }}</h2>
                            <p class="mt-4 max-w-md text-sm leading-6 text-kc-text-muted">{{ t('pages.home.how.description') }}</p>
                            <KcButton class="mt-6" variant="ghost" size="md" :href="route('client.recherche')">
                                {{ t('pages.home.how.cta') }}
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                        <div class="grid divide-y divide-kc-border border-y border-kc-border sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-kc-warning">01 · {{ t('pages.home.steps.search.eyebrow') }}</p>
                                <h3 class="mt-3 text-lg font-bold text-kc-text">{{ t('pages.home.steps.search.title') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.home.steps.search.description') }}</p>
                            </article>
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-kc-accent">02 · {{ t('pages.home.steps.compare.eyebrow') }}</p>
                                <h3 class="mt-3 text-lg font-bold text-kc-text">{{ t('pages.home.steps.compare.title') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.home.steps.compare.description') }}</p>
                            </article>
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-kc-success">03 · {{ t('pages.home.steps.book.eyebrow') }}</p>
                                <h3 class="mt-3 text-lg font-bold text-kc-text">{{ t('pages.home.steps.book.title') }}</h3>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.home.steps.book.description') }}</p>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mx-auto grid max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8">
                <div>
                    <p class="kc-eyebrow text-kc-accent">{{ t('pages.home.professional.eyebrow') }}</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold text-kc-text sm:text-4xl">{{ t('pages.home.professional.title') }}</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-kc-text-muted">{{ t('pages.home.professional.description') }}</p>
                </div>
                <KcButton variant="primary" size="lg" :href="route('register')">
                    {{ t('pages.home.professional.cta') }}
                    <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                </KcButton>
            </section>
        </main>

        <footer class="border-t border-kc-border bg-kc-surface">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-7 text-xs text-kc-text-subtle sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>© {{ new Date().getFullYear() }} KARIM CUT · {{ t('public.tagline') }} · {{ t('public.country') }}</span>
                <div class="flex gap-5">
                    <Link :href="route('client.recherche')" class="kc-link">{{ t('nav.professionals') }}</Link>
                    <Link :href="route('login')" class="kc-link">{{ t('actions.login') }}</Link>
                </div>
            </div>
        </footer>
    </div>
</template>
