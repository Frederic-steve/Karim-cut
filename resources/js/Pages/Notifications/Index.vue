<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, Bell, BellOff, Check } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import { roleHomeRoute, roleLabel } from '@/utils/role';
import { t } from '@/utils/i18n';

const props = defineProps({
    notifications: Object,
});

const page = usePage();

const role = computed(() => page.props.auth?.user?.role ?? 'client');
const eyebrow = computed(() => roleLabel(role.value));
const homeRoute = computed(() => roleHomeRoute(role.value));

const hasError = ref(false);
const confirmingRead = ref(null);
const readForms = reactive({});
const errorMessage = computed(() => (hasError.value
    ? t('pages.notifications.index.error_message')
    : null));

(props.notifications?.data ?? []).forEach((notification) => {
    readForms[notification.id] = useForm({});
});

function formFor(notification) {
    if (!readForms[notification.id]) {
        readForms[notification.id] = useForm({});
    }

    return readForms[notification.id];
}

function markAsRead(notification) {
    hasError.value = false;

    formFor(notification).post(route('notifications.read', notification.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            hasError.value = false;
            confirmingRead.value = null;
        },
        onError: () => {
            hasError.value = true;
        },
    });
}
</script>

<template>
    <Head :title="t('notifications.label')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="eyebrow"
                :title="t('pages.notifications.index.title')"
                :subtitle="t('pages.notifications.index.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route(homeRoute)" variant="outline">
                        {{ t('common.back') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="errorMessage"
                    variant="error"
                    :title="t('pages.notifications.index.error_title')"
                    class="mb-6"
                >
                    {{ errorMessage }}
                </KcAlert>

                <div v-if="props.notifications?.data?.length" class="space-y-4">
                    <article
                        v-for="notification in props.notifications.data"
                        :key="notification.id"
                        class="rounded-lg border bg-kc-surface p-5 shadow-sm transition sm:p-6"
                        :class="notification.read ? 'border-kc-border' : 'border-kc-accent-border'"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="text-sm font-black text-kc-text">{{ notification.title }}</h2>
                                <p class="mt-1 text-sm leading-6 text-kc-text-muted">{{ notification.message }}</p>
                            </div>
                            <KcBadge v-if="!notification.read" variant="rose" dot>
                                {{ t('pages.notifications.index.badge_new') }}
                            </KcBadge>
                            <KcBadge v-else variant="stone" dot>
                                {{ t('pages.notifications.index.badge_read') }}
                            </KcBadge>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-kc-border pt-4">
                            <p class="text-xs text-kc-text-subtle">{{ notification.created_at }}</p>

                            <div class="flex flex-wrap items-center gap-2">
                                <KcButton
                                    v-if="notification.url"
                                    :href="notification.url"
                                    variant="ghost"
                                    size="sm"
                                >
                                    {{ t('actions.view') }}
                                    <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                                </KcButton>

                                <KcButton
                                    v-if="!notification.read && confirmingRead !== notification.id"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="confirmingRead = notification.id"
                                >
                                    <Check class="h-4 w-4" aria-hidden="true" />
                                    {{ t('pages.notifications.index.mark_read') }}
                                </KcButton>
                            </div>
                        </div>

                        <KcAlert
                            v-if="!notification.read && confirmingRead === notification.id"
                            variant="warning"
                            :title="t('pages.notifications.index.confirm_title')"
                            class="mt-4"
                        >
                            <p>
                                {{ t('pages.notifications.index.confirm_message') }}
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <KcButton
                                    type="button"
                                    variant="danger"
                                    size="sm"
                                    :loading="formFor(notification).processing"
                                    :disabled="formFor(notification).processing"
                                    @click="markAsRead(notification)"
                                >
                                    {{ t('common.confirm') }}
                                </KcButton>
                                <KcButton
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    :disabled="formFor(notification).processing"
                                    @click="confirmingRead = null"
                                >
                                    {{ t('common.cancel') }}
                                </KcButton>
                            </div>
                        </KcAlert>
                    </article>
                </div>

                <KcEmptyState
                    v-else
                    :title="t('notifications.empty')"
                    :description="t('pages.notifications.index.empty_description')"
                >
                    <template #icon>
                        <BellOff class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route(homeRoute)" variant="primary" size="lg">
                            <Bell class="h-4 w-4" aria-hidden="true" />
                            {{ t('pages.notifications.index.back_to_space') }}
                        </KcButton>
                    </template>
                </KcEmptyState>

                <KcPagination
                    v-if="props.notifications?.data?.length"
                    class="mt-8"
                    :paginator="props.notifications"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
