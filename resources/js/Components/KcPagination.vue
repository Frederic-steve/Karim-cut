<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';
import { t } from '@/utils/i18n';

/**
 * Pagination.
 *
 * Consomme le paginateur Laravel serialise par Inertia (page courante,
 * derniere page, elements) et reconstruit des liens propres, traduits dans
 * la langue active, en conservant les filtres actifs dans la chaine de
 * requete.
 */
const props = defineProps({
    paginator: {
        type: Object,
        required: true,
    },
    params: {
        type: Object,
        default: () => ({}),
    },
    pageName: {
        type: String,
        default: 'page',
    },
});

const currentPage = computed(() => Number(props.paginator.current_page ?? 1));
const lastPage = computed(() => Number(props.paginator.last_page ?? 1));
const total = computed(() => Number(props.paginator.total ?? 0));
const from = computed(() => Number(props.paginator.from ?? 0));
const to = computed(() => Number(props.paginator.to ?? 0));

const visiblePages = computed(() => {
    const last = lastPage.value;
    const current = currentPage.value;

    if (last <= 7) {
        return Array.from({ length: last }, (_, index) => index + 1);
    }

    if (current <= 3) {
        return [1, 2, 3, 4, null, last];
    }

    if (current >= last - 2) {
        return [1, null, last - 3, last - 2, last - 1, last];
    }

    return [1, null, current - 1, current, current + 1, null, last];
});

function hrefFor(page) {
    const query = new URLSearchParams();

    Object.entries(props.params ?? {}).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            query.set(key, value);
        }
    });

    if (page > 1) {
        query.set(props.pageName, String(page));
    }

    const path = props.paginator.path ?? window.location.pathname;
    const search = query.toString();

    return search ? `${path}?${search}` : path;
}
</script>

<template>
    <nav v-if="lastPage > 1" class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between" :aria-label="t('pagination.label')">
        <p class="text-xs text-kc-text-subtle">
            <span v-if="total > 0" class="font-medium text-kc-text">{{ from }}–{{ to }}</span>
            <span v-if="total > 0">&nbsp;</span>
            {{ t('pagination.summary', { total }) }}
        </p>

        <div class="flex flex-wrap items-center gap-1.5">
            <Link
                v-if="currentPage > 1"
                :href="hrefFor(currentPage - 1)"
                class="inline-flex h-10 items-center gap-1 rounded-lg border border-kc-border-strong bg-kc-surface px-3 text-xs font-medium text-kc-text-body transition hover:bg-kc-surface-2"
                rel="prev"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                {{ t('pagination.previous') }}
            </Link>

            <span
                v-else
                class="inline-flex h-10 cursor-not-allowed items-center gap-1 rounded-lg border border-kc-border bg-kc-surface-2 px-3 text-xs font-medium text-kc-text-faint"
                aria-disabled="true"
            >
                <ChevronLeft class="h-4 w-4" aria-hidden="true" />
                {{ t('pagination.previous') }}
            </span>

            <template v-for="(page, index) in visiblePages" :key="`${page}-${index}`">
                <span v-if="page === null" class="px-1.5 text-xs text-kc-text-faint" aria-hidden="true">…</span>

                <Link
                    v-else
                    :href="hrefFor(page)"
                    class="inline-flex h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-xs font-medium transition"
                    :class="page === currentPage
                        ? 'border-kc-inverse bg-kc-inverse text-kc-inverse-text'
                        : 'border-kc-border-strong bg-kc-surface text-kc-text-body hover:bg-kc-surface-2'"
                    :aria-current="page === currentPage ? 'page' : undefined"
                    :aria-label="t('pagination.page', { page })"
                >
                    {{ page }}
                </Link>
            </template>

            <Link
                v-if="currentPage < lastPage"
                :href="hrefFor(currentPage + 1)"
                class="inline-flex h-10 items-center gap-1 rounded-lg border border-kc-border-strong bg-kc-surface px-3 text-xs font-medium text-kc-text-body transition hover:bg-kc-surface-2"
                rel="next"
            >
                {{ t('pagination.next') }}
                <ChevronRight class="h-4 w-4" aria-hidden="true" />
            </Link>

            <span
                v-else
                class="inline-flex h-10 cursor-not-allowed items-center gap-1 rounded-lg border border-kc-border bg-kc-surface-2 px-3 text-xs font-medium text-kc-text-faint"
                aria-disabled="true"
            >
                {{ t('pagination.next') }}
                <ChevronRight class="h-4 w-4" aria-hidden="true" />
            </span>
        </div>
    </nav>
</template>
