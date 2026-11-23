<script setup>
import { computed, useId } from 'vue';

const props = defineProps({
    modelValue: {
        type: Boolean,
        default: false,
    },
    label: {
        type: String,
        default: null,
    },
    id: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: null,
    },
    value: {
        type: [String, Number, Boolean],
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const generatedId = useId();
const fieldId = computed(() => props.id ?? generatedId);

function onChange(event) {
    emit('update:modelValue', event.target.checked);
}
</script>

<template>
    <div class="flex items-start gap-3">
        <input
            :id="fieldId"
            :name="name ?? undefined"
            type="checkbox"
            :value="value ?? 'on'"
            :checked="modelValue"
            :disabled="disabled"
            class="mt-0.5 h-4 w-4 shrink-0 rounded border-kc-border-strong bg-kc-surface text-kc-accent shadow-sm outline-none transition focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/20 disabled:cursor-not-allowed disabled:opacity-60"
            @change="onChange"
        />

        <label
            :for="fieldId"
            class="text-sm leading-6 text-kc-text-body"
        >
            <slot>{{ label }}</slot>
        </label>
    </div>
</template>
