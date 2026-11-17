<script setup>
import { Check } from 'lucide-vue-next';
import { computed } from 'vue';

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
    <ol class="flex items-center gap-2 sm:gap-3" aria-label="Étapes de la réservation">
        <li
            v-for="(step, index) in steps"
            :key="step.label"
            class="flex min-w-0 flex-1 items-center gap-2"
            :aria-current="state(index) === 'current' ? 'step' : undefined"
        >
            <span
                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border text-xs font-bold transition duration-base"
                :class="{
                    'border-rose-600 bg-rose-600 text-white': state(index) === 'current',
                    'border-emerald-500 bg-emerald-500 text-white': state(index) === 'done',
                    'border-stone-300 bg-white text-stone-400': state(index) === 'todo',
                }"
            >
                <Check v-if="state(index) === 'done'" class="h-4 w-4" aria-hidden="true" />
                <span v-else>{{ index + 1 }}</span>
            </span>

            <span
                class="hidden min-w-0 truncate text-xs font-bold sm:block"
                :class="state(index) === 'todo' ? 'text-stone-400' : 'text-stone-900'"
            >
                {{ step.label }}
            </span>

            <span
                v-if="index < total - 1"
                class="hidden h-px flex-1 bg-stone-200 sm:block"
                aria-hidden="true"
            />
        </li>
    </ol>
</template>
