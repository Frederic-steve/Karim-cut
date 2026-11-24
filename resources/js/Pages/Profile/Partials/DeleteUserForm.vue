<script setup>
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import KcModal from '@/Components/KcModal.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { LockKeyhole, TriangleAlert } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

const confirmingUserDeletion = ref(false);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => document.getElementById('delete_password')?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.profile.danger_eyebrow') }}</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">{{ t('pages.auth.profile.danger_title') }}</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.profile.danger_subtitle') }}</p>
        </header>

        <KcAlert variant="error" :title="t('pages.auth.profile.irreversible_title')">
            {{ t('pages.auth.profile.irreversible_message') }}
        </KcAlert>

        <KcButton variant="danger" @click="confirmUserDeletion">
            <TriangleAlert class="h-4 w-4" aria-hidden="true" />
            {{ t('pages.auth.profile.delete_account') }}
        </KcButton>

        <!--
            La suppression du compte est irreversible : la confirmation passe
            par une modale, le focus revient au champ de mot de passe.
        -->
        <KcModal
            :open="confirmingUserDeletion"
            :description="t('pages.auth.profile.delete_modal_message')"
            size="md"
            initial-focus="delete_password"
            @close="closeModal"
        >
            <template #title>
                <span class="flex items-start gap-3">
                    <TriangleAlert class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                    {{ t('pages.auth.profile.delete_modal_title') }}
                </span>
            </template>

            <form id="delete-account-form" @submit.prevent="deleteUser">
                <KcInput
                    id="delete_password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    :label="t('pages.auth.profile.delete_password_label')"
                    :placeholder="t('pages.auth.profile.delete_password_placeholder')"
                    autocomplete="current-password"
                    :error="form.errors.password"
                >
                    <template #icon>
                        <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                    </template>
                </KcInput>
            </form>

            <template #footer>
                <KcButton variant="outline" @click="closeModal">
                    {{ t('pages.auth.profile.cancel') }}
                </KcButton>

                <KcButton type="submit" form="delete-account-form" variant="danger" :loading="form.processing">
                    {{ form.processing ? t('pages.auth.profile.deleting') : t('pages.auth.profile.delete_confirm') }}
                </KcButton>
            </template>
        </KcModal>
    </section>
</template>
