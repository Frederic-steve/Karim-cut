<script setup>
import { computed, useId } from 'vue';
import KcField from './KcField.vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    type: {
        type: String,
        default: 'text',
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
    placeholder: {
        type: String,
        default: null,
    },
    error: {
        type: String,
        default: null,
    },
    hint: {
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
});

const emit = defineEmits(['update:modelValue']);

const generatedId = useId();
const fieldId = computed(() => props.id ?? generatedId);
const messageId = computed(() => `${fieldId.value}-message`);

function onInput(event) {
    emit('update:modelValue', event.target.value);
}
</script>

<template>
    <KcField
        :label="label"
        :for="fieldId"
        :error="error"
        :hint="hint"
        :required="required"
        :message-id="messageId"
    >
        <template v-if="$slots.label" #label><slot name="label" /></template>

        <div class="relative">
            <slot name="icon" />
            <input
                :id="fieldId"
                :name="name ?? undefined"
                :type="type"
                :value="modelValue"
                :placeholder="placeholder ?? undefined"
                :required="required"
                :disabled="disabled"
                :autocomplete="autocomplete ?? undefined"
                :aria-invalid="error ? 'true' : undefined"
                :aria-required="required ? 'true' : undefined"
                :aria-describedby="error || hint ? messageId : undefined"
                class="w-full rounded-lg border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10 disabled:cursor-not-allowed disabled:bg-stone-100 disabled:text-stone-500"
                :class="$slots.icon ? 'pl-10' : ''"
                @input="onInput"
            />
        </div>
    </KcField>
</template>
