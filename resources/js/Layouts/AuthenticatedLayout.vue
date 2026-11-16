<script setup>
import { computed, ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Banknote, CalendarDays, ClipboardList, LayoutDashboard, MessageCircle, Scissors, Sparkles, Store } from 'lucide-vue-next';

const showingNavigationDropdown = ref(false);
const page = usePage();
const isPrestataire = computed(() => page.props.auth?.user?.role === 'prestataire');
const prestataireNavigation = [
    { label: 'Tableau de bord', route: 'prestataire.dashboard', active: 'prestataire.dashboard', icon: LayoutDashboard },
    { label: 'Fiche du salon', route: 'prestataire.profil.edit', active: 'prestataire.profil.*', icon: Store },
    { label: 'Planning', route: 'prestataire.planning', active: 'prestataire.planning', icon: CalendarDays },
    { label: 'Mes services', route: 'prestataire.services', active: 'prestataire.services', icon: Scissors },
    { label: 'Réservations', route: 'prestataire.commandes', active: 'prestataire.commandes', icon: ClipboardList },
    { label: 'Messagerie', route: 'prestataire.messagerie', active: 'prestataire.messagerie', icon: MessageCircle },
    { label: 'Paiements', route: 'prestataire.paiements', active: 'prestataire.paiements', icon: Banknote },
    { label: 'Abonnement', route: 'prestataire.abonnements', active: 'prestataire.abonnements', icon: Sparkles },
];

function isNavigationActive(item) {
    return route().current(item.active)
        || (item.route === 'prestataire.messagerie' && route().current('prestataire.messagerie.show'));
}
</script>

<template>
    <div>
        <div v-if="isPrestataire" class="min-h-screen bg-stone-50 lg:flex">
            <aside class="hidden w-64 shrink-0 flex-col border-r border-stone-200 bg-white lg:flex">
                <Link :href="route('prestataire.dashboard')" class="flex h-20 items-center gap-3 border-b border-stone-200 px-6">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-base font-black text-white">K</span>
                    <span><span class="block text-sm font-black tracking-[0.12em] text-stone-900">KARIM CUT</span><span class="mt-0.5 block text-[9px] uppercase tracking-[0.16em] text-stone-500">Espace professionnel</span></span>
                </Link>
                <nav class="flex-1 space-y-1 px-3 py-5" aria-label="Navigation prestataire">
                    <Link v-for="item in prestataireNavigation" :key="item.route" :href="route(item.route)" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition" :class="isNavigationActive(item) ? 'bg-rose-50 text-rose-800' : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900'">
                        <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>
                <div class="border-t border-stone-200 p-4">
                    <p class="truncate px-2 text-sm font-semibold text-stone-900">{{ $page.props.auth.user.name }}</p>
                    <Link :href="route('profile.edit')" class="mt-2 block rounded-lg px-2 py-2 text-sm text-stone-600 hover:bg-stone-50 hover:text-stone-900">Mon profil</Link>
                    <Link :href="route('logout')" method="post" as="button" class="mt-1 w-full rounded-lg px-2 py-2 text-left text-sm text-stone-600 hover:bg-stone-50 hover:text-rose-700">Déconnexion</Link>
                </div>
            </aside>

            <div class="min-w-0 flex-1">
                <div class="sticky top-0 z-30 border-b border-stone-200 bg-white lg:hidden">
                    <div class="flex h-16 items-center justify-between px-4">
                        <Link :href="route('prestataire.dashboard')" class="flex items-center gap-2"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-amber-400 via-rose-400 to-fuchsia-500 text-sm font-black text-white">K</span><span class="text-sm font-black tracking-wide">KARIM CUT</span></Link>
                        <button type="button" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700" :aria-expanded="showingNavigationDropdown" @click="showingNavigationDropdown = !showingNavigationDropdown">{{ showingNavigationDropdown ? 'Fermer' : 'Menu' }}</button>
                    </div>
                    <nav v-if="showingNavigationDropdown" class="grid grid-cols-2 gap-1 border-t border-stone-200 p-3" aria-label="Navigation prestataire mobile">
                        <Link v-for="item in prestataireNavigation" :key="item.route" :href="route(item.route)" class="flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm font-medium" :class="isNavigationActive(item) ? 'bg-rose-50 text-rose-800' : 'text-stone-600 hover:bg-stone-50'" @click="showingNavigationDropdown = false"><component :is="item.icon" class="h-4 w-4" aria-hidden="true" />{{ item.label }}</Link>
                        <Link :href="route('logout')" method="post" as="button" class="col-span-2 rounded-lg px-3 py-2.5 text-left text-sm text-stone-600 hover:bg-stone-50">Déconnexion</Link>
                    </nav>
                </div>

                <header v-if="$slots.header" class="border-b border-stone-200 bg-white">
                    <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8"><slot name="header" /></div>
                </header>
                <main><slot /></main>
            </div>
        </div>

        <div v-else class="min-h-screen bg-gray-100">
            <nav
                class="border-b border-gray-100 bg-white"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo
                                        class="block h-9 w-auto fill-current text-gray-800"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profile
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                @click="
                                    showingNavigationDropdown =
                                        !showingNavigationDropdown
                                "
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div
                        class="border-t border-gray-200 pb-1 pt-4"
                    >
                        <div class="px-4">
                            <div
                                class="text-base font-medium text-gray-800"
                            >
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profile
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header
                class="bg-white shadow"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
