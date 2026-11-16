<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    notifications: Array,
});
</script>

<template>
    <Head title="Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Centre de notifications</h2>
                <Link :href="route('client.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div v-if="props.notifications && props.notifications.length" class="space-y-4">
                    <div v-for="notification in props.notifications" :key="notification.id" class="rounded-2xl border border-stone-200 p-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-stone-900">{{ notification.title }}</p>
                                <p class="mt-1 text-sm text-stone-600">{{ notification.message }}</p>
                            </div>
                            <span v-if="!notification.read" class="rounded-full bg-rose-100 px-2 py-1 text-[10px] font-semibold uppercase tracking-[0.2em] text-rose-700">Nouveau</span>
                        </div>
                        <p class="mt-2 text-xs text-stone-500">{{ notification.created_at }}</p>
                        <form v-if="!notification.read" :action="route('client.notifications.read', notification.id)" method="post" class="mt-3">
                            <input type="hidden" name="_token" :value="$page.props.csrf ?? ''" />
                            <button type="submit" class="text-sm font-medium text-stone-700">Marquer comme lu</button>
                        </form>
                    </div>
                </div>
                <p v-else class="text-sm text-stone-500">Aucune notification à afficher.</p>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
