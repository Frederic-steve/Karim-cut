<script setup>
import { useId } from 'vue';

const props = defineProps({
    label: {
        type: String,
        default: null,
    },
    for: {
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
    messageId: {
        type: String,
        default: null,
    },
});

// Identifiant stable : relie systematiquement le message d'erreur ou l'aide
// au champ, afin que les lecteurs d'ecran les annoncent.
const generatedId = useId();

const messageIdentifier = props.messageId ?? `kc-message-${generatedId}`;
</script>

<template>
    <div class="w-full">
        <label
            v-if="label || $slots.label"
            :for="$props.for ?? undefined"
            class="mb-1.5 block text-sm font-medium text-kc-text"
        >
            <slot name="label">{{ label }}</slot>
            <span v-if="required" class="ml-0.5 text-kc-danger" aria-hidden="true">*</span>
        </label>

        <slot :message-id="messageIdentifier" :invalid="Boolean(error)" />

        <p
            v-if="error"
            :id="messageIdentifier"
            class="mt-1.5 text-sm font-medium text-kc-danger"
        >
            {{ error }}
        </p>
        <p
            v-else-if="hint"
            :id="messageIdentifier"
            class="mt-1.5 text-sm text-kc-text-subtle"
        >
            {{ hint }}
        </p>
    </div>
</template>
