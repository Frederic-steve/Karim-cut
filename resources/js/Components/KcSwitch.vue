<script setup>
import { computed } from 'vue';

/**
 * Interrupteur (actif / inactif).
 *
 * Distint de KcCheckbox : il exprime un etat actif, pas un coche.
 */
const props = defineProps({
    modelValue: {
        type: Boolean,
        default: false,
    },
    label: {
        type: String,
        default: null,
    },
    description: {
        type: String,
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    id: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['update:modelValue']);

const toggle = computed(() => (props.disabled ? null : !props.modelValue));

function onChange() {
    if (toggle.value !== null) {
        emit('update:modelValue', toggle.value);
    }
}
</script>

<template>
    <div class="flex items-start justify-between gap-4">
        <div v-if="label || description" class="min-w-0">
            <label :for="id" class="block text-sm font-bold text-kc-text">{{ label }}</label>
            <p v-if="description" class="mt-1 text-xs leading-5 text-kc-text-subtle">{{ description }}</p>
        </div>

        <button
            :id="id"
            type="button"
            role="switch"
            :aria-checked="modelValue ? 'true' : 'false'"
            :aria-label="label || undefined"
            :disabled="disabled"
            class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition duration-base ease-brand disabled:cursor-not-allowed disabled:opacity-50"
            :class="modelValue ? 'bg-kc-accent' : 'bg-kc-border-strong'"
            @click="onChange"
        >
            <span
                class="inline-block h-5 w-5 transform rounded-full bg-kc-surface shadow-sm transition duration-base ease-brand"
                :class="modelValue ? 'translate-x-5' : 'translate-x-0.5'"
            />
        </button>
    </div>
</template>
