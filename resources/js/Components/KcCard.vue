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
    <section
        class="rounded-lg border border-kc-border bg-kc-surface"
        :class="featured ? 'shadow-xl shadow-stone-900/5' : 'shadow-sm'"
    >
        <header
            v-if="$slots.header || title || subtitle"
            class="flex flex-wrap items-start justify-between gap-3 border-b border-kc-border px-5 py-4 sm:px-6"
        >
            <slot name="header">
                <div>
                    <h2 v-if="title" class="text-lg font-black leading-tight text-kc-text">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-1 text-sm leading-6 text-kc-text-muted">{{ subtitle }}</p>
                </div>
            </slot>
        </header>

        <div :class="padded ? 'px-5 py-5 sm:px-6' : ''">
            <slot />
        </div>

        <footer
            v-if="$slots.footer"
            class="border-t border-kc-border bg-kc-surface-2 px-5 py-4 sm:px-6"
        >
            <slot name="footer" />
        </footer>
    </section>
</template>
