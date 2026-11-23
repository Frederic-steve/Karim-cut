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
        <Head title="Créer un compte" />

        <div class="auth-reveal">
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Rejoignez KARIM CUT</p>
            <h2 class="mt-3 text-3xl font-black leading-tight text-kc-text sm:text-4xl">Un compte, votre espace.</h2>
            <p class="mt-3 text-sm leading-6 text-kc-text-muted">Choisissez votre profil pour profiter de KARIM CUT ou développer votre activité professionnelle.</p>
        </div>

        <KcAlert
            v-if="Object.keys(form.errors).length"
            variant="error"
            title="Inscription impossible"
            class="mt-6"
        >
            <ul class="list-disc space-y-1 pl-4">
                <li v-for="(message, field) in form.errors" :key="field">{{ message }}</li>
            </ul>
        </KcAlert>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <fieldset>
                <legend class="mb-3 text-xs font-bold uppercase tracking-[0.12em] text-kc-text-subtle">Je souhaite créer un compte</legend>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg border bg-kc-surface p-4 transition"
                        :class="form.account_type === 'client' ? 'border-rose-500 bg-kc-accent-soft shadow-sm' : 'border-kc-border-strong hover:border-kc-border-strong'"
                    >
                        <input v-model="form.account_type" type="radio" name="account_type" value="client" class="mt-0.5 h-4 w-4 shrink-0 border-kc-border-strong text-kc-accent focus:ring-rose-500" />
                        <span>
                            <span class="flex items-center gap-2 text-sm font-bold text-kc-text">
                                <UserRound class="h-4 w-4 text-kc-accent" aria-hidden="true" />
                                Client
                            </span>
                            <span class="mt-1 block text-xs leading-5 text-kc-text-muted">Réservez vos rendez-vous et suivez vos prestations.</span>
                        </span>
                    </label>

                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-lg border bg-kc-surface p-4 transition"
                        :class="form.account_type === 'prestataire' ? 'border-rose-500 bg-kc-accent-soft shadow-sm' : 'border-kc-border-strong hover:border-kc-border-strong'"
                    >
                        <input v-model="form.account_type" type="radio" name="account_type" value="prestataire" class="mt-0.5 h-4 w-4 shrink-0 border-kc-border-strong text-kc-accent focus:ring-rose-500" />
                        <span>
                            <span class="flex items-center gap-2 text-sm font-bold text-kc-text">
                                <Scissors class="h-4 w-4 text-kc-accent" aria-hidden="true" />
                                Professionnel
                            </span>
                            <span class="mt-1 block text-xs leading-5 text-kc-text-muted">Présentez votre salon, vos prestations et votre planning.</span>
                        </span>
                    </label>
                </div>

                <p v-if="form.errors.account_type" class="mt-2 text-sm text-kc-accent">{{ form.errors.account_type }}</p>
            </fieldset>

            <div v-if="form.account_type === 'prestataire'" class="space-y-5 rounded-lg border border-kc-warning-border bg-kc-warning-soft/60 p-4">
                <KcSelect
                    id="type_professionnel"
                    v-model="form.type_professionnel"
                    name="type_professionnel"
                    label="Votre métier"
                    placeholder="Choisir une spécialité"
                    required
                    :error="form.errors.type_professionnel"
                    :options="[
                        { value: 'coiffeur', label: 'Coiffeur' },
                        { value: 'coiffeuse', label: 'Coiffeuse' },
                        { value: 'barbier', label: 'Barbier' },
                        { value: 'salon_beaute', label: 'Salon / professionnel beauté' },
                    ]"
                />

                <KcCheckbox
                    id="accepte_domicile"
                    v-model="form.accepte_domicile"
                    name="accepte_domicile"
                    label="Je propose aussi des prestations à domicile"
                />
            </div>

            <KcInput
                id="name"
                v-model="form.name"
                type="text"
                name="name"
                label="Nom complet"
                placeholder="Ex. Amina Njoya"
                autocomplete="name"
                required
                :error="form.errors.name"
            />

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
            />

            <KcInput
                id="password"
                v-model="form.password"
                type="password"
                name="password"
                label="Mot de passe"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />

            <KcInput
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                name="password_confirmation"
                label="Confirmer le mot de passe"
                autocomplete="new-password"
                required
                :error="form.errors.password_confirmation"
            />

            <KcButton type="submit" variant="primary" size="lg" class="w-full" :loading="form.processing">
                {{ form.processing ? 'Création en cours…' : 'Créer mon compte' }}
                <ArrowRight class="h-4 w-4" aria-hidden="true" />
            </KcButton>
        </form>

        <p class="mt-7 text-center text-sm text-kc-text-muted">
            Vous avez déjà un compte ?
            <Link :href="route('login')" class="ml-1 font-bold text-kc-accent underline decoration-rose-200 underline-offset-4 transition hover:text-kc-text focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                Se connecter
            </Link>
        </p>
    </GuestLayout>
</template>
