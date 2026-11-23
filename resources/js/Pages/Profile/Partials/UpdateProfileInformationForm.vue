<script setup>
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Mail, UserRound } from 'lucide-vue-next';
import { onMounted } from 'vue';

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
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Informations personnelles</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">Profil et adresse e-mail</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">Mettez à jour les informations de votre compte et votre adresse e-mail.</p>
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
                label="Nom complet"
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
                label="Adresse e-mail"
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
                title="Adresse e-mail non vérifiée"
            >
                Votre adresse e-mail n'est pas encore vérifiée.
                <Link
                    :href="route('verification.send')"
                    method="post"
                    as="button"
                    class="font-bold text-kc-accent underline decoration-rose-300 underline-offset-4 transition hover:text-kc-text"
                >
                    Cliquez ici pour renvoyer l'e-mail de vérification.
                </Link>

                <p v-show="status === 'verification-link-sent'" class="mt-2 flex items-center gap-1.5 font-bold text-kc-success">
                    <BadgeCheck class="h-4 w-4" aria-hidden="true" />
                    Un nouveau lien de vérification a été envoyé à votre adresse e-mail.
                </p>
            </KcAlert>

            <div class="flex flex-wrap items-center gap-4">
                <KcButton type="submit" variant="primary" :loading="form.processing">
                    {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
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
                        Modifications enregistrées.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
