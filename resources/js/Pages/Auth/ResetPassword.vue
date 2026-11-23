<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, LockKeyhole, Mail } from 'lucide-vue-next';
import { onMounted } from 'vue';
import { t } from '@/utils/i18n';

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

onMounted(() => {
    document.getElementById('email')?.focus();
});
</script>

<template>
    <GuestLayout>
        <Head :title="t('pages.auth.reset_password.page_title')" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.reset_password.eyebrow') }}</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">{{ t('pages.auth.reset_password.title') }}</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.reset_password.subtitle') }}</p>
        </div>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            :title="t('pages.auth.reset_password.error_title')"
            class="mt-6"
        >
            <ul class="list-disc space-y-1 pl-4">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </KcAlert>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <KcInput
                id="email"
                v-model="form.email"
                type="email"
                name="email"
                :label="t('pages.auth.reset_password.email_label')"
                autocomplete="username"
                required
                :error="form.errors.email"
            >
                <template #icon>
                    <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                :label="t('pages.auth.reset_password.password_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            >
                <template #icon>
                    <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                :label="t('pages.auth.reset_password.password_confirmation_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            >
                <template #icon>
                    <KeyRound class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                {{ form.processing ? t('pages.auth.reset_password.submitting') : t('pages.auth.reset_password.submit') }}
            </KcButton>
        </form>
    </GuestLayout>
</template>
