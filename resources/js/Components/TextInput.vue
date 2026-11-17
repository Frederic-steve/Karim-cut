<script setup>
import { onMounted, ref } from 'vue';

const model = defineModel({
    type: String,
    default: '',
});

defineProps({
    type: {
        type: String,
        default: 'text',
    },
    placeholder: {
        type: String,
        default: null,
    },
    required: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    autocomplete: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: null,
    },
});

const input = ref(null);

onMounted(() => {
    if (input.value?.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <input
        :type="type"
        :name="name ?? undefined"
        :placeholder="placeholder ?? undefined"
        :required="required"
        :disabled="disabled"
        :autocomplete="autocomplete ?? undefined"
        class="w-full rounded-lg border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 disabled:cursor-not-allowed disabled:bg-stone-100 disabled:text-stone-500"
        v-model="model"
        ref="input"
    />
</template>
