<script setup>
import { computed } from 'vue';

/**
 * Indicateur chiffre.
 *
 * La valeur reste en encre : seules l'alerte et l'erreur la colorent, car
 * elles appellent une action. L'indicateur n'est pas cliquable, il ne reagit donc
 * pas au survol. Aucune tendance n'est calculee ici : `trend` et `hint`
 * viennent du serveur.
 */
const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        required: true,
    },
    hint: {
        type: String,
        default: null,
    },
    trend: {
        type: String,
        default: null,
    },
    tone: {
        type: String,
        default: 'neutral',
        validator: (value) => ['neutral', 'brand', 'success', 'warning', 'danger'].includes(value),
    },
});

const valueClasses = {
    neutral: 'text-kc-text',
    brand: 'text-kc-text',
    success: 'text-kc-text',
    warning: 'text-kc-warning',
    danger: 'text-kc-danger',
};

/** Un compteur a zero ne demande aucune action : il reste en encre. */
const estNul = computed(() => /^0(\D|$)/.test(String(props.value).trim()));
</script>

<template>
    <div class="flex min-w-0 flex-col rounded-xl border border-kc-border bg-kc-surface p-4 sm:p-5">
        <div class="flex items-start justify-between gap-2">
            <p class="kc-label">{{ label }}</p>

            <span v-if="$slots.icon" class="mt-0.5 hidden shrink-0 text-kc-text-faint sm:block">
                <slot name="icon" />
            </span>
        </div>

        <p class="tabular break-words pt-3 text-xl font-semibold leading-tight tracking-tight sm:text-[1.75rem]" :class="estNul ? valueClasses.neutral : valueClasses[tone]">
            {{ value }}
        </p>

        <p v-if="hint || trend" class="mt-1 flex flex-wrap gap-x-2 text-sm text-kc-text-subtle">
            <span v-if="trend">{{ trend }}</span>
            <span v-if="hint">{{ hint }}</span>
        </p>
    </div>
</template>
