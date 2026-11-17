<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        :disabled="disabled"
        v-model="proxyChecked"
        class="h-4 w-4 rounded border-stone-300 bg-white text-rose-600 shadow-sm outline-none transition focus:border-rose-500 focus:ring-4 focus:ring-rose-500/20"
    />
</template>
