<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, inject, onBeforeUnmount, onMounted, ref } from 'vue';
import { Bell, BellOff, Check } from 'lucide-vue-next';
import { pushToast } from '@/utils/toaster';
import { t, tc } from '@/utils/i18n';

/**
 * Cloche de notifications (barre supérieure).
 *
 * Les données proviennent de la prop partagée `notificationsSummary`
 * (`HandleInertiaRequests`) : compteur de non-lus et dernières notifications
 * réelles. Le marquage « lu » passe par la route `notifications.read`.
 */
const page = usePage();

// ZiggyVue fournit la fonction `route` via provide/inject.
const ziggyRoute = inject('route', null);

const open = ref(false);
const root = ref(null);
const trigger = ref(null);
const marking = ref(null);

const summary = computed(() => page.props.notificationsSummary ?? { unread: 0, recent: [] });
const unread = computed(() => Number(summary.value.unread ?? 0));
const recent = computed(() => summary.value.recent ?? []);

const label = computed(() => {
    if (unread.value > 0) {
        return `${t('notifications.label')} (${tc('notifications.unread', unread.value)})`;
    }

    return t('notifications.label');
});

function path(name, params) {
    if (typeof ziggyRoute === 'function') {
        return ziggyRoute(name, params);
    }

    return '';
}

function toggle() {
    open.value = !open.value;
}

function close() {
    open.value = false;
}

function onDocumentClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        close();
    }
}

function onKeydown(event) {
    if (event.key === 'Escape' && open.value) {
        close();
        trigger.value?.focus();
    }
}

function markAsRead(notification) {
    marking.value = notification.id;

    router.post(
        path('notifications.read', notification.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                marking.value = null;
            },
            onError: () => {
                marking.value = null;
                pushToast('error', t('notifications.error'));
            },
        },
    );
}

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <button
            ref="trigger"
            type="button"
            class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-kc-border bg-kc-surface text-kc-text-muted transition hover:border-kc-border-strong hover:bg-kc-surface-2 hover:text-kc-text focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
            :aria-expanded="open"
            aria-haspopup="true"
            :aria-label="label"
            @click="toggle"
        >
            <Bell class="h-5 w-5" aria-hidden="true" />

            <span
                v-if="unread > 0"
                class="absolute -right-0.5 -top-0.5 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-kc-accent px-1 text-[10px] text-kc-accent-contrast font-black leading-5 text-white shadow-sm"
                aria-hidden="true"
            >
                {{ unread > 9 ? '9+' : unread }}
            </span>
        </button>

        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="translate-y-1 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-100 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-1 opacity-0"
        >
            <div
                v-if="open"
                class="absolute right-0 z-dropdown mt-2 w-[22rem] max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-kc-border bg-kc-surface shadow-floating"
            >
                <div class="flex items-center justify-between gap-3 border-b border-kc-border px-4 py-3">
                    <p class="text-sm font-black text-kc-text">{{ t('notifications.label') }}</p>

                    <Link
                        :href="path('notifications.index')"
                        class="text-xs font-bold text-kc-accent transition hover:text-kc-accent-strong focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                        @click="close"
                    >
                        {{ t('notifications.see_all') }}
                    </Link>
                </div>

                <div v-if="recent.length" class="max-h-96 overflow-y-auto">
                    <article
                        v-for="notification in recent"
                        :key="notification.id"
                        class="border-b border-kc-border-soft px-4 py-3 last:border-b-0"
                        :class="notification.read ? 'bg-kc-surface' : 'bg-kc-accent-soft/60'"
                    >
                        <div class="flex items-start gap-3">
                            <span
                                class="mt-1.5 h-2 w-2 shrink-0 rounded-full"
                                :class="notification.read ? 'bg-kc-border-strong' : 'bg-kc-accent'"
                                aria-hidden="true"
                            ></span>

                            <div class="min-w-0 flex-1">
                                <Link
                                    v-if="notification.url"
                                    :href="notification.url"
                                    class="block text-sm font-bold text-kc-text transition hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                                    @click="close"
                                >
                                    {{ notification.title }}
                                </Link>
                                <p v-else class="text-sm font-bold text-kc-text">{{ notification.title }}</p>
                                <p class="mt-0.5 text-xs leading-5 text-kc-text-muted">{{ notification.message }}</p>
                                <p class="mt-1 text-[11px] text-kc-text-faint">{{ notification.created_at }}</p>
                            </div>

                            <button
                                v-if="!notification.read"
                                type="button"
                                class="shrink-0 rounded-lg p-1.5 text-kc-text-faint transition hover:bg-kc-surface hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30 disabled:opacity-60"
                                :disabled="marking === notification.id"
                                :aria-label="t('notifications.mark_read', { title: notification.title })"
                                @click="markAsRead(notification)"
                            >
                                <Check class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </article>
                </div>

                <div v-else class="flex flex-col items-center gap-2 px-6 py-10 text-center">
                    <BellOff class="h-6 w-6 text-kc-text-faint" aria-hidden="true" />
                    <p class="text-sm font-bold text-kc-text-body">{{ t('notifications.empty') }}</p>
                    <p class="text-xs text-kc-text-subtle">{{ t('notifications.empty_hint') }}</p>
                </div>
            </div>
        </Transition>
    </div>
</template>
