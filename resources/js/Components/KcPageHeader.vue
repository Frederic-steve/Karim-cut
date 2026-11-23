<script setup>
defineProps({
    eyebrow: {
        type: String,
        default: null,
    },
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl">
            <p v-if="eyebrow" class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">
                {{ eyebrow }}
            </p>
            <h1 class="mt-2 text-3xl font-black leading-tight text-kc-text sm:text-4xl">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-3 text-sm leading-6 text-kc-text-muted">
                {{ subtitle }}
            </p>
            <slot />
        </div>

        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap items-center gap-3">
            <slot name="actions" />
        </div>
    </header>
</template>
