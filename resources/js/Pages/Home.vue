<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowRight, ArrowUpRight, CalendarDays, MapPin, Search, Scissors, Sparkles } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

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

const events = [
    {
        category: 'Atelier',
        title: 'Le geste du barbier',
        description: 'Démonstrations de coupe, dégradé et entretien de la barbe par des professionnels du réseau.',
        timing: 'Programmation à venir',
        color: 'border-rose-300',
    },
    {
        category: 'Rencontre',
        title: 'Beauté & savoir-faire local',
        description: 'Un temps d’échange pour découvrir les coiffeuses, salons et talents beauté près de chez vous.',
        timing: 'Prochainement au Cameroun',
        color: 'border-amber-300',
    },
    {
        category: 'Découverte',
        title: 'Les rendez-vous KARIM CUT',
        description: 'Nouveaux styles, conseils et professionnels à découvrir au fil des prochaines rencontres.',
        timing: 'Dates annoncées bientôt',
        color: 'border-emerald-400',
    },
];

function searchProfessionals() {
    router.get(route('client.recherche'), searchForm, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head title="KARIM CUT — Coiffure, barbier & beauté au Cameroun" />

    <div class="min-h-screen bg-[#fbfaf7] text-stone-900">
        <header class="absolute inset-x-0 top-0 z-20 border-b border-white/20 bg-stone-950/20 text-white backdrop-blur-sm">
            <div class="mx-auto flex min-h-[72px] max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-3 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-base font-black text-white shadow-lg">K</span>
                    <span><span class="block text-sm font-black tracking-[0.13em]">KARIM CUT</span><span class="mt-0.5 block text-[9px] uppercase tracking-[0.2em] text-white/75">Cameroun · beauté & style</span></span>
                </Link>
                <nav class="flex flex-wrap items-center gap-1 sm:gap-3" aria-label="Navigation principale">
                    <a href="#decouvrir" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">Découvrir</a>
                    <a href="#evenements" class="hidden px-2 py-2 text-sm font-medium text-white/90 hover:text-white sm:inline-flex">Événements</a>
                    <Link v-if="page.props.auth?.user" :href="workspaceHref" class="rounded-lg bg-white px-4 py-2.5 text-sm font-bold text-stone-900 hover:bg-amber-100">Mon espace</Link>
                    <template v-else>
                        <Link :href="route('login')" class="px-2 py-2 text-sm font-semibold text-white hover:text-amber-200">Connexion</Link>
                        <Link :href="route('register')" class="rounded-lg bg-gradient-to-r from-rose-600 to-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg hover:brightness-105">Rejoindre</Link>
                    </template>
                </nav>
            </div>
        </header>

        <main>
            <section class="relative isolate flex min-h-[690px] items-end overflow-hidden bg-stone-950 text-white sm:min-h-[730px]">
                <img src="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?auto=format&amp;fit=crop&amp;w=2200&amp;q=90" alt="Un barbier réalise une coupe dans son salon" class="absolute inset-0 -z-20 h-full w-full object-cover object-center" fetchpriority="high" />
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#160f0c]/90 via-[#160f0c]/58 to-[#160f0c]/10"></div>
                <div class="absolute inset-x-0 bottom-0 -z-10 h-44 bg-gradient-to-t from-[#160f0c]/70 to-transparent"></div>

                <div class="mx-auto grid w-full max-w-7xl gap-12 px-4 pb-16 pt-36 sm:px-6 sm:pb-20 lg:grid-cols-[minmax(0,1fr)_19rem] lg:items-end lg:px-8">
                    <div class="max-w-3xl">
                        <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-amber-200"><Sparkles class="h-4 w-4" aria-hidden="true" /> Votre beauté, près de chez vous</p>
                        <h1 class="mt-5 max-w-2xl text-5xl font-black leading-[1.02] text-white sm:text-6xl lg:text-7xl">KARIM CUT</h1>
                        <p class="mt-5 max-w-xl text-lg leading-7 text-white/90 sm:text-xl sm:leading-8">Trouvez votre coiffeur, barbier ou professionnel beauté au Cameroun. Comparez les prestations, consultez les profils et choisissez votre rendez-vous.</p>
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <Link :href="route('client.recherche')" class="inline-flex min-h-12 items-center gap-3 rounded-lg bg-gradient-to-r from-rose-600 to-amber-500 px-5 py-3 text-sm font-bold text-white shadow-xl transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-amber-300/60">Trouver un professionnel <ArrowUpRight class="h-4 w-4" aria-hidden="true" /></Link>
                            <a href="#comment-ca-marche" class="inline-flex min-h-12 items-center gap-2 rounded-lg border border-white/50 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm hover:bg-white/20">Comment ça marche <ArrowDown class="h-4 w-4" aria-hidden="true" /></a>
                        </div>
                    </div>
                    <div class="hidden border-l border-white/40 pl-5 text-sm leading-6 text-white/85 lg:block">
                        <p class="font-semibold text-white">Salon ou à domicile</p>
                        <p class="mt-1">Choisissez le lieu qui vous convient et échangez avec le professionnel avant votre rendez-vous.</p>
                    </div>
                </div>
            </section>

            <section id="decouvrir" class="relative z-10 mx-auto -mt-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                <form class="grid gap-3 border border-stone-200 bg-white p-4 shadow-xl shadow-stone-900/5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_auto] lg:p-5" @submit.prevent="searchProfessionals">
                    <label class="text-xs font-bold uppercase tracking-wide text-stone-500">Service ou professionnel
                        <input v-model="searchForm.q" type="search" placeholder="Barbier, tresses, coiffure…" class="mt-2 block w-full rounded-lg border-stone-300 px-3 py-3 text-sm font-normal normal-case tracking-normal text-stone-900 focus:border-rose-500 focus:ring-rose-500" />
                    </label>
                    <label class="text-xs font-bold uppercase tracking-wide text-stone-500">Ville / quartier
                        <span class="relative mt-2 block"><MapPin class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" aria-hidden="true" /><input v-model="searchForm.ville" type="search" placeholder="Douala, Yaoundé…" class="block w-full rounded-lg border-stone-300 py-3 pl-9 pr-3 text-sm font-normal normal-case tracking-normal text-stone-900 focus:border-rose-500 focus:ring-rose-500" /></span>
                    </label>
                    <label class="text-xs font-bold uppercase tracking-wide text-stone-500">Lieu
                        <select v-model="searchForm.lieu" class="mt-2 block w-full rounded-lg border-stone-300 px-3 py-3 text-sm font-normal normal-case tracking-normal text-stone-900 focus:border-rose-500 focus:ring-rose-500"><option value="">Salon ou domicile</option><option value="salon">Au salon</option><option value="domicile">À domicile</option></select>
                    </label>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 self-end rounded-lg bg-stone-900 px-5 py-3 text-sm font-bold text-white transition hover:bg-stone-700"><Search class="h-4 w-4" aria-hidden="true" />Rechercher</button>
                </form>
            </section>

            <section id="comment-ca-marche" class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
                <div class="grid gap-12 lg:grid-cols-[0.75fr_1.25fr]">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.19em] text-rose-700">Simple et transparent</p>
                        <h2 class="mt-3 max-w-md text-3xl font-black leading-tight text-stone-900 sm:text-4xl">Consultez le profil avant de réserver.</h2>
                        <p class="mt-4 max-w-md text-sm leading-6 text-stone-600">La recherche est ouverte à tous. Vous pouvez parcourir les profils et les prestations sans compte; connectez-vous uniquement pour envoyer une demande de rendez-vous.</p>
                        <Link :href="route('client.recherche')" class="mt-6 inline-flex items-center gap-2 text-sm font-bold text-rose-800 underline decoration-rose-300 underline-offset-4 hover:text-stone-900">Parcourir les professionnels <ArrowRight class="h-4 w-4" aria-hidden="true" /></Link>
                    </div>
                    <div class="grid divide-y divide-stone-200 border-y border-stone-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                        <article class="py-5 sm:px-5 sm:py-2"><p class="text-xs font-bold uppercase tracking-[0.16em] text-amber-700">01 · Rechercher</p><h3 class="mt-3 text-lg font-bold text-stone-900">Choisissez vos critères</h3><p class="mt-2 text-sm leading-6 text-stone-600">Entrez une prestation ou une ville et filtrez par salon ou domicile.</p></article>
                        <article class="py-5 sm:px-5 sm:py-2"><p class="text-xs font-bold uppercase tracking-[0.16em] text-rose-700">02 · Comparer</p><h3 class="mt-3 text-lg font-bold text-stone-900">Ouvrez un profil</h3><p class="mt-2 text-sm leading-6 text-stone-600">Consultez spécialité, localisation, services, durée et prix en FCFA.</p></article>
                        <article class="py-5 sm:px-5 sm:py-2"><p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">03 · Réserver</p><h3 class="mt-3 text-lg font-bold text-stone-900">Envoyez la demande</h3><p class="mt-2 text-sm leading-6 text-stone-600">Connectez-vous, choisissez la date et le lieu; le professionnel vous répond.</p></article>
                    </div>
                </div>
            </section>

            <section id="evenements" class="border-y border-stone-200 bg-[#f1eee8]">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-24">
                    <div class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
                        <div><p class="text-xs font-bold uppercase tracking-[0.19em] text-rose-700">À l’agenda</p><h2 class="mt-3 text-3xl font-black text-stone-900 sm:text-4xl">Les rencontres KARIM CUT</h2><p class="mt-3 max-w-xl text-sm leading-6 text-stone-600">Ateliers, démonstrations et rendez-vous autour de la coiffure et de la beauté. Les prochaines dates seront annoncées ici.</p></div>
                        <CalendarDays class="hidden h-10 w-10 text-rose-700 sm:block" aria-hidden="true" />
                    </div>
                    <div class="mt-10 grid gap-0 border-y border-stone-300 md:grid-cols-3 md:divide-x md:divide-stone-300">
                        <article v-for="(event, index) in events" :key="event.title" class="border-b border-stone-300 py-6 md:border-b-0 md:px-6 md:py-7" :class="index === 0 ? 'md:pl-0' : ''">
                            <div class="flex items-center justify-between gap-3"><span class="text-xs font-bold uppercase tracking-[0.16em] text-rose-800">{{ event.category }}</span><span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-stone-500"><span class="h-2 w-2 rounded-full bg-amber-500"></span>{{ event.timing }}</span></div>
                            <h3 class="mt-4 text-xl font-bold text-stone-900">{{ event.title }}</h3>
                            <p class="mt-3 text-sm leading-6 text-stone-600">{{ event.description }}</p>
                            <Link :href="route('client.recherche')" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-stone-800 hover:text-rose-800">Découvrir le réseau <ArrowRight class="h-4 w-4" aria-hidden="true" /></Link>
                        </article>
                    </div>
                </div>
            </section>

            <section class="mx-auto grid max-w-7xl gap-10 px-4 py-20 sm:px-6 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8 lg:py-24">
                <div><p class="text-xs font-bold uppercase tracking-[0.19em] text-rose-700">Vous êtes professionnel ?</p><h2 class="mt-3 text-3xl font-black text-stone-900 sm:text-4xl">Faites connaître votre savoir-faire.</h2><p class="mt-3 max-w-2xl text-sm leading-6 text-stone-600">Créez votre profil, publiez vos prestations et recevez des demandes en salon ou à domicile.</p></div>
                <Link :href="route('register')" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-lg bg-stone-900 px-5 py-3 text-sm font-bold text-white hover:bg-stone-700">Créer un compte professionnel <ArrowUpRight class="h-4 w-4" aria-hidden="true" /></Link>
            </section>
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-7 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8"><span>© {{ new Date().getFullYear() }} KARIM CUT · Coiffure, barbier & beauté au Cameroun</span><div class="flex gap-5"><Link :href="route('client.recherche')" class="hover:text-rose-700">Professionnels</Link><Link :href="route('login')" class="hover:text-rose-700">Connexion</Link></div></div>
        </footer>
    </div>
</template>
