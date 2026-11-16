<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Connexion" />

        <div v-if="status" role="status" class="mb-6 border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ status }}
        </div>

        <div class="auth-reveal">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-rose-700">Votre espace KARIM CUT</p>
            <h2 class="mt-3 text-3xl font-black tracking-tight text-stone-900 sm:text-4xl">Heureux de vous revoir.</h2>
            <p class="mt-3 text-sm leading-6 text-stone-600">Connectez-vous pour retrouver vos rendez-vous et vos professionnels favoris.</p>
        </div>

        <form class="mt-9 space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="block text-sm font-semibold text-stone-800">Adresse e-mail</label>
                <input
                    id="email"
                    type="email"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-amber-600 focus:ring-4 focus:ring-amber-500/10"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    :aria-invalid="Boolean(form.errors.email)"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between gap-4">
                    <label for="password" class="block text-sm font-semibold text-stone-800">Mot de passe</label>
                    <Link
                        v-if="canResetPassword"
                        :href="route('password.request')"
                        class="text-sm font-semibold text-rose-800 underline decoration-rose-300 underline-offset-4 transition hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                    >
                        Mot de passe oublié ?
                    </Link>
                </div>
                <input
                    id="password"
                    type="password"
                    class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-600 focus:ring-4 focus:ring-rose-500/10"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    :aria-invalid="Boolean(form.errors.password)"
                />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex items-center justify-between gap-4 pt-1">
                <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-sm text-stone-600">
                    <input id="remember" name="remember" type="checkbox" v-model="form.remember" class="h-4 w-4 rounded border-stone-300 text-rose-700 focus:ring-rose-600" />
                    <span>Rester connecté</span>
                </label>
                <span class="text-xs text-stone-500">Accès sécurisé</span>
            </div>

            <button
                type="submit"
                class="group flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-rose-600 to-amber-500 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-rose-900/10 transition hover:brightness-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="form.processing"
            >
                <span>{{ form.processing ? 'Connexion en cours…' : 'Se connecter' }}</span>
                <ArrowRight aria-hidden="true" class="h-4 w-4 transition-transform group-hover:translate-x-1" :stroke-width="1.8" />
            </button>
        </form>

        <p class="mt-8 text-center text-sm text-stone-600">
            Pas encore de compte ?
            <Link :href="route('register')" class="ml-1 font-bold text-rose-800 underline decoration-rose-300 underline-offset-4 transition hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                Créer un compte
            </Link>
        </p>
    </GuestLayout>
</template>
