<script setup>
defineProps({
    message: {
        type: String,
        default: null,
    },
});
</script>

<template>
    <div v-show="message">
        <p class="text-sm text-rose-700">
            {{ message }}
        </p>
    </div>
</template>
