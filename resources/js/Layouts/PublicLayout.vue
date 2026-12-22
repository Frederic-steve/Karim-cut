<script setup>
import KcButton from '@/Components/KcButton.vue';
import KcLanguageSelector from '@/Components/KcLanguageSelector.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcNotificationBell from '@/Components/KcNotificationBell.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import KcUserMenu from '@/Components/KcUserMenu.vue';
import KcValidationErrors from '@/Components/KcValidationErrors.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { t } from '@/utils/i18n';

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
const role = computed(() => user.value?.role ?? 'client');
const isLoggedIn = computed(() => Boolean(user.value));
const isAnnuairePage = computed(() => (page.url ?? '').startsWith('/professionnels'));
</script>

<template>
    <div class="flex min-h-screen flex-col bg-kc-cream text-kc-text">
        <a href="#contenu" class="kc-skip-link">{{ t('app.skip_to_content') }}</a>

        <header class="sticky top-0 z-30 border-b border-kc-border bg-kc-cream">
            <div class="mx-auto flex h-16 max-w-7xl items-center gap-2 px-4 sm:px-6 lg:px-8">
                <KcLogo :href="route('home')" class="max-[359px]:[&>span:last-child]:hidden" />

                <nav class="ml-auto flex items-center gap-1 lg:ml-8 lg:flex-1" :aria-label="t('public.nav_aria')">
                    <Link
                        :href="route('client.recherche')"
                        :aria-current="isAnnuairePage ? 'page' : undefined"
                        class="hidden rounded-lg px-3 py-2 text-sm font-medium transition-colors hover:text-kc-text md:inline-flex"
                        :class="isAnnuairePage ? 'text-kc-text underline decoration-kc-accent decoration-2 underline-offset-8' : 'text-kc-text-muted'"
                    >
                        {{ t('nav.professionals') }}
                    </Link>
                </nav>

                <div class="flex items-center">
                    <KcLanguageSelector />
                    <KcThemeToggle />
                    <KcNotificationBell v-if="isLoggedIn" />
                    <KcUserMenu v-if="isLoggedIn" :user="user" :role="role" />
                </div>

                <template v-if="isLoggedIn">
                    <KcButton variant="dark" size="sm" :href="route('dashboard')" class="hidden md:inline-flex">
                        {{ t('user_menu.my_space') }}
                    </KcButton>
                </template>
                <template v-else>
                    <KcButton variant="ghost" size="sm" :href="route('login')">{{ t('actions.login') }}</KcButton>
                    <KcButton variant="dark" size="sm" :href="route('register')" class="hidden sm:inline-flex">
                        {{ t('actions.register') }}
                    </KcButton>
                </template>
            </div>
        </header>

        <main id="contenu" tabindex="-1" class="flex-1 outline-none">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <KcValidationErrors />
            </div>
            <slot />
        </main>

        <footer class="dark bg-kc-cream text-kc-text">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col justify-between gap-8 py-10 sm:flex-row sm:items-center">
                    <KcLogo :href="route('home')" :subtitle="t('public.tagline')" />

                    <nav class="flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-kc-text-body" :aria-label="t('public.footer_aria')">
                        <Link :href="route('home')" class="kc-link py-1">{{ t('public.home') }}</Link>
                        <Link :href="route('client.recherche')" class="kc-link py-1">{{ t('public.find_professional') }}</Link>
                        <Link v-if="! isLoggedIn" :href="route('login')" class="kc-link py-1">{{ t('actions.login') }}</Link>
                        <Link v-if="! isLoggedIn" :href="route('register')" class="kc-link py-1">{{ t('actions.register') }}</Link>
                    </nav>
                </div>

                <div class="kc-comb text-kc-border-strong" aria-hidden="true" />

                <div class="flex flex-col gap-1 py-6 text-sm text-kc-text-subtle sm:flex-row sm:justify-between">
                    <span>© {{ new Date().getFullYear() }} KARIM CUT · {{ t('public.country') }}</span>
                    <span>{{ t('public.slogan') }}</span>
                </div>
            </div>
        </footer>

        <KcToaster />
    </div>
</template>
