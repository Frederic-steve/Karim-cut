<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, MessageCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';

const props = defineProps({
    conversations: Array,
    role: String,
});

const backRoute = props.role === 'prestataire' ? 'prestataire.dashboard' : 'client.dashboard';
const commandesRoute = props.role === 'prestataire' ? 'prestataire.commandes' : 'client.commandes';
const listeConversations = computed(() => props.conversations || []);
</script>

<template>
    <Head title="Messagerie" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Échanges privés"
                title="Messagerie"
                subtitle="Échanges privés liés à vos réservations avec votre interlocuteur."
            >
                <template #actions>
                    <KcButton :href="route(backRoute)" variant="outline">
                        Retour au tableau de bord
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">
                    Vos conversations
                </p>

                <div
                    v-if="listeConversations.length"
                    class="mt-6 space-y-4"
                >
                    <KcCard
                        v-for="conversation in listeConversations"
                        :key="conversation.commande_id"
                        :padded="false"
                    >
                        <Link
                            :href="conversation.url"
                            class="flex items-center justify-between gap-4 px-5 py-5 transition hover:bg-kc-surface-2 sm:px-6"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-black leading-tight text-kc-text">
                                        {{ conversation.interlocuteur }}
                                    </p>
                                    <KcBadge
                                        v-if="conversation.non_lus"
                                        variant="rose"
                                        dot
                                    >
                                        {{ conversation.non_lus }} non lus
                                    </KcBadge>
                                </div>
                                <p class="mt-2 text-xs text-kc-text-subtle">
                                    Commande #{{ conversation.commande_id }} · {{ conversation.service }}<span v-if="conversation.date"> · {{ conversation.date }}</span>
                                </p>
                                <p class="mt-3 truncate text-sm leading-6 text-kc-text-muted">
                                    {{ conversation.dernier_message }}
                                </p>
                            </div>
                            <ArrowUpRight class="h-4 w-4 shrink-0 text-kc-text-faint" aria-hidden="true" />
                        </Link>
                    </KcCard>
                </div>

                <KcEmptyState
                    v-else
                    title="Aucune conversation pour le moment"
                    description="La messagerie est disponible à partir d'une réservation."
                >
                    <template #icon>
                        <MessageCircle class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route(commandesRoute)" variant="primary" size="lg">
                            Voir mes réservations
                        </KcButton>
                    </template>
                </KcEmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
