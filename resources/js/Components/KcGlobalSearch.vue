<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Search } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

/**
 * Recherche globale (barre superieure).
 *
 * Redirige vers l'annuaire des professionnels avec le terme saisi. Le
 * controle est un vrai champ de formulaire : la touche Entree soumet, ce
 * qui reste utilisable au clavier et sans souris.
 */
const props = defineProps({
    /** Route cible de la recherche. */
    action: {
        type: String,
        default: 'client.recherche',
    },
});

const query = ref('');
const input = ref(null);

const placeholder = computed(() => t('search.placeholder'));

function submit() {
    const term = query.value.trim();

    router.get(
        route(props.action),
        term === '' ? {} : { q: term },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function clear() {
    query.value = '';

    input.value?.focus();
}
</script>

<template>
    <form
        role="search"
        class="relative hidden w-full max-w-xs items-center md:flex"
        :aria-label="t('search.label')"
        @submit.prevent="submit"
    >
        <Search
            class="pointer-events-none absolute left-3 h-4 w-4 text-kc-text-faint"
            aria-hidden="true"
        />

        <input
            ref="input"
            v-model="query"
            type="search"
            name="q"
            class="w-full rounded-lg border border-kc-border-strong bg-kc-surface-2 py-2 pl-9 pr-3 text-sm text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:bg-kc-surface focus:ring-4 focus:ring-kc-focus/10"
            :placeholder="placeholder"
            :aria-label="t('search.label')"
        />

        <button
            v-if="query"
            type="button"
            class="absolute right-2 rounded px-2 py-1 text-xs font-bold text-kc-text-subtle transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-kc-focus/40"
            @click="clear"
        >
            {{ t('common.reset') }}
        </button>
    </form>
</template>
