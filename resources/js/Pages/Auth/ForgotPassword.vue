<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, Mail, Send } from 'lucide-vue-next';
import { onMounted } from 'vue';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};

onMounted(() => {
    document.getElementById('email')?.focus();
});
</script>

<template>
    <GuestLayout>
        <Head title="Mot de passe oublié" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Récupération du compte</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">Mot de passe oublié ?</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">Indiquez votre adresse e-mail : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
        </div>

        <KcAlert v-if="status" variant="success" title="E-mail envoyé" class="mt-6">
            {{ status }}
        </KcAlert>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            title="Envoi impossible"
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
                label="Adresse e-mail"
                placeholder="vous@exemple.com"
                autocomplete="username"
                required
                :error="form.errors.email"
            >
                <template #icon>
                    <Mail class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                </template>
            </KcInput>

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                <Send class="h-4 w-4" aria-hidden="true" />
                {{ form.processing ? 'Envoi en cours…' : 'Envoyer le lien de réinitialisation' }}
            </KcButton>

            <p class="flex items-center justify-center gap-2 text-xs text-kc-text-subtle">
                <KeyRound class="h-4 w-4" aria-hidden="true" />
                Le lien est valable quelques minutes seulement.
            </p>
        </form>
    </GuestLayout>
</template>
