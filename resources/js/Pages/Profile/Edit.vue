<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import { Head } from '@inertiajs/vue3';
import { t } from '@/utils/i18n';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head :title="t('pages.auth.profile.page_title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.auth.profile.eyebrow')"
                :title="t('pages.auth.profile.title')"
                :subtitle="t('pages.auth.profile.subtitle')"
            />
        </template>

        <div class="bg-kc-cream">
            <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="rounded-lg border border-kc-border bg-kc-surface p-4 shadow-sm sm:p-8">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div class="rounded-lg border border-kc-border bg-kc-surface p-4 shadow-sm sm:p-8">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div class="rounded-lg border border-kc-accent-border bg-kc-surface p-4 shadow-sm sm:p-8">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
