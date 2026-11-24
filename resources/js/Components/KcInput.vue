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
    /** Contraintes HTML natives, transmises telles quelles a l'input. */
    min: {
        type: [String, Number],
        default: null,
    },
    max: {
        type: [String, Number],
        default: null,
    },
    step: {
        type: [String, Number],
        default: null,
    },
    maxlength: {
        type: [String, Number],
        default: null,
    },
    /** Longueur minimale acceptee (contrainte HTML native). */
    minlength: {
        type: [String, Number],
        default: null,
    },
    /** Types MIME acceptes (champs fichier). */
    accept: {
        type: String,
        default: null,
    },
    /**
     * Nom accessible du champ, applique directement a l'input.
     *
     * Utile quand le champ est place dans un tableau ou un groupe de boutons
     * ou le libelle visuel ne peut pas etre rendu (champ de formulaire en
     * ligne compacte).
     */
    ariaLabel: {
        type: String,
        default: null,
    },
    /**
     * Modificateurs de `v-model` (`v-model.number`).
     *
     * Vue les transmet au composant : sans ce support, la valeur reste une
     * chaine et les champs numeriques perdent leur type.
     */
    modelModifiers: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['update:modelValue']);

const generatedId = useId();
const fieldId = computed(() => props.id ?? generatedId);
const messageId = computed(() => `${fieldId.value}-message`);

function onInput(event) {
    const value = event.target.value;

    if (props.modelModifiers?.number && value !== '') {
        emit('update:modelValue', Number(value));

        return;
    }

    emit('update:modelValue', value);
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
                :min="min ?? undefined"
                :max="max ?? undefined"
                :step="step ?? undefined"
                :maxlength="maxlength ?? undefined"
                :minlength="minlength ?? undefined"
                :accept="accept ?? undefined"
                :aria-label="ariaLabel ?? undefined"
                :aria-invalid="error ? 'true' : undefined"
                :aria-required="required ? 'true' : undefined"
                :aria-describedby="error || hint ? messageId : undefined"
                class="w-full rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10 disabled:cursor-not-allowed disabled:bg-kc-surface-3 disabled:text-kc-text-subtle"
                :class="$slots.icon ? 'pl-10' : ''"
                @input="onInput"
            />
        </div>
    </KcField>
</template>
