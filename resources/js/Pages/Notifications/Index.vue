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
import { roleHomeRoute, roleLabel } from '@/utils/role';

const props = defineProps({
    notifications: Array,
});

const page = usePage();

const role = computed(() => page.props.auth?.user?.role ?? 'client');
const eyebrow = computed(() => roleLabel(role.value));
const homeRoute = computed(() => roleHomeRoute(role.value));

const errorMessage = ref(null);
const confirmingRead = ref(null);
const readForms = reactive({});

(props.notifications ?? []).forEach((notification) => {
    readForms[notification.id] = useForm({});
});

function formFor(notification) {
    if (!readForms[notification.id]) {
        readForms[notification.id] = useForm({});
    }

    return readForms[notification.id];
}

function markAsRead(notification) {
    errorMessage.value = null;

    formFor(notification).post(route('notifications.read', notification.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            errorMessage.value = null;
            confirmingRead.value = null;
        },
        onError: () => {
            errorMessage.value = "La notification n'a pas pu être marquée comme lue. Réessayez dans un instant.";
        },
    });
}
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="eyebrow"
                title="Centre de notifications"
                subtitle="Vos alertes et l'état de vos demandes, au même endroit."
            >
                <template #actions>
                    <KcButton :href="route(homeRoute)" variant="outline">
                        Retour
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="errorMessage"
                    variant="error"
                    title="Action impossible"
                    class="mb-6"
                >
                    {{ errorMessage }}
                </KcAlert>

                <div v-if="props.notifications && props.notifications.length" class="space-y-4">
                    <article
                        v-for="notification in props.notifications"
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
                                Nouveau
                            </KcBadge>
                            <KcBadge v-else variant="stone" dot>
                                Lu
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
                                    Voir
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
                                    Marquer comme lu
                                </KcButton>
                            </div>
                        </div>

                        <KcAlert
                            v-if="!notification.read && confirmingRead === notification.id"
                            variant="warning"
                            title="Confirmer l'action ?"
                            class="mt-4"
                        >
                            <p>
                                Une notification marquée comme lue ne peut plus être signalée comme nouvelle.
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
                                    Confirmer
                                </KcButton>
                                <KcButton
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    :disabled="formFor(notification).processing"
                                    @click="confirmingRead = null"
                                >
                                    Annuler
                                </KcButton>
                            </div>
                        </KcAlert>
                    </article>
                </div>

                <KcEmptyState
                    v-else
                    title="Aucune notification"
                    description="Vous n'avez aucune notification à afficher pour le moment."
                >
                    <template #icon>
                        <BellOff class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route(homeRoute)" variant="primary" size="lg">
                            <Bell class="h-4 w-4" aria-hidden="true" />
                            Retour à mon espace
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
