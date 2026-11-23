<script setup>
import KcAlert from '@/Components/KcAlert.vue';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { t } from '@/utils/i18n';

const props = defineProps({
    title: {
        type: String,
        default: null,
    },
});

/**
 * Bandeau global d'erreurs de validation (réponses 422).
 *
 * Inertia expose les erreurs de validation du dernier envoi dans `props.errors`.
 * Ce composant les affiche une seule fois, au niveau de la mise en page, afin
 * qu'aucune page ne puisse les laisser invisibles.
 */
const page = usePage();

const messages = computed(() => {
    const errors = page.props.errors ?? {};

    return Object.values(errors)
        .flat()
        .filter((message) => typeof message === 'string' && message.length > 0);
});
</script>

<template>
    <KcAlert
        v-if="messages.length"
        variant="error"
        :title="props.title ?? t('validation.title')"
        class="mb-6"
    >
        <ul class="list-disc space-y-1 pl-4">
            <li v-for="(message, index) in messages" :key="index">
                {{ message }}
            </li>
        </ul>
    </KcAlert>
</template>
