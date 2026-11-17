<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

/**
 * Fil d'Ariane.
 *
 * Chaque element est { label, href? }. Le dernier est la page courante :
 * il est rendu en texte, sans lien.
 */
defineProps({
    items: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <nav aria-label="Fil d'Ariane" class="min-w-0">
        <ol class="flex flex-wrap items-center gap-1.5 text-xs text-stone-500">
            <li v-for="(item, index) in items" :key="item.label" class="flex items-center gap-1.5">
                <ChevronRight v-if="index > 0" class="h-3.5 w-3.5 text-stone-300" aria-hidden="true" />

                <Link
                    v-if="item.href && index < items.length - 1"
                    :href="item.href"
                    class="kc-link font-medium text-stone-500 hover:text-stone-900"
                >
                    {{ item.label }}
                </Link>

                <span v-else class="font-bold text-stone-900" :aria-current="index === items.length - 1 ? 'page' : undefined">
                    {{ item.label }}
                </span>
            </li>
        </ol>
    </nav>
</template>
