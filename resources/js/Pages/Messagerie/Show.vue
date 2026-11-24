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
import { t } from '@/utils/i18n';

const props = defineProps({
    commande: Object,
    authUserId: Number,
    messages: Array,
});

const form = useForm({ contenu: '' });
const hasError = ref(false);
const isTyping = ref(false);
const errorMessage = computed(() => (hasError.value
    ? t('pages.messagerie.show.error_message')
    : null));
const backRoute = computed(() => props.commande.isPrestataire ? 'prestataire.commandes' : 'client.commandes');
const listeMessages = computed(() => props.messages || []);
const sousTitre = computed(() => {
    const parties = [
        props.commande.service,
        t('pages.messagerie.commande_ref', { id: props.commande.id }),
    ];
    if (props.commande.date) {
        parties.push(props.commande.date);
    }
    return parties.filter(Boolean).join(' · ');
});

function send() {
    hasError.value = false;

    form.post(route(props.commande.isPrestataire ? 'prestataire.messagerie.store' : 'client.messagerie.store', props.commande.id), {
        preserveScroll: true,
        onSuccess: () => {
            hasError.value = false;
            form.reset();
        },
        onError: () => {
            hasError.value = true;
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
    <Head :title="t('pages.messagerie.show.title', { name: props.commande.interlocuteur })" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.messagerie.show.eyebrow')"
                :title="props.commande.interlocuteur"
                :subtitle="sousTitre"
            >
                <template #actions>
                    <Link
                        :href="route(backRoute)"
                        :aria-label="t('pages.messagerie.show.back')"
                        :title="t('pages.messagerie.show.back')"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-kc-border-strong bg-kc-surface text-kc-text-muted shadow-sm transition hover:border-kc-accent-border hover:text-kc-accent focus:outline-none focus-visible:ring-4 focus-visible:ring-kc-focus/30"
                    >
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    </Link>
                    <KcBadge variant="emerald" dot>{{ t('pages.messagerie.show.eyebrow') }}</KcBadge>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto flex min-h-[calc(100vh-14rem)] max-w-7xl flex-col px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col">
                    <section
                        class="flex-1 space-y-5 overflow-y-auto rounded-lg border border-kc-border bg-kc-surface p-5 shadow-sm sm:p-6"
                        :aria-label="t('pages.messagerie.show.messages_aria')"
                        role="log"
                        aria-live="polite"
                        aria-relevant="additions"
                    >
                        <p
                            v-if="!listeMessages.length"
                            class="py-16 text-center text-sm leading-6 text-kc-text-subtle"
                        >
                            {{ t('pages.messagerie.show.empty_messages') }}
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
                                <p class="mb-1.5 text-xs text-kc-text-subtle">
                                    {{ message.auteur }} · {{ message.date }}
                                </p>
                                <div
                                    class="whitespace-pre-wrap break-words rounded-lg px-4 py-3 text-left text-sm leading-6"
                                    :class="message.auteur_id === props.authUserId
                                        ? 'bg-kc-inverse text-kc-inverse-text shadow-sm'
                                        : 'border border-kc-border bg-kc-surface-2 text-kc-text-strong'"
                                >
                                    {{ message.contenu }}
                                </div>
                                <p
                                    v-if="message.auteur_id === props.authUserId"
                                    class="mt-1.5 text-[11px] text-kc-text-subtle"
                                >
                                    {{ message.lu ? t('pages.messagerie.show.read') : t('pages.messagerie.show.sent') }}
                                </p>
                            </div>
                        </article>
                    </section>

                    <KcAlert
                        v-if="errorMessage"
                        variant="error"
                        :title="t('pages.messagerie.show.error_title')"
                        class="mt-4"
                    >
                        {{ errorMessage }}
                    </KcAlert>

                    <form
                        class="mt-4 rounded-lg border border-kc-border bg-kc-surface p-4 shadow-sm sm:p-5"
                        @submit.prevent="send"
                    >
                        <KcField
                            :label="t('pages.messagerie.show.message_label')"
                            for="contenu"
                            :error="form.errors.contenu"
                            message-id="contenu-erreur"
                            :hint="t('pages.messagerie.show.message_hint')"
                        >
                            <textarea
                                id="contenu"
                                v-model="form.contenu"
                                required
                                maxlength="3000"
                                rows="3"
                                :placeholder="t('pages.messagerie.show.message_placeholder')"
                                :aria-invalid="form.errors.contenu ? 'true' : 'false'"
                                :aria-describedby="form.errors.contenu ? 'contenu-erreur' : undefined"
                                class="block w-full resize-y rounded-lg border-kc-border-strong bg-kc-surface px-4 py-3 text-sm leading-6 text-kc-text shadow-sm outline-none transition placeholder:text-kc-text-faint focus:border-kc-accent focus:ring-4 focus:ring-kc-focus/10"
                                @focus="isTyping = true"
                                @blur="isTyping = false"
                            ></textarea>
                        </KcField>

                        <div class="mt-4 flex items-center justify-end gap-3">
                            <KcButton
                                type="submit"
                                size="lg"
                                variant="primary"
                                :aria-label="t('pages.messagerie.show.send')"
                                :title="t('pages.messagerie.show.send')"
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
