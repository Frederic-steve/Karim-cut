<script setup>
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { useForm } from '@inertiajs/vue3';
import { BadgeCheck, KeyRound, LockKeyhole, ShieldCheck } from 'lucide-vue-next';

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
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Sécurité</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">Mot de passe</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">Utilisez un mot de passe long et aléatoire afin de garder votre compte en sécurité.</p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <KcInput
                id="current_password"
                v-model="form.current_password"
                type="password"
                name="current_password"
                label="Mot de passe actuel"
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
                label="Nouveau mot de passe"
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
                label="Confirmer le nouveau mot de passe"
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
                        Mot de passe mis à jour.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
