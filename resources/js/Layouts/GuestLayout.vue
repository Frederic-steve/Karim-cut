<script setup>
import KcLanguageSelector from '@/Components/KcLanguageSelector.vue';
import KcLogo from '@/Components/KcLogo.vue';
import KcThemeToggle from '@/Components/KcThemeToggle.vue';
import KcToaster from '@/Components/KcToaster.vue';
import { t } from '@/utils/i18n';
</script>

<template>
    <div class="grid min-h-screen bg-kc-cream text-kc-text lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <div class="flex min-h-screen flex-col">
            <header class="flex h-16 items-center justify-between gap-3 px-4 sm:px-8 lg:h-20">
                <KcLogo :href="route('home')" :subtitle="t('guest.tagline')" />

                <div class="flex items-center">
                    <KcLanguageSelector />
                    <KcThemeToggle />
                </div>
            </header>

            <main class="flex flex-1 items-center justify-center px-4 py-8 sm:px-8">
                <div class="w-full max-w-md">
                    <slot />
                </div>
            </main>
        </div>

        <!-- Panneau editorial : la photo n'est chargee qu'a partir de `lg`. -->
        <aside class="dark relative hidden overflow-hidden bg-kc-cream text-kc-text lg:block">
            <picture>
                <source media="(min-width: 1024px)" srcset="/images/marque/salon-1920.webp" type="image/webp" />
                <img src="data:," alt="" class="absolute inset-0 h-full w-full object-cover" />
            </picture>
            <div class="absolute inset-0 bg-black/55" />

            <div class="absolute inset-x-0 bottom-0 p-12 xl:p-16">
                <div class="kc-comb mb-8 w-64 text-kc-accent-strong" aria-hidden="true" />
                <p class="max-w-lg font-display text-4xl font-medium leading-[1.12] xl:text-5xl">
                    {{ t('guest.headline') }}
                </p>
                <p class="mt-5 max-w-md text-base leading-7 text-kc-text-body">
                    {{ t('guest.description') }}
                </p>
            </div>
        </aside>

        <KcToaster />
    </div>
</template>
