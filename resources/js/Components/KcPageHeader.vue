<script setup>
defineProps({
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
    <div class="flex flex-col gap-5 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
        <div class="min-w-0 max-w-2xl">
            <h1 class="font-display text-[1.75rem] font-medium leading-tight text-kc-text sm:text-[2rem]">
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-1.5 text-sm leading-6 text-kc-text-muted sm:text-base">
                {{ subtitle }}
            </p>
            <slot />
        </div>

        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2 sm:shrink-0">
            <slot name="actions" />
        </div>
    </div>
</template>
