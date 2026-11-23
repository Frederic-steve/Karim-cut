<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LockKeyhole, ShieldCheck } from 'lucide-vue-next';
import { onMounted } from 'vue';
import { t } from '@/utils/i18n';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};

onMounted(() => {
    document.getElementById('password')?.focus();
});
</script>

<template>
    <GuestLayout>
        <Head :title="t('pages.auth.confirm_password.page_title')" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.confirm_password.eyebrow') }}</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">{{ t('pages.auth.confirm_password.title') }}</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.confirm_password.subtitle') }}</p>
        </div>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            :title="t('pages.auth.confirm_password.error_title')"
            class="mt-6"
        >
            <ul class="list-disc space-y-1 pl-4">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </KcAlert>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <KcInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                :label="t('pages.auth.confirm_password.password_label')"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            >
                <template #icon>
                    <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                {{ form.processing ? t('pages.auth.confirm_password.submitting') : t('pages.auth.confirm_password.submit') }}
            </KcButton>
        </form>
    </GuestLayout>
</template>
