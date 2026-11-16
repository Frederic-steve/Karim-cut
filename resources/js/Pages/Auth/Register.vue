<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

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
</script>

<template>
    <GuestLayout>
        <Head title="Créer un compte" />

        <div class="auth-reveal">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-rose-700">Rejoignez KARIM CUT</p>
            <h2 class="mt-3 text-3xl font-black tracking-tight text-stone-900 sm:text-4xl">Un compte, votre espace.</h2>
            <p class="mt-3 text-sm leading-6 text-stone-600">Choisissez votre profil pour profiter de KARIM CUT ou développer votre activité professionnelle.</p>
        </div>

        <form class="mt-8 space-y-4" @submit.prevent="submit">
            <fieldset>
                <legend class="mb-2 block text-sm font-semibold text-stone-800">Je souhaite créer un compte</legend>
                <div class="grid grid-cols-2 gap-3">
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-3 text-sm font-medium transition" :class="form.account_type === 'client' ? 'border-rose-500 bg-rose-50 text-rose-900' : 'border-stone-300 bg-white text-stone-700'">
                        <input v-model="form.account_type" type="radio" value="client" class="border-stone-300 text-rose-700 focus:ring-rose-600" />
                        Client
                    </label>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-3 text-sm font-medium transition" :class="form.account_type === 'prestataire' ? 'border-rose-500 bg-rose-50 text-rose-900' : 'border-stone-300 bg-white text-stone-700'">
                        <input v-model="form.account_type" type="radio" value="prestataire" class="border-stone-300 text-rose-700 focus:ring-rose-600" />
                        Professionnel
                    </label>
                </div>
                <InputError class="mt-2" :message="form.errors.account_type" />
            </fieldset>

            <div v-if="form.account_type === 'prestataire'" class="space-y-4 border-l-2 border-amber-400 pl-4">
                <div>
                    <label for="type_professionnel" class="block text-sm font-semibold text-stone-800">Votre métier</label>
                    <select id="type_professionnel" v-model="form.type_professionnel" required class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 focus:border-rose-600 focus:ring-rose-500">
                        <option value="" disabled>Choisir une spécialité</option>
                        <option value="coiffeur">Coiffeur</option>
                        <option value="coiffeuse">Coiffeuse</option>
                        <option value="barbier">Barbier</option>
                        <option value="salon_beaute">Salon / professionnel beauté</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.type_professionnel" />
                </div>
                <label class="flex items-start gap-3 text-sm text-stone-700">
                    <input v-model="form.accepte_domicile" type="checkbox" class="mt-0.5 rounded border-stone-300 text-rose-700 focus:ring-rose-600" />
                    <span>Je propose aussi des prestations à domicile</span>
                </label>
            </div>

            <div>
                <label for="name" class="block text-sm font-semibold text-stone-800">Nom complet</label>
                <input
                    id="name"
                    type="text"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-600 focus:ring-4 focus:ring-rose-500/10"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Ex. Amina Njoya"
                    :aria-invalid="Boolean(form.errors.name)"
                />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-stone-800">Adresse e-mail</label>
                <input
                    id="email"
                    type="email"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-600 focus:ring-4 focus:ring-rose-500/10"
                    v-model="form.email"
                    required
                    autocomplete="username"
                    placeholder="vous@exemple.com"
                    :aria-invalid="Boolean(form.errors.email)"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-stone-800">Mot de passe</label>
                <input
                    id="password"
                    type="password"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-600 focus:ring-4 focus:ring-rose-500/10"
                    v-model="form.password"
                    required
                    autocomplete="new-password"
                    :aria-invalid="Boolean(form.errors.password)"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-stone-800">Confirmer le mot de passe</label>
                <input
                    id="password_confirmation"
                    type="password"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-600 focus:ring-4 focus:ring-rose-500/10"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                    :aria-invalid="Boolean(form.errors.password_confirmation)"
                />
                <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>

            <button
                type="submit"
                class="group flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-rose-600 to-amber-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-900/10 transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
            >
                <span>{{ form.processing ? 'Création en cours…' : 'Créer mon compte' }}</span>
                <ArrowRight aria-hidden="true" class="h-4 w-4 transition-transform group-hover:translate-x-1" :stroke-width="1.8" />
            </button>
        </form>

        <p class="mt-7 text-center text-sm text-stone-600">
            Vous avez déjà un compte ?
            <Link :href="route('login')" class="ml-1 font-bold text-rose-800 underline decoration-rose-300 underline-offset-4 transition hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                Se connecter
            </Link>
        </p>
    </GuestLayout>
</template>
