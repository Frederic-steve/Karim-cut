<script setup>
import { computed, useId } from 'vue';

/**
 * Carte de selection radio.
 *
 * Remplace le motif « label + input radio » repetitif des pages ou
 * l'utilisateur choisit un profil parmi deux ou trois propositions
 * (inscription, type de compte, mode de prestation).
 *
 * L'etat selectionne est porte par `modelValue` : la carte compare la
 * valeur du modele a celle de l'option.
 */
const props = defineProps({
    /** Valeur actuellement selectionnee dans le groupe. */
    modelValue: {
        type: [String, Number, Boolean],
        default: null,
    },
    /** Valeur proposee par cette carte. */
    value: {
        type: [String, Number, Boolean],
        required: true,
    },
    /** Nom du groupe de boutons radio. */
    name: {
        type: String,
        required: true,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const generatedId = useId();
const fieldId = computed(() => `kc-radio-${generatedId}`);
const checked = computed(() => props.modelValue === props.value);

function select() {
    emit('update:modelValue', props.value);
}
</script>

<template>
    <label
        class="flex cursor-pointer items-start gap-3 rounded-lg border bg-kc-surface p-4 transition"
        :class="checked
            ? 'border-kc-accent bg-kc-accent-soft ring-1 ring-kc-accent'
            : 'border-kc-border-strong hover:border-kc-field'"
    >
        <input
            :id="fieldId"
            type="radio"
            :name="name"
            :value="value"
            :checked="checked"
            :disabled="disabled"
            class="mt-0.5 h-4 w-4 shrink-0 border-kc-field text-kc-accent-strong focus:ring-kc-focus"
            @change="select"
        />

        <span>
            <span class="flex items-center gap-2 text-sm font-medium text-kc-text">
                <slot name="icon" />
                <slot name="title" />
            </span>
            <span v-if="$slots.description" class="mt-1 block text-xs leading-5 text-kc-text-muted">
                <slot name="description" />
            </span>
        </span>
    </label>
</template>
