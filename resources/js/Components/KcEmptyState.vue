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
    <div class="flex flex-col items-center justify-center rounded-lg border border-dashed border-stone-300 bg-white px-6 py-14 text-center">
        <div v-if="$slots.icon" class="mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-stone-100 text-stone-500">
            <slot name="icon" />
        </div>

        <h3 class="text-lg font-black text-stone-900">{{ title }}</h3>

        <p v-if="description" class="mt-2 max-w-md text-sm leading-6 text-stone-600">
            {{ description }}
        </p>

        <div v-if="$slots.action" class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <slot name="action" />
        </div>

        <slot />
    </div>
</template>
