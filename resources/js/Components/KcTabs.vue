<script setup>
import { computed } from 'vue';

/**
 * Onglets.
 *
 * Sert a segmenter un contenu long (tableaux, listes) sans empiler
 * plusieurs sections sur la meme page.
 */
const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: null,
    },
    tabs: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['update:modelValue']);

const active = computed(() => props.modelValue ?? props.tabs[0]?.value ?? null);

function select(value) {
    emit('update:modelValue', value);
}
</script>

<template>
    <div>
        <div class="flex gap-1 overflow-x-auto border-b border-stone-200" role="tablist">
            <button
                v-for="tab in tabs"
                :key="tab.value"
                type="button"
                role="tab"
                :aria-selected="active === tab.value"
                class="relative shrink-0 px-4 py-3 text-sm font-bold transition duration-base"
                :class="active === tab.value
                    ? 'text-stone-900 after:absolute after:inset-x-2 after:-bottom-px after:h-0.5 after:rounded-full after:bg-rose-600'
                    : 'text-stone-500 hover:text-stone-800'"
                @click="select(tab.value)"
            >
                {{ tab.label }}

                <span
                    v-if="tab.count !== undefined && tab.count !== null"
                    class="ml-2 rounded-full bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-stone-600"
                >
                    {{ tab.count }}
                </span>
            </button>
        </div>

        <div class="pt-5">
            <slot :active="active" />
        </div>
    </div>
</template>
