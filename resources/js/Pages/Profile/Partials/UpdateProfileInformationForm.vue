<script setup>
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Mail, UserRound } from 'lucide-vue-next';
import { onMounted } from 'vue';
import { t } from '@/utils/i18n';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});

onMounted(() => {
    document.getElementById('name')?.focus();
});
</script>

<template>
    <section>
        <header>
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.profile.information_eyebrow') }}</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">{{ t('pages.auth.profile.information_title') }}</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.profile.information_subtitle') }}</p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-6 space-y-6"
        >
            <KcInput
                id="name"
                v-model="form.name"
                type="text"
                name="name"
                :label="t('pages.auth.profile.name_label')"
                autocomplete="name"
                required
                :error="form.errors.name"
            >
                <template #icon>
                    <UserRound class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcInput
                id="email"
                v-model="form.email"
                type="email"
                name="email"
                :label="t('pages.auth.profile.email_label')"
                autocomplete="username"
                required
                :error="form.errors.email"
            >
                <template #icon>
                    <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcAlert
                v-if="mustVerifyEmail && user.email_verified_at === null"
                variant="warning"
                :title="t('pages.auth.profile.unverified_title')"
            >
                {{ t('pages.auth.profile.unverified_message') }}
                <Link
                    :href="route('verification.send')"
                    method="post"
                    as="button"
                    class="font-bold text-kc-accent underline decoration-kc-accent-border underline-offset-4 transition hover:text-kc-text"
                >
                    {{ t('pages.auth.profile.resend_verification') }}
                </Link>

                <p v-show="status === 'verification-link-sent'" class="mt-2 flex items-center gap-1.5 font-bold text-kc-success">
                    <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                    {{ t('pages.auth.profile.verification_sent') }}
                </p>
            </KcAlert>

            <div class="flex flex-wrap items-center gap-4">
                <KcButton type="submit" variant="primary" :loading="form.processing">
                    {{ form.processing ? t('pages.auth.profile.saving') : t('pages.auth.profile.save') }}
                </KcButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="flex items-center gap-1.5 text-sm font-bold text-kc-success"
                    >
                        <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                        {{ t('pages.auth.profile.saved') }}
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
