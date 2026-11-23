<script setup>
import KcButton from '@/Components/KcButton.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcNotificationBell from '@/Components/KcNotificationBell.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcUserMenu from '@/Components/KcUserMenu.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowUpRight } from 'lucide-vue-next';

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'client');
const isLoggedIn = computed(() => Boolean(user.value));
const isAnnuairePage = computed(() => (page.url ?? '').startsWith('/professionnels'));
</script>

<template>
    <div class="flex min-h-screen flex-col bg-kc-cream text-kc-text">
        <header class="sticky top-0 z-30 border-b border-kc-border bg-kc-surface/90 backdrop-blur-sm">
            <div class="mx-auto flex min-h-[72px] max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <KcLogo :href="route('home')" subtitle="Coiffure · barbier · beauté" />

                <nav class="flex flex-wrap items-center gap-1.5 sm:gap-2" aria-label="Navigation principale">
                    <Link
                        :href="route('client.recherche')"
                        :aria-current="isAnnuairePage ? 'page' : undefined"
                        class="rounded-lg px-2 py-2 text-sm font-semibold text-kc-text-muted transition hover:bg-kc-surface-3 hover:text-kc-accent"
                    >
                        Professionnels
                    </Link>
                    <template v-if="isLoggedIn">
                        <KcButton variant="primary" size="md" :href="route('dashboard')">
                            Mon espace
                        </KcButton>
                        <KcNotificationBell />
                        <KcUserMenu :user="user" :role="role" />
                    </template>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="rounded-lg px-2 py-2 text-sm font-semibold text-kc-text-body transition hover:bg-kc-surface-3 hover:text-kc-accent"
                        >
                            Connexion
                        </Link>
                        <KcButton variant="primary" size="md" :href="route('register')">
                            Créer un compte
                        </KcButton>
                    </template>

                    <KcThemeToggle />
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <KcValidationErrors />
            </div>
            <slot />
        </main>

        <footer class="border-t border-stone-200 bg-stone-950 text-stone-300">
            <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 py-10 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-start">
                    <KcLogo :href="route('home')" inverted subtitle="Coiffure · barbier · beauté" />

                    <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-semibold" aria-label="Liens de pied de page">
                        <Link :href="route('home')" class="transition hover:text-amber-200">Accueil</Link>
                        <Link
                            :href="route('client.recherche')"
                            :aria-current="isAnnuairePage ? 'page' : undefined"
                            class="inline-flex items-center gap-1.5 transition hover:text-amber-200"
                        >
                            Trouver un professionnel
                            <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </nav>
                </div>

                <div class="flex flex-col gap-2 border-t border-white/10 pt-5 text-xs text-stone-400 sm:flex-row sm:items-center sm:justify-between">
                    <span>© {{ new Date().getFullYear() }} KARIM CUT · Cameroun</span>
                    <span class="uppercase tracking-[0.18em]">Beauté · Style · Confiance</span>
                </div>
            </div>
        </footer>

        <KcToaster />
    </div>
</template>
