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
import { t } from '@/utils/i18n';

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
            globalError.value = t('pages.client.avis.errors.publish');
        },
    });
}
</script>

<template>
    <Head :title="t('pages.client.avis.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :title="t('pages.client.avis.headline')"
                :subtitle="t('pages.client.avis.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('client.dashboard')" variant="outline">
                        {{ t('pages.client.avis.actions.back') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div>
            <div>
                <KcAlert
                    v-if="globalError"
                    variant="error"
                    :title="t('pages.client.avis.errors.title')"
                    class="mb-6"
                >
                    {{ globalError }}
                </KcAlert>

                <div class="grid items-start gap-6 lg:grid-cols-2">
                    <KcCard
                        :title="t('pages.client.avis.pending.title')"
                        :subtitle="t('pages.client.avis.pending.subtitle')"
                    >
                        <div v-if="commandesAReviewer.length" class="divide-y divide-kc-border">
                            <article
                                v-for="commande in commandesAReviewer"
                                :key="commande.id"
                                class="py-5 first:pt-0 last:pb-0"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-kc-text">{{ commande.prestataire }}</p>
                                        <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                            <CalendarClock class="h-4 w-4" aria-hidden="true" />
                                            {{ commande.service }} · {{ commande.date }}
                                        </p>
                                    </div>
                                </div>

                                <form
                                    v-if="commande.can_review"
                                    class="mt-5 space-y-4"
                                    @submit.prevent="publish(commande)"
                                >
                                    <fieldset>
                                        <legend class="kc-label">{{ t('pages.client.avis.rating_label') }}</legend>
                                        <KcRating
                                            :model-value="Number(formFor(commande).note) || 0"
                                            :readonly="false"
                                            size="lg"
                                            :label="t('pages.client.avis.rating_label')"
                                            @update:modelValue="formFor(commande).note = String($event)"
                                        />
                                        <p
                                            v-if="firstError(formFor(commande).errors, 'note')"
                                            class="mt-2 text-sm font-medium text-kc-danger"
                                        >
                                            {{ firstError(formFor(commande).errors, 'note') }}
                                        </p>
                                        <p v-else class="mt-2 text-sm text-kc-text-subtle">
                                            {{ t('pages.client.avis.rating_hint') }}
                                        </p>
                                    </fieldset>

                                    <KcTextarea
                                        v-model="formFor(commande).commentaire"
                                        name="commentaire"
                                        :label="t('pages.client.avis.comment.label')"
                                        :rows="4"
                                        :placeholder="t('pages.client.avis.comment.placeholder')"
                                        :error="firstError(formFor(commande).errors, 'commentaire')"
                                        :hint="t('pages.client.avis.comment.hint')"
                                    />

                                    <KcButton
                                        type="submit"
                                        variant="primary"
                                        size="lg"
                                        class="w-full sm:w-auto"
                                        :loading="formFor(commande).processing"
                                        :disabled="formFor(commande).processing"
                                    >
                                        <MessageSquarePlus class="h-4 w-4" aria-hidden="true" />
                                        {{ t('pages.client.avis.actions.publish') }}
                                    </KcButton>
                                </form>

                                <p v-else class="mt-3 inline-flex items-start gap-2 text-sm text-kc-text-muted">
                                    <CircleCheck class="mt-0.5 h-4 w-4 shrink-0 text-kc-success" aria-hidden="true" />
                                    {{ t('pages.client.avis.published.description') }}
                                </p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.avis.pending_empty.title')"
                            :description="t('pages.client.avis.pending_empty.description')"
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

                    <KcCard
                        :title="t('pages.client.avis.history.title')"
                        :subtitle="t('pages.client.avis.history.subtitle')"
                    >
                        <div v-if="avisPublies.length" class="divide-y divide-kc-border">
                            <article
                                v-for="review in avisPublies"
                                :key="review.id"
                                class="py-5 first:pt-0 last:pb-0"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-kc-text">{{ review.prestataire }}</p>
                                    <KcRating
                                        v-if="noteNumerique(review.note) !== null"
                                        :note="noteNumerique(review.note)"
                                        size="sm"
                                        :label="t('pages.client.avis.rating_label')"
                                    />
                                    <span v-else class="text-sm text-kc-text-subtle">{{ t('pages.client.avis.history.no_rating') }}</span>
                                </div>
                                <p class="mt-2 text-sm leading-6 text-kc-text-muted">
                                    {{ review.commentaire || t('pages.client.avis.history.no_comment') }}
                                </p>
                                <p class="mt-2 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                    <CircleCheck class="h-4 w-4" aria-hidden="true" />
                                    {{ review.date }}
                                </p>
                            </article>
                        </div>

                        <KcEmptyState
                            v-else
                            :title="t('pages.client.avis.history_empty.title')"
                            :description="t('pages.client.avis.history_empty.description')"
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
