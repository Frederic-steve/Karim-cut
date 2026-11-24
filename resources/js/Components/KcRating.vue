<script setup>
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';
import { noteAffichee, noteNumerique } from '@/utils/note';
import { t, tc } from '@/utils/i18n';

/**
 * Note sur 5.
 *
 * En lecture seule, elle affiche la moyenne et le nombre d'avis.
 * En saisie (readonly=false), les etoiles sont cliquables au clavier
 * comme a la souris.
 */
const props = defineProps({
    modelValue: {
        type: Number,
        default: 0,
    },
    note: {
        type: [Number, String],
        default: null,
    },
    count: {
        type: Number,
        default: null,
    },
    readonly: {
        type: Boolean,
        default: true,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md', 'lg'].includes(value),
    },
    label: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['update:modelValue']);

const starClasses = {
    sm: 'h-3.5 w-3.5',
    md: 'h-4 w-4',
    lg: 'h-5 w-5',
};

const value = computed(() => props.readonly
    ? (noteNumerique(props.note) ?? 0)
    : (Number(props.modelValue) || 0));

const stars = computed(() => [1, 2, 3, 4, 5]);

const ratingLabel = computed(() => props.label ?? t('rating.label'));

/**
 * Note affichée selon la langue active (« 4,9 » en fr, « 4.9 » en en).
 */
const noteAffichée = computed(() => noteAffichee(value.value) ?? noteAffichee(0));

const ariaNote = computed(() => t('rating.out_of_five', { note: noteAffichée.value }));

function filled(star) {
    return star <= Math.round(value.value);
}
</script>

<template>
    <div class="flex items-center gap-2">
        <div
            class="flex items-center gap-0.5"
            :role="readonly ? 'img' : 'radiogroup'"
            :aria-label="readonly ? `${ratingLabel} : ${ariaNote}` : ratingLabel"
        >
            <template v-for="star in stars" :key="star">
                <button
                    v-if="!readonly"
                    type="button"
                    role="radio"
                    :aria-checked="modelValue === star ? 'true' : 'false'"
                    :aria-label="tc('rating.stars_one', star)"
                    class="rounded p-0.5 transition duration-fast hover:scale-110 focus-visible:outline-none"
                    @click="emit('update:modelValue', star)"
                >
                    <Star
                        class="transition-colors"
                        :class="[starClasses[size], filled(star) ? 'fill-kc-warning text-kc-warning' : 'fill-kc-surface-4 text-kc-text-faint']"
                        aria-hidden="true"
                    />
                </button>

                <Star
                    v-else
                    class="shrink-0"
                    :class="[starClasses[size], filled(star) ? 'fill-kc-warning text-kc-warning' : 'fill-kc-surface-4 text-kc-text-faint']"
                    aria-hidden="true"
                />
            </template>
        </div>

        <span v-if="readonly && note" class="text-sm font-bold text-kc-text">{{ noteAffichée }}</span>

        <span v-if="readonly && count !== null" class="text-xs text-kc-text-subtle">
            {{ tc('rating.reviews_one', count) }}
        </span>
    </div>
</template>
