<script setup>
import { t } from '@/utils/i18n';

/**
 * Emplacement de chargement.
 *
 * Remplace les zones « chargement » vides par une silhouette discrete,
 * ce qui evite la perception de lenteur sur connexion mobile.
 */
defineProps({
    variant: {
        type: String,
        default: 'text',
        validator: (value) => ['text', 'title', 'circle', 'block', 'card'].includes(value),
    },
    lines: {
        type: Number,
        default: 1,
    },
});

const sizeClasses = {
    text: 'h-3.5 w-full',
    title: 'h-5 w-2/3',
    circle: 'h-10 w-10 rounded-full',
    block: 'h-24 w-full rounded-lg',
    card: 'h-40 w-full rounded-lg',
};
</script>

<template>
    <div v-if="variant === 'lines'" class="space-y-3" aria-hidden="true">
        <div v-for="line in lines" :key="line" class="kc-skeleton h-3.5 w-full" />
    </div>

    <div
        v-else
        class="kc-skeleton"
        :class="sizeClasses[variant] ?? sizeClasses.text"
        role="status"
        :aria-label="t('skeleton.loading')"
    />
</template>
