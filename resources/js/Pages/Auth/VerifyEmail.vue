<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MailCheck, Send } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head :title="t('pages.auth.verify_email.page_title')" />

        <div>
            <h1 class="font-display text-[2rem] font-medium leading-tight text-kc-text sm:text-4xl">{{ t('pages.auth.verify_email.title') }}</h1>
            <p class="mt-2 text-base leading-7 text-kc-text-muted">{{ t('pages.auth.verify_email.subtitle') }}</p>
        </div>

        <KcAlert v-if="verificationLinkSent" variant="success" :title="t('pages.auth.verify_email.success_title')" class="mt-6">
            {{ t('pages.auth.verify_email.success_message') }}
        </KcAlert>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            :title="t('pages.auth.verify_email.error_title')"
            class="mt-6"
        >
            <ul class="list-disc space-y-1 pl-4">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </KcAlert>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                <Send class="h-4 w-4" aria-hidden="true" />
                {{ form.processing ? t('pages.auth.verify_email.submitting') : t('pages.auth.verify_email.submit') }}
            </KcButton>

            <p class="flex items-center gap-2 text-sm text-kc-text-subtle">
                <MailCheck class="h-4 w-4" aria-hidden="true" />
                {{ t('pages.auth.verify_email.hint') }}
            </p>

            <div class="border-t border-kc-border pt-5 text-center">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-sm font-semibold text-kc-text-muted underline decoration-kc-border-strong underline-offset-4 transition hover:text-kc-text"
                >
                    {{ t('pages.auth.verify_email.logout') }}
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
