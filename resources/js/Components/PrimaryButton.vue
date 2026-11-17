<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-rose-600 to-amber-500 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-rose-900/10 transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30 disabled:pointer-events-none disabled:opacity-60"
    >
        <slot />
    </button>
</template>
