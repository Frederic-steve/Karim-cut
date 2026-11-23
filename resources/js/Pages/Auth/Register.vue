<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCheckbox from '@/Components/KcCheckbox.vue';
import KcInput from '@/Components/KcInput.vue';
import KcSelect from '@/Components/KcSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight, Scissors, UserRound } from 'lucide-vue-next';
import { onMounted } from 'vue';
import { t } from '@/utils/i18n';

const form = useForm({
    name: '',
    email: '',
    account_type: 'client',
    type_professionnel: '',
    accepte_domicile: false,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

onMounted(() => {
    document.getElementById('name')?.focus();
});
</script>

<template>
    <GuestLayout>
        <Head :title="t('pages.auth.register.page_title')" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">{{ t('pages.auth.register.eyebrow') }}</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">{{ t('pages.auth.register.title') }}</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">{{ t('pages.auth.register.subtitle') }}</p>
        </div>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            :title="t('pages.auth.register.error_title')"
            class="mt-6"
        >
            <ul class="list-disc space-y-1 pl-4">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </KcAlert>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <fieldset>
                <legend class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">{{ t('pages.auth.register.legend') }}</legend>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg border bg-kc-surface p-4 transition"
                        :class="form.account_type === 'client' ? 'border-kc-accent bg-kc-accent-soft shadow-sm' : 'border-kc-border-strong hover:border-kc-border-strong'"
                    >
                        <input v-model="form.account_type" type="radio" name="account_type" value="client" class="mt-0.5 h-4 w-4 shrink-0 border-kc-border-strong text-kc-accent focus:ring-kc-focus" />
                        <span>
                            <span class="flex items-center gap-2 text-sm font-bold text-kc-text">
                                <UserRound class="h-4 w-4 text-kc-accent" aria-hidden="true" />
                                {{ t('pages.auth.register.client_title') }}
                            </span>
                            <span class="mt-1 block text-xs leading-5 text-kc-text-muted">{{ t('pages.auth.register.client_description') }}</span>
                        </span>
                    </label>

                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg border bg-kc-surface p-4 transition"
                        :class="form.account_type === 'prestataire' ? 'border-kc-accent bg-kc-accent-soft shadow-sm' : 'border-kc-border-strong hover:border-kc-border-strong'"
                    >
                        <input v-model="form.account_type" type="radio" name="account_type" value="prestataire" class="mt-0.5 h-4 w-4 shrink-0 border-kc-border-strong text-kc-accent focus:ring-kc-focus" />
                        <span>
                            <span class="flex items-center gap-2 text-sm font-bold text-kc-text">
                                <Scissors class="h-4 w-4 text-kc-accent" aria-hidden="true" />
                                {{ t('pages.auth.register.professional_title') }}
                            </span>
                            <span class="mt-1 block text-xs leading-5 text-kc-text-muted">{{ t('pages.auth.register.professional_description') }}</span>
                        </span>
                    </label>
                </div>

                <p v-if="form.errors.account_type" class="mt-2 text-sm text-kc-danger">{{ form.errors.account_type }}</p>
            </fieldset>

            <div v-if="form.account_type === 'prestataire'" class="space-y-5 rounded-lg border border-kc-warning-border bg-kc-warning-soft/60 p-4">
                <KcSelect
                    id="type_professionnel"
                    v-model="form.type_professionnel"
                    name="type_professionnel"
                    :label="t('pages.auth.register.job_label')"
                    :placeholder="t('pages.auth.register.job_placeholder')"
                    required
                    :error="form.errors.type_professionnel"
                    :options="[
                        { value: 'coiffeur', label: t('pages.auth.register.job_coiffeur') },
                        { value: 'coiffeuse', label: t('pages.auth.register.job_coiffeuse') },
                        { value: 'barbier', label: t('pages.auth.register.job_barbier') },
                        { value: 'salon_beaute', label: t('pages.auth.register.job_salon') },
                    ]"
                />

                <KcCheckbox
                    id="accepte_domicile"
                    v-model="form.accepte_domicile"
                    name="accepte_domicile"
                    :label="t('pages.auth.register.home_services_label')"
                />
            </div>

            <KcInput
                id="name"
                v-model="form.name"
                type="text"
                name="name"
                :label="t('pages.auth.register.name_label')"
                :placeholder="t('pages.auth.register.name_placeholder')"
                autocomplete="name"
                required
                :error="form.errors.name"
            />

            <KcInput
                id="email"
                v-model="form.email"
                type="email"
                name="email"
                :label="t('pages.auth.register.email_label')"
                :placeholder="t('pages.auth.register.email_placeholder')"
                autocomplete="username"
                required
                :error="form.errors.email"
            />

            <KcInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                :label="t('pages.auth.register.password_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />

            <KcInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                :label="t('pages.auth.register.password_confirmation_label')"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            />

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                {{ form.processing ? t('pages.auth.register.submitting') : t('pages.auth.register.submit') }}
                <ArrowRight class="h-4 w-4" aria-hidden="true" />
            </KcButton>
        </form>

        <p class="mt-7 text-center text-sm text-kc-text-muted">
            {{ t('pages.auth.register.has_account') }}
            <Link :href="route('login')" class="ml-1 font-bold text-kc-accent underline decoration-kc-accent-border underline-offset-4 transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-kc-focus">
                {{ t('pages.auth.register.login_link') }}
            </Link>
        </p>
    </GuestLayout>
</template>
