<script setup>
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcRating from '@/Components/KcRating.vue';
import KcStat from '@/Components/KcStat.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUpRight, MapPin, Search, Sparkles, Store } from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { formatCurrency } from '@/utils/currency';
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
    <Head title="KARIM CUT — Coiffure, barbier & beauté au Cameroun" />

    <div class="min-h-screen bg-kc-cream text-stone-900">
        <header class="absolute inset-x-0 top-0 z-20 border-b border-white/20 bg-stone-950/20 text-white backdrop-blur-sm">
            <div class="mx-auto flex min-h-[72px] max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <KcLogo :href="route('home')" inverted subtitle="Cameroun · beauté & style" />
                <nav class="flex flex-wrap items-center gap-1 sm:gap-3" aria-label="Navigation principale">
                    <a href="#decouvrir" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">Découvrir</a>
                    <a href="#professionnels" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">Professionnels</a>
                    <Link v-if="page.props.auth?.user" :href="workspaceHref" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-stone-900 transition hover:bg-amber-100">Mon espace</Link>
                    <template v-else>
                        <Link :href="route('login')" class="px-2 py-2 text-sm font-semibold text-white transition hover:text-amber-200">Connexion</Link>
                        <KcButton variant="primary" size="md" :href="route('register')">Rejoindre</KcButton>
                    </template>
                </nav>
            </div>
        </header>

        <main>
            <section class="relative isolate flex min-h-[690px] items-end overflow-hidden bg-stone-950 text-white sm:min-h-[730px]">
                <img src="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&amp;fit=crop&amp;w=2200&amp;q=90" alt="Un barbier réalise une coupe dans son salon" class="absolute inset-0 -z-20 h-full w-full object-cover object-center" fetchpriority="high" />
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-kc-ink/90 via-kc-ink/60 to-kc-ink/10"></div>
                <div class="absolute inset-x-0 bottom-0 -z-10 h-44 bg-gradient-to-t from-kc-ink/70 to-transparent"></div>

                <div class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-16 pt-36 sm:px-6 sm:pb-20 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-end lg:px-8">
                    <div class="max-w-3xl">
                        <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.19em] text-amber-200">
                            <Sparkles class="h-4 w-4" aria-hidden="true" />
                            Votre beauté, près de chez vous
                        </p>
                        <h1 class="mt-5 max-w-2xl font-display text-5xl font-semibold leading-[1.02] text-white sm:text-6xl lg:text-7xl">KARIM CUT</h1>
                        <p class="mt-5 max-w-xl text-lg leading-7 text-white/90 sm:text-xl sm:leading-8">
                            Trouvez votre coiffeur, barbier ou professionnel beauté au Cameroun. Comparez les prestations, consultez les profils et choisissez votre rendez-vous.
                        </p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <KcButton variant="primary" size="lg" :href="route('client.recherche')">
                                Trouver un professionnel
                                <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                            <a href="#comment-ca-marche" class="inline-flex min-h-12 items-center gap-2 rounded-lg border border-white/50 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20 focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-300/60">
                                Comment ça marche
                                <ArrowDown class="h-4 w-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>

                    <div class="hidden border-l border-white/40 pl-5 text-sm leading-6 text-white/85 lg:block">
                        <p class="font-semibold text-white">Salon ou à domicile</p>
                        <p class="mt-1">Choisissez le lieu qui vous convient et échangez avec le professionnel avant votre rendez-vous.</p>
                    </div>
                </div>
            </section>

            <!-- Recherche -->
            <section id="decouvrir" class="relative z-10 mx-auto -mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                <form class="grid gap-3 rounded-lg border border-stone-200 bg-white p-4 shadow-xl shadow-stone-900/5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto] lg:p-5" @submit.prevent="searchProfessionals">
                    <label class="kc-label" for="recherche-service">
                        Service ou professionnel
                        <input id="recherche-service" v-model="searchForm.q" type="search" placeholder="Barbier, tresses, coiffure…" class="mt-2 block w-full rounded-lg border-stone-300 px-3 py-3 text-sm font-normal normal-case tracking-normal text-stone-900 shadow-sm transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10" />
                    </label>
                    <label class="kc-label" for="recherche-ville">
                        Ville / quartier
                        <span class="relative mt-2 block">
                            <MapPin class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" aria-hidden="true" />
                            <input id="recherche-ville" v-model="searchForm.ville" type="search" :placeholder="villePlaceholder" class="block w-full rounded-lg border-stone-300 py-3 pl-9 pr-3 text-sm font-normal normal-case tracking-normal text-stone-900 shadow-sm transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10" />
                        </span>
                    </label>
                    <label class="kc-label" for="recherche-lieu">
                        Lieu
                        <select id="recherche-lieu" v-model="searchForm.lieu" class="mt-2 block w-full rounded-lg border-stone-300 px-3 py-3 text-sm font-normal normal-case tracking-normal text-stone-900 shadow-sm transition focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10">
                            <option value="">Salon ou domicile</option>
                            <option value="salon">Au salon</option>
                            <option value="domicile">À domicile</option>
                        </select>
                    </label>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 self-end rounded-lg bg-gradient-to-r from-rose-600 to-amber-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-900/10 transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Rechercher
                    </button>
                </form>
            </section>

            <!-- Chiffres cles -->
            <section v-if="stats.length" class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <KcStat v-for="stat in stats" :key="stat.label" :label="stat.label" :value="stat.value" />
                </div>
            </section>

            <!-- Categories -->
            <section v-if="categories.length" class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
                <p class="kc-eyebrow text-rose-700">Nos métiers</p>
                <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-stone-900 sm:text-4xl">Une catégorie pour chaque savoir-faire</h2>

                <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="categorie in categories" :key="categorie.libelle">
                        <button type="button" class="flex w-full items-center justify-between gap-3 rounded-lg border border-stone-200 bg-white px-5 py-4 text-left shadow-sm transition hover:border-rose-200 hover:shadow-md focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30" @click="searchInCategory(categorie.libelle)">
                            <span class="text-sm font-bold text-stone-900">{{ categorie.libelle }}</span>
                            <KcBadge variant="rose">{{ categorie.nombre }} pro{{ categorie.nombre > 1 ? 's' : '' }}</KcBadge>
                        </button>
                    </li>
                </ul>
            </section>

            <!-- Professionnels -->
            <section id="professionnels" class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p class="kc-eyebrow text-rose-700">Le réseau</p>
                        <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-stone-900 sm:text-4xl">Professionnels disponibles</h2>
                    </div>
                    <KcButton variant="outline" size="md" :href="route('client.recherche')">
                        Tout parcourir
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </KcButton>
                </div>

                <div v-if="prestataires.length" class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    <article v-for="prestataire in prestataires" :key="prestataire.id" class="flex flex-col rounded-lg border border-stone-200 bg-white p-5 shadow-sm transition hover:border-rose-200 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-base font-black text-stone-900">{{ prestataire.nom }}</h3>
                                <p class="mt-1 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">{{ prestataire.type }}</p>
                            </div>
                            <KcRating v-if="noteNumerique(prestataire.note)" :note="noteNumerique(prestataire.note)" :count="prestataire.nombre_avis" size="sm" />
                        </div>

                        <p class="mt-3 inline-flex items-center gap-1.5 text-sm text-stone-600">
                            <Store class="h-4 w-4 text-stone-400" aria-hidden="true" />
                            {{ prestataire.ville }}<template v-if="prestataire.quartier"> · {{ prestataire.quartier }}</template>
                        </p>

                        <ul v-if="prestataire.services.length" class="mt-4 space-y-1.5">
                            <li v-for="service in prestataire.services" :key="service.nom" class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate text-stone-600">{{ service.nom }}</span>
                                <span class="shrink-0 font-bold text-stone-900">{{ formatCurrency(service.prix) }}</span>
                            </li>
                        </ul>
                        <p v-else class="mt-4 text-sm italic text-stone-500">Prestations bientôt en ligne</p>

                        <div class="mt-auto pt-5">
                            <KcButton variant="outline" size="sm" :href="route('client.prestataire.show', prestataire.id)">
                                Voir la fiche
                                <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                    </article>
                </div>

                <KcEmptyState v-else class="mt-8" title="Aucun professionnel validé pour le moment" description="Les fiches validées par KARIM CUT apparaissent ici avec leurs prestations et leurs tarifs.">
                    <template #icon>
                        <Store class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton variant="primary" size="md" :href="route('client.recherche')">Explorer les professionnels</KcButton>
                    </template>
                </KcEmptyState>
            </section>

            <!-- Prestations -->
            <section v-if="prestations.length" class="mt-20 border-y border-stone-200 bg-kc-sand">
                <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                    <p class="kc-eyebrow text-rose-700">Prestations</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-stone-900 sm:text-4xl">Des services clairs, des prix affichés</h2>

                    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <li v-for="prestation in prestations" :key="prestation.id" class="flex flex-col rounded-lg border border-stone-200 bg-white p-5 shadow-sm">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-black text-stone-900">{{ prestation.nom }}</h3>
                                <span class="shrink-0 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-800">
                                    {{ prestation.lieu === 'domicile' ? 'Ã domicile' : 'En salon' }}
                                </span>
                            </div>
                            <p class="mt-2 text-sm leading-6 text-stone-600">{{ prestation.description }}</p>
                            <p class="mt-2 text-xs font-bold uppercase tracking-[0.12em] text-stone-500">{{ prestation.prestataire }}</p>
                            <div class="mt-4 flex items-center justify-between gap-3 border-t border-stone-100 pt-4">
                                <span class="text-sm font-bold text-stone-900">{{ formatCurrency(prestation.prix) }}</span>
                                <span v-if="prestation.duree" class="text-xs font-medium text-stone-500">{{ prestation.duree }} min</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Temoignages -->
            <section v-if="temoignages.length" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                <p class="kc-eyebrow text-rose-700">Avis clients</p>
                <h2 class="mt-3 font-display text-3xl font-semibold leading-tight text-stone-900 sm:text-4xl">Ce quâen disent nos clients</h2>

                <ul class="mt-8 grid gap-5 md:grid-cols-3">
                    <li v-for="temoignage in temoignages" :key="temoignage.id" class="flex flex-col rounded-lg border border-stone-200 bg-white p-6 shadow-sm">
                        <KcRating :note="temoignage.note" readonly size="sm" />
                        <blockquote class="mt-4 flex-1 text-sm leading-6 text-stone-700">« {{ temoignage.commentaire }} »</blockquote>
                        <footer class="mt-5 border-t border-stone-100 pt-4 text-xs text-stone-500">
                            <p class="font-bold text-stone-900">{{ temoignage.auteur }}</p>
                            <p>{{ temoignage.salon }} · {{ temoignage.date }}</p>
                        </footer>
                    </li>
                </ul>
            </section>

            <!-- Comment ca marche -->
            <section id="comment-ca-marche" class="border-t border-stone-200 bg-white">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                    <div class="grid gap-12 lg:grid-cols-[0.75fr_1.25fr]">
                        <div>
                            <p class="kc-eyebrow text-rose-700">Simple et transparent</p>
                            <h2 class="mt-3 max-w-md font-display text-3xl font-semibold leading-tight text-stone-900 sm:text-4xl">Consultez le profil avant de réserver.</h2>
                            <p class="mt-4 max-w-md text-sm leading-6 text-stone-600">La recherche est ouverte à tous. Vous pouvez parcourir les profils et les prestations sans compte ; connectez-vous uniquement pour envoyer une demande de rendez-vous.</p>
                            <KcButton class="mt-6" variant="ghost" size="md" :href="route('client.recherche')">
                                Parcourir les professionnels
                                <ArrowRight class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                        <div class="grid divide-y divide-stone-200 border-y border-stone-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-amber-700">01 · Rechercher</p>
                                <h3 class="mt-3 text-lg font-bold text-stone-900">Choisissez vos critères</h3>
                                <p class="mt-2 text-sm leading-6 text-stone-600">Entrez une prestation ou une ville et filtrez par salon ou domicile.</p>
                            </article>
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-rose-700">02 · Comparer</p>
                                <h3 class="mt-3 text-lg font-bold text-stone-900">Ouvrez un profil</h3>
                                <p class="mt-2 text-sm leading-6 text-stone-600">Consultez spécialité, localisation, services, durée, prix et avis clients.</p>
                            </article>
                            <article class="py-5 sm:px-5 sm:py-2">
                                <p class="kc-eyebrow text-emerald-700">03 · Reserver</p>
                                <h3 class="mt-3 text-lg font-bold text-stone-900">Envoyez la demande</h3>
                                <p class="mt-2 text-sm leading-6 text-stone-600">Connectez-vous, choisissez la date et le lieu ; le professionnel vous répond.</p>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mx-auto grid max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8">
                <div>
                    <p class="kc-eyebrow text-rose-700">Vous êtes professionnel ?</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold text-stone-900 sm:text-4xl">Faites connaître votre savoir-faire.</h2>
                    <p class="mt-3 max-w-2xl text-sm leading-6 text-stone-600">Créez votre profil, publiez vos prestations et recevez des demandes en salon ou à domicile.</p>
                </div>
                <KcButton variant="primary" size="lg" :href="route('register')">
                    Créer un compte professionnel
                    <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                </KcButton>
            </section>
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-7 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>© {{ new Date().getFullYear() }} KARIM CUT · Coiffure, barbier & beauté au Cameroun</span>
                <div class="flex gap-5">
                    <Link :href="route('client.recherche')" class="kc-link">Professionnels</Link>
                    <Link :href="route('login')" class="kc-link">Connexion</Link>
                </div>
            </div>
        </footer>
    </div>
</template>
