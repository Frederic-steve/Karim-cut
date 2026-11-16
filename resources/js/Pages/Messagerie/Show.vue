<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Send } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    commande: Object,
    authUserId: Number,
    messages: Array,
});

const form = useForm({ contenu: '' });
const backRoute = computed(() => props.commande.isPrestataire ? 'prestataire.commandes' : 'client.commandes');

function send() {
    form.post(route(props.commande.isPrestataire ? 'prestataire.messagerie.store' : 'client.messagerie.store', props.commande.id), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

let refreshTimer;
onMounted(() => {
    refreshTimer = window.setInterval(() => {
        router.reload({ only: ['messages'], preserveScroll: true });
    }, 8000);
});
onUnmounted(() => window.clearInterval(refreshTimer));
</script>

<template>
    <Head :title="`Conversation · ${props.commande.interlocuteur}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <Link :href="route(backRoute)" aria-label="Retour aux commandes" class="rounded-lg border border-stone-300 p-2 text-stone-600 hover:border-rose-400 hover:text-rose-700"><ArrowLeft class="h-4 w-4" aria-hidden="true" /></Link>
                    <div class="min-w-0">
                        <h2 class="truncate text-lg font-semibold leading-tight text-stone-900">{{ props.commande.interlocuteur }}</h2>
                        <p class="mt-1 text-xs text-stone-500">{{ props.commande.service }} · commande #{{ props.commande.id }} · {{ props.commande.date }}</p>
                    </div>
                </div>
                <span class="hidden rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 sm:inline-flex">Conversation privée</span>
            </div>
        </template>

        <div class="mx-auto flex min-h-[calc(100vh-12rem)] max-w-4xl flex-col px-4 py-6 sm:px-6 lg:px-8">
            <section class="flex-1 space-y-4 overflow-y-auto border border-stone-200 bg-white p-4 sm:p-6" aria-label="Messages">
                <p v-if="!props.messages.length" class="py-16 text-center text-sm text-stone-500">Aucun message pour cette commande. Écrivez pour démarrer la conversation.</p>
                <article v-for="message in props.messages" :key="message.id" class="flex" :class="message.auteur_id === props.authUserId ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[88%] sm:max-w-[75%]" :class="message.auteur_id === props.authUserId ? 'text-right' : 'text-left'">
                        <p class="mb-1 text-xs text-stone-500">{{ message.auteur }} · {{ message.date }}</p>
                        <div class="whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-left text-sm leading-6" :class="message.auteur_id === props.authUserId ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-800'">{{ message.contenu }}</div>
                        <p v-if="message.auteur_id === props.authUserId" class="mt-1 text-[11px] text-stone-400">{{ message.lu ? 'Lu' : 'Envoyé' }}</p>
                    </div>
                </article>
            </section>

            <form class="mt-4 border border-stone-200 bg-white p-3" @submit.prevent="send">
                <label for="contenu" class="sr-only">Votre message</label>
                <div class="flex items-end gap-3">
                    <textarea id="contenu" v-model="form.contenu" required maxlength="3000" rows="2" placeholder="Écrire un message…" class="block min-h-12 flex-1 resize-y rounded-lg border-stone-300 text-sm focus:border-rose-500 focus:ring-rose-500"></textarea>
                    <button type="submit" aria-label="Envoyer le message" title="Envoyer le message" :disabled="form.processing || !form.contenu.trim()" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-rose-600 text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50"><Send class="h-4 w-4" aria-hidden="true" /></button>
                </div>
                <p v-if="form.errors.contenu" class="mt-2 text-sm text-rose-700">{{ form.errors.contenu }}</p>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
