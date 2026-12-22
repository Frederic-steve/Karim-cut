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
                :title="t('pages.auth.profile.title')"
                :subtitle="t('pages.auth.profile.subtitle')"
            />
        </template>

        <div class="max-w-3xl">
            <div class="space-y-6">
                <div class="rounded-xl border border-kc-border bg-kc-surface p-5 sm:p-6">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                                            />
                </div>

                <div class="rounded-xl border border-kc-border bg-kc-surface p-5 sm:p-6">
                    <UpdatePasswordForm />
                </div>

                <div class="rounded-xl border border-kc-danger-border bg-kc-surface p-5 sm:p-6">
                    <DeleteUserForm />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
