<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, MessageCircle } from 'lucide-vue-next';

const props = defineProps({
    conversations: Array,
    role: String,
});

const backRoute = props.role === 'prestataire' ? 'prestataire.dashboard' : 'client.dashboard';
</script>

<template>
    <Head title="Messagerie" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3"><MessageCircle class="h-5 w-5 text-rose-700" aria-hidden="true" /><h2 class="text-xl font-semibold leading-tight text-stone-900">Messagerie</h2></div>
                <Link :href="route(backRoute)" class="text-sm font-semibold text-stone-600 underline underline-offset-4 hover:text-rose-700">Retour au tableau de bord</Link>
            </div>
        </template>

        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <p class="mb-5 text-sm text-stone-600">Échanges privés liés à vos réservations.</p>
            <div v-if="props.conversations.length" class="divide-y divide-stone-200 border-y border-stone-200 bg-white">
                <Link v-for="conversation in props.conversations" :key="conversation.commande_id" :href="conversation.url" class="flex items-center justify-between gap-4 px-4 py-5 transition hover:bg-stone-50 sm:px-5">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2"><p class="font-bold text-stone-900">{{ conversation.interlocuteur }}</p><span v-if="conversation.non_lus" class="rounded-full bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white">{{ conversation.non_lus }} non lu(s)</span></div>
                        <p class="mt-1 text-xs text-stone-500">Commande #{{ conversation.commande_id }} · {{ conversation.service }}<span v-if="conversation.date"> · {{ conversation.date }}</span></p>
                        <p class="mt-2 truncate text-sm text-stone-600">{{ conversation.dernier_message }}</p>
                    </div>
                    <ArrowUpRight class="h-5 w-5 shrink-0 text-stone-400" aria-hidden="true" />
                </Link>
            </div>
            <div v-else class="border-y border-stone-200 bg-white px-6 py-14 text-center">
                <MessageCircle class="mx-auto h-8 w-8 text-stone-300" aria-hidden="true" />
                <p class="mt-3 font-semibold text-stone-800">Aucune conversation pour le moment</p>
                <p class="mt-1 text-sm text-stone-500">La messagerie est disponible à partir d’une réservation.</p>
                <Link :href="route(props.role === 'prestataire' ? 'prestataire.commandes' : 'client.commandes')" class="mt-5 inline-flex text-sm font-semibold text-rose-800 underline underline-offset-4">Voir mes réservations</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
