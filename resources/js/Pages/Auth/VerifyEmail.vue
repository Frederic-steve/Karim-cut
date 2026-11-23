<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MailCheck, Send } from 'lucide-vue-next';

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
        <Head title="Vérification de l'adresse e-mail" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Vérification du compte</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">Confirmez votre adresse e-mail.</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">Merci pour votre inscription ! Avant de commencer, cliquez sur le lien que nous venons de vous envoyer pour vérifier votre adresse e-mail. Si vous ne l'avez pas reçu, nous vous en renvoyons un nouveau.</p>
        </div>

        <KcAlert v-if="verificationLinkSent" variant="success" title="Lien de vérification envoyé" class="mt-6">
            Un nouveau lien de vérification a été envoyé à l'adresse e-mail fournie lors de l'inscription.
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
            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                <Send class="h-4 w-4" aria-hidden="true" />
                {{ form.processing ? 'Envoi en cours…' : 'Renvoyer le lien de vérification' }}
            </KcButton>

            <p class="flex items-center gap-2 text-xs text-kc-text-subtle">
                <MailCheck class="h-4 w-4" aria-hidden="true" />
                Pensez à vérifier vos courriers indésirables.
            </p>

            <div class="border-t border-kc-border pt-5 text-center">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-sm font-bold text-kc-text-muted underline decoration-kc-border-strong underline-offset-4 transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                >
                    Se déconnecter
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
