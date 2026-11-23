<script setup>
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Fil d'etapes.
 *
 * Rend le parcours de reservation lisible sur mobile : l'utilisateur
 * sait ou il se trouve et ce qu'il lui reste a faire.
 */
const props = defineProps({
    steps: {
        type: Array,
        default: () => [],
    },
    current: {
        type: Number,
        default: 0,
    },
});

const total = computed(() => props.steps.length);

function state(index) {
    if (index < props.current) {
        return 'done';
    }

    if (index === props.current) {
        return 'current';
    }

    return 'todo';
}
</script>

<template>
    <ol class="flex items-center gap-2 sm:gap-3" :aria-label="t('stepper.label')">
        <li
            v-for="(step, index) in steps"
            :key="step.label"
            class="flex min-w-0 flex-1 items-center gap-2"
            :aria-current="state(index) === 'current' ? 'step' : undefined"
        >
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-xs font-bold transition duration-base"
                :class="{
                    'border-kc-accent bg-kc-accent text-kc-accent-contrast': state(index) === 'current',
                    'border-kc-success bg-kc-success text-white': state(index) === 'done',
                    'border-kc-border-strong bg-kc-surface text-kc-text-faint': state(index) === 'todo',
                }"
            >
                <Check v-if="state(index) === 'done'" class="h-4 w-4" aria-hidden="true" />
                <span v-else>{{ index + 1 }}</span>
            </span>

            <span
                class="hidden min-w-0 truncate text-xs font-bold sm:block"
                :class="state(index) === 'todo' ? 'text-kc-text-faint' : 'text-kc-text'"
            >
                {{ step.label }}
            </span>

            <span
                v-if="index < total - 1"
                class="hidden h-px flex-1 bg-kc-surface-4 sm:block"
                aria-hidden="true"
            />
        </li>
    </ol>
</template>
