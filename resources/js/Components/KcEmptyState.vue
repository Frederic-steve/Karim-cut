<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center rounded-xl border border-kc-border bg-kc-surface px-6 py-10 text-center">
        <div class="relative mb-5 flex h-11 w-28 items-end justify-center" aria-hidden="true">
            <span class="kc-comb absolute inset-x-0 bottom-0 text-kc-accent-border" />
            <span v-if="$slots.icon" class="relative mb-3.5 bg-kc-surface px-2 text-kc-accent-strong [&>svg]:h-6 [&>svg]:w-6">
                <slot name="icon" />
            </span>
        </div>

        <h3 class="text-base font-semibold text-kc-text">{{ title }}</h3>

        <p v-if="description" class="mt-1.5 max-w-md text-sm leading-6 text-kc-text-muted">
            {{ description }}
        </p>

        <div v-if="$slots.action" class="mt-5 flex flex-wrap items-center justify-center gap-2">
            <slot name="action" />
        </div>

        <slot />
    </div>
</template>
