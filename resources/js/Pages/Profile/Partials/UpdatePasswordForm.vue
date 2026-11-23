<script setup>
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { useForm } from '@inertiajs/vue3';
import { BadgeCheck, KeyRound, LockKeyhole, ShieldCheck } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                document.getElementById('password')?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                document.getElementById('current_password')?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.profile.security_eyebrow') }}</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">{{ t('pages.auth.profile.security_title') }}</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.profile.security_subtitle') }}</p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <KcInput
                id="current_password"
                v-model="form.current_password"
                type="password"
                name="current_password"
                :label="t('pages.auth.profile.current_password_label')"
                autocomplete="current-password"
                required
                :error="form.errors.current_password"
            >
                <template #icon>
                    <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                :label="t('pages.auth.profile.new_password_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            >
                <template #icon>
                    <KeyRound class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                :label="t('pages.auth.profile.new_password_confirmation_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            >
                <template #icon>
                    <ShieldCheck class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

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
                        {{ t('pages.auth.profile.password_updated') }}
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
