<script setup>
defineProps({
    title: {
        type: String,
        default: null,
    },
    subtitle: {
        type: String,
        default: null,
    },
    padded: {
        type: Boolean,
        default: true,
    },
    featured: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <section class="rounded-xl border border-kc-border bg-kc-surface" :class="featured ? 'shadow-raised' : ''">
        <header
            v-if="$slots.header || title || subtitle"
            class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 sm:px-6"
        >
            <slot name="header">
                <div class="min-w-0">
                    <h2 v-if="title" class="text-lg font-semibold leading-snug text-kc-text">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-0.5 text-sm leading-6 text-kc-text-muted">{{ subtitle }}</p>
                </div>
            </slot>
        </header>

        <div :class="padded ? 'p-5 sm:px-6' : ''">
            <slot />
        </div>

        <footer v-if="$slots.footer" class="border-t border-kc-border px-5 py-4 sm:px-6">
            <slot name="footer" />
        </footer>
    </section>
</template>
