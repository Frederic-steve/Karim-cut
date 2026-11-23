<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcInput from '@/Components/KcInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, LockKeyhole, Mail, ShieldCheck } from 'lucide-vue-next';
import { onMounted } from 'vue';
import { t } from '@/utils/i18n';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

onMounted(() => {
    document.getElementById('email')?.focus();
});
</script>

<template>
    <GuestLayout>
        <Head :title="t('pages.auth.login.page_title')" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.login.eyebrow') }}</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">{{ t('pages.auth.login.title') }}</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.login.subtitle') }}</p>
        </div>

        <KcAlert v-if="status" variant="success" :title="t('pages.auth.login.success_title')" class="mt-6">
            {{ status }}
        </KcAlert>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            :title="t('pages.auth.login.error_title')"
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
                :label="t('pages.auth.login.email_label')"
                :placeholder="t('pages.auth.login.email_placeholder')"
                autocomplete="username"
                required
                :error="form.errors.email"
            >
                <template #icon>
                    <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <div>
                <KcInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    name="password"
                    :label="t('pages.auth.login.password_label')"
                    autocomplete="current-password"
                    required
                    :error="form.errors.password"
                >
                    <template #icon>
                        <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                    </template>
                </KcInput>

                <div v-if="canResetPassword" class="mt-2 flex justify-end">
                    <Link
                        :href="route('password.request')"
                        class="text-xs font-bold uppercase tracking-[0.12em] text-kc-accent underline decoration-kc-accent-border underline-offset-4 transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-kc-focus"
                    >
                        {{ t('pages.auth.login.forgot_password') }}
                    </Link>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <KcCheckbox id="remember" v-model="form.remember" name="remember" :label="t('pages.auth.login.remember')" />

                <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">
                    <ShieldCheck class="h-4 w-4 text-kc-success" aria-hidden="true" />
                    {{ t('pages.auth.login.secure_access') }}
                </span>
            </div>

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                {{ form.processing ? t('pages.auth.login.submitting') : t('pages.auth.login.submit') }}
                <ArrowRight class="h-4 w-4" aria-hidden="true" />
            </KcButton>
        </form>

        <p class="mt-8 text-center text-sm text-kc-text-muted">
            {{ t('pages.auth.login.no_account') }}
            <Link :href="route('register')" class="ml-1 font-bold text-kc-accent underline decoration-kc-accent-border underline-offset-4 transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-kc-focus">
                {{ t('pages.auth.login.create_account') }}
            </Link>
        </p>
    </GuestLayout>
</template>
