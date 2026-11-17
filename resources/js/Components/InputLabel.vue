<script setup>
defineProps({
    value: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <label class="block text-xs font-bold uppercase tracking-[0.12em] text-stone-500">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
