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
        class="rounded-lg border border-stone-200 bg-white"
        :class="featured ? 'shadow-xl shadow-stone-900/5' : 'shadow-sm'"
    >
        <header
            v-if="$slots.header || title || subtitle"
            class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-200 px-5 py-4 sm:px-6"
        >
            <slot name="header">
                <div>
                    <h2 v-if="title" class="text-lg font-black leading-tight text-stone-900">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-1 text-sm leading-6 text-stone-600">{{ subtitle }}</p>
                </div>
            </slot>
        </header>

        <div :class="padded ? 'px-5 py-5 sm:px-6' : ''">
            <slot />
        </div>

        <footer
            v-if="$slots.footer"
            class="border-t border-stone-200 bg-stone-50 px-5 py-4 sm:px-6"
        >
            <slot name="footer" />
        </footer>
    </section>
</template>
