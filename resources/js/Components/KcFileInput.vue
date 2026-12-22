<script setup>
import { computed, useId } from 'vue';
import KcField from './KcField.vue';

/**
 * Champ de selection de fichier.
 *
 * Les champs fichier ne peuvent pas etre pilotes par `v-model` : leur valeur
 * est geree par le navigateur et lue au moment du changement. Ce composant
 * applique le meme habillage que les autres champs (libelle, erreur, aide,
 * accessibilite) et retransmet l'evenement `change` a la page, qui lit
 * `event.target.files`.
 */
const props = defineProps({
    id: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: null,
    },
    label: {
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
    /** Types MIME acceptes. */
    accept: {
        type: String,
        default: null,
    },
    /** Selection de plusieurs fichiers. */
    multiple: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    required: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['change']);

const generatedId = useId();
const fieldId = computed(() => props.id ?? generatedId);
const messageId = computed(() => `${fieldId.value}-message`);

function onChange(event) {
    emit('change', event);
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

        <input
            :id="fieldId"
            :name="name ?? undefined"
            type="file"
            :accept="accept ?? undefined"
            :multiple="multiple"
            :disabled="disabled"
            :required="required"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="error || hint ? messageId : undefined"
            class="block w-full rounded-lg border border-dashed border-kc-field bg-kc-surface px-3 py-2.5 text-sm text-kc-text-muted transition file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-kc-surface-3 file:px-3 file:py-2 file:text-sm file:font-medium file:text-kc-text-body hover:file:bg-kc-surface-4 disabled:opacity-50"
            @change="onChange"
        />
    </KcField>
</template>
