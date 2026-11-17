<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Send } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcBadge from '@/Components/KcBadge.vue';
import KcButton from '@/Components/KcButton.vue';
import KcField from '@/Components/KcField.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';

const props = defineProps({
    commande: Object,
    authUserId: Number,
    messages: Array,
});

const form = useForm({ contenu: '' });
const errorMessage = ref(null);
const isTyping = ref(false);
const backRoute = computed(() => props.commande.isPrestataire ? 'prestataire.commandes' : 'client.commandes');
const listeMessages = computed(() => props.messages || []);
const sousTitre = computed(() => {
    const parties = [props.commande.service, `Commande #${props.commande.id}`];
    if (props.commande.date) {
        parties.push(props.commande.date);
    }
    return parties.filter(Boolean).join(' · ');
});

function send() {
    errorMessage.value = null;

    form.post(route(props.commande.isPrestataire ? 'prestataire.messagerie.store' : 'client.messagerie.store', props.commande.id), {
        preserveScroll: true,
        onSuccess: () => {
            errorMessage.value = null;
            form.reset();
        },
        onError: () => {
            errorMessage.value = "Le message n'a pas pu être envoyé. Réessayez dans un instant.";
        },
    });
}

let refreshTimer;
onMounted(() => {
    refreshTimer = window.setInterval(() => {
        // On ne rafraîchit pas en arrière-plan ni pendant la saisie : le
        // rechargement effacerait le message en cours de rédaction.
        if (document.hidden || isTyping.value) {
            return;
        }

        router.reload({ only: ['messages'], preserveScroll: true });
    }, 8000);
});
onUnmounted(() => window.clearInterval(refreshTimer));
</script>

<template>
    <Head :title="`Conversation · ${props.commande.interlocuteur}`" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Conversation privée"
                :title="props.commande.interlocuteur"
                :subtitle="sousTitre"
            >
                <template #actions>
                    <Link
                        :href="route(backRoute)"
                        aria-label="Retour aux commandes"
                        title="Retour aux commandes"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-stone-300 bg-white text-stone-600 shadow-sm transition hover:border-rose-300 hover:text-rose-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-rose-500/30"
                    >
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    </Link>
                    <KcBadge variant="emerald" dot>Conversation privée</KcBadge>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto flex min-h-[calc(100vh-14rem)] max-w-7xl flex-col px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col">
                    <section
                        class="flex-1 space-y-5 overflow-y-auto rounded-lg border border-stone-200 bg-white p-5 shadow-sm sm:p-6"
                        aria-label="Messages de la conversation"
                        role="log"
                        aria-live="polite"
                        aria-relevant="additions"
                    >
                        <p
                            v-if="!listeMessages.length"
                            class="py-16 text-center text-sm leading-6 text-stone-500"
                        >
                            Aucun message pour cette commande. Écrivez pour démarrer la conversation.
                        </p>
                        <article
                            v-for="message in listeMessages"
                            :key="message.id"
                            class="flex"
                            :class="message.auteur_id === props.authUserId ? 'justify-end' : 'justify-start'"
                        >
                            <div
                                class="max-w-[88%] sm:max-w-[75%]"
                                :class="message.auteur_id === props.authUserId ? 'text-right' : 'text-left'"
                            >
                                <p class="mb-1.5 text-xs text-stone-500">
                                    {{ message.auteur }} · {{ message.date }}
                                </p>
                                <div
                                    class="whitespace-pre-wrap break-words rounded-lg px-4 py-3 text-left text-sm leading-6"
                                    :class="message.auteur_id === props.authUserId
                                        ? 'bg-stone-900 text-white shadow-sm'
                                        : 'border border-stone-200 bg-stone-50 text-stone-800'"
                                >
                                    {{ message.contenu }}
                                </div>
                                <p
                                    v-if="message.auteur_id === props.authUserId"
                                    class="mt-1.5 text-[11px] text-stone-500"
                                >
                                    {{ message.lu ? 'Lu' : 'Envoyé' }}
                                </p>
                            </div>
                        </article>
                    </section>

                    <KcAlert
                        v-if="errorMessage"
                        variant="error"
                        title="Envoi impossible"
                        class="mt-4"
                    >
                        {{ errorMessage }}
                    </KcAlert>

                    <form
                        class="mt-4 rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5"
                        @submit.prevent="send"
                    >
                        <KcField
                            label="Votre message"
                            for="contenu"
                            :error="form.errors.contenu"
                            message-id="contenu-erreur"
                            hint="3000 caractères maximum"
                        >
                            <textarea
                                id="contenu"
                                v-model="form.contenu"
                                required
                                maxlength="3000"
                                rows="3"
                                placeholder="Écrire un message…"
                                :aria-invalid="form.errors.contenu ? 'true' : 'false'"
                                :aria-describedby="form.errors.contenu ? 'contenu-erreur' : undefined"
                                class="block w-full resize-y rounded-lg border-stone-300 bg-white px-4 py-3 text-sm leading-6 text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/10"
                                @focus="isTyping = true"
                                @blur="isTyping = false"
                            ></textarea>
                        </KcField>

                        <div class="mt-4 flex items-center justify-end gap-3">
                            <KcButton
                                type="submit"
                                size="lg"
                                variant="primary"
                                aria-label="Envoyer le message"
                                title="Envoyer le message"
                                :loading="form.processing"
                                :disabled="form.processing || !form.contenu.trim()"
                                class="!w-12 !px-0"
                            >
                                <Send v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                            </KcButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
