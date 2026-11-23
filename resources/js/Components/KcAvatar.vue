<script setup>
import { computed } from 'vue';

/**
 * Avatar.
 *
 * Affiche la photo du professionnel ou, a defaut, ses initiales sur un
 * degrade de marque. Garantit une image de repli coherente partout.
 */
const props = defineProps({
    name: {
        type: String,
        default: '',
    },
    src: {
        type: String,
        default: null,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['xs', 'sm', 'md', 'lg', 'xl'].includes(value),
    },
});

const sizeClasses = {
    xs: 'h-7 w-7 text-[10px]',
    sm: 'h-9 w-9 text-xs',
    md: 'h-11 w-11 text-sm',
    lg: 'h-14 w-14 text-base',
    xl: 'h-20 w-20 text-xl',
};

const initials = computed(() => {
    const parts = props.name.trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return 'K';
    }

    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    return (parts[0][0] + parts[1][0]).toUpperCase();
});
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-gradient-to-br from-amber-300 to-kc-accent font-black text-kc-accent-contrast shadow-sm"
        :class="sizeClasses[size] ?? sizeClasses.md"
    >
        <img
            v-if="src"
            :src="src"
            :alt="name"
            class="h-full w-full object-cover"
            loading="lazy"
        />
        <span v-else aria-hidden="true">{{ initials }}</span>
    </span>
</template>
