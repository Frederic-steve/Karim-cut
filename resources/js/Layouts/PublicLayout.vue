<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="min-h-screen bg-[#fbfaf7] text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex min-h-16 max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="inline-flex items-center gap-3 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-base font-black text-white">K</span>
                    <span><span class="block text-sm font-black tracking-[0.12em]">KARIM CUT</span><span class="mt-0.5 block text-[9px] uppercase tracking-[0.18em] text-stone-500">Coiffure · barbier · beauté</span></span>
                </Link>
                <nav class="flex flex-wrap items-center gap-2 sm:gap-4" aria-label="Navigation principale">
                    <Link :href="route('client.recherche')" class="px-2 py-2 text-sm font-medium text-stone-600 hover:text-rose-700">Professionnels</Link>
                    <Link v-if="page.props.auth?.user" :href="route('dashboard')" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-700">Mon espace</Link>
                    <template v-else>
                        <Link :href="route('login')" class="px-2 py-2 text-sm font-medium text-stone-700 hover:text-rose-700">Connexion</Link>
                        <Link :href="route('register')" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Créer un compte</Link>
                    </template>
                </nav>
            </div>
        </header>
        <main><slot /></main>
        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-6 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <span>© {{ new Date().getFullYear() }} KARIM CUT · Cameroun</span>
                <div class="flex gap-4"><Link :href="route('home')" class="hover:text-rose-700">Accueil</Link><Link :href="route('client.recherche')" class="hover:text-rose-700">Trouver un professionnel</Link></div>
            </div>
        </footer>
    </div>
</template>
