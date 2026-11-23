<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarClock, CircleCheck, MessageSquarePlus } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcRating from '@/Components/KcRating.vue';
import KcTextarea from '@/Components/KcTextarea.vue';
import { noteNumerique } from '@/utils/note';

const props = defineProps({
    reviewableCommandes: Object,
    reviews: Object,
});

const globalError = ref(null);

const commandesAReviewer = computed(() => props.reviewableCommandes?.data ?? []);
const avisPublies = computed(() => props.reviews?.data ?? []);

const reviewForms = reactive({});

function createForm() {
    return useForm({
        note: '5',
        commentaire: '',
    });
}

commandesAReviewer.value.forEach((commande) => {
    reviewForms[commande.id] = createForm();
});

// La liste peut evoluer apres une publication : on prepare un formulaire pour
// chaque nouvelle commande afin que le template reste toujours valide.
watch(
    commandesAReviewer,
    (commandes) => {
        (commandes ?? []).forEach((commande) => {
            if (!reviewForms[commande.id]) {
                reviewForms[commande.id] = createForm();
            }
        });
    },
    { deep: true },
);

function formFor(commande) {
    if (!reviewForms[commande.id]) {
        reviewForms[commande.id] = createForm();
    }

    return reviewForms[commande.id];
}

function firstError(errors, key) {
    const value = errors?.[key];

    if (Array.isArray(value)) {
        return value[0] ?? null;
    }

    return value ?? null;
}

/**
 * Le backend renvoie la note au format francais ("4,9") ou null.
 */

function publish(commande) {
    const form = formFor(commande);

    globalError.value = null;

    form.post(route('client.commandes.avis.store', commande.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            globalError.value = null;
        },
        onError: () => {
            globalError.value = "Votre avis n'a pas pu être enregistré. Vérifiez les champs signalés puis réessayez.";
        },
    });
}
</script>

<template>
    <Head title="Mes avis" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                eyebrow="Espace client"
                title="Mes avis et évaluations"
                subtitle="Partagez votre expérience : votre note aide les autres clients à choisir leur professionnel."
            >
                <template #actions>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        Retour
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <KcAlert
                    v-if="globalError"
                    variant="error"
                    title="Publication impossible"
                    class="mb-6"
                >
                    {{ globalError }}
                </KcAlert>

                <div class="grid gap-6 lg:grid-cols-2">
                    <KcCard title="À évaluer" subtitle="Les prestations terminées qui attendent votre avis">
                        <div v-if="commandesAReviewer.length" class="space-y-4">
                            <article
                                v-for="commande in commandesAReviewer"
                                :key="commande.id"
                                class="rounded-lg border border-kc-border p-5"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-black text-kc-text">{{ commande.prestataire }}</p>
                                        <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                            {{ commande.service }} • {{ commande.date }}
                                        </p>
                                    </div>
                                </div>

                                <form
                                    v-if="commande.can_review"
                                    class="mt-5 space-y-4"
                                    @submit.prevent="publish(commande)"
                                >
                                    <fieldset>
                                        <legend class="kc-label">Note</legend>
                                        <KcRating
                                            :model-value="Number(formFor(commande).note) || 0"
                                            :readonly="false"
                                            size="lg"
                                            label="Note"
                                            @update:modelValue="formFor(commande).note = String($event)"
                                        />
                                        <p
                                            v-if="firstError(formFor(commande).errors, 'note')"
                                            class="mt-2 text-sm font-medium text-kc-accent"
                                        >
                                            {{ firstError(formFor(commande).errors, 'note') }}
                                        </p>
                                        <p v-else class="mt-2 text-xs text-kc-text-subtle">
                                            De 1 (à revoir) à 5 (excellent).
                                        </p>
                                    </fieldset>

                                    <KcTextarea
                                        v-model="formFor(commande).commentaire"
                                        name="commentaire"
                                        label="Commentaire"
                                        :rows="4"
                                        placeholder="Décrivez votre expérience…"
                                        :error="firstError(formFor(commande).errors, 'commentaire')"
                                        hint="Votre commentaire aide les prochains clients."
                                    />

                                    <KcButton
                                        type="submit"
                                        variant="primary"
                                        size="lg"
                                        class="w-full"
                                        :loading="formFor(commande).processing"
                                        :disabled="formFor(commande).processing"
                                    >
                                        <MessageSquarePlus class="h-4 w-4" aria-hidden="true" />
                                        Publier l'avis
                                    </KcButton>
                                </form>

                                <div v-else class="mt-4">
                                    <KcAlert variant="info" title="Avis déjà publié">
                                        Votre avis pour cette prestation a déjà été envoyé au professionnel.
                                    </KcAlert>
                                </div>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Rien à évaluer"
                            description="Une fois votre prestation terminée, vous pourrez lui attribuer une note et un commentaire."
                        >
                            <template #icon>
                                <MessageSquarePlus class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <KcPagination
                            v-if="commandesAReviewer.length"
                            class="mt-8"
                            :paginator="props.reviewableCommandes"
                            page-name="avis_page"
                        />
                    </KcCard>

                    <KcCard title="Historique de mes avis" subtitle="Les avis que vous avez déjà publiés">
                        <div v-if="avisPublies.length" class="space-y-4">
                            <article
                                v-for="review in avisPublies"
                                :key="review.id"
                                class="rounded-lg border border-kc-border p-5"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-black text-kc-text">{{ review.prestataire }}</p>
                                    <KcRating
                                        v-if="noteNumerique(review.note) !== null"
                                        :note="noteNumerique(review.note)"
                                        size="sm"
                                        label="Note"
                                    />
                                    <span v-else class="text-sm text-kc-text-subtle">Note non renseignée</span>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">
                                    {{ review.commentaire || 'Sans commentaire.' }}
                                </p>
                                <p class="mt-2 inline-flex items-center gap-1.5 text-xs text-kc-text-subtle">
                                    <CircleCheck class="h-4 w-4" aria-hidden="true" />
                                    {{ review.date }}
                                </p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            title="Aucun avis publié"
                            description="Vous n'avez pas encore laissé d'avis. Les professionnels apprécient le retour de leurs clients."
                        >
                            <template #icon>
                                <CircleCheck class="h-4 w-4" aria-hidden="true" />
                            </template>
                        </KcEmptyState>

                        <KcPagination
                            v-if="avisPublies.length"
                            class="mt-8"
                            :paginator="props.reviews"
                        />
                    </KcCard>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
