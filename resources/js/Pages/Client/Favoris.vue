<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KcButton from '@/Components/KcButton.vue';
import KcCard from '@/Components/KcCard.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcRating from '@/Components/KcRating.vue';
import { Heart, MapPin, Scissors, Trash2 } from 'lucide-vue-next';
import { noteNumerique } from '@/utils/note';
import { t } from '@/utils/i18n';

const props = defineProps({
    favoris: Object,
});

const favorisList = computed(() => props.favoris?.data ?? []);
const retraitEnCours = ref(null);
/** Favori en attente de confirmation de retrait. */
const retraitEnAttente = ref(null);

/**
 * Demande le retrait d'un professionnel des favoris.
 *
 * Le retrait demande une confirmation explicite : il passe par une modale.
 */
function demanderRetrait(favori) {
    retraitEnAttente.value = favori;
}

function annulerRetrait() {
    retraitEnAttente.value = null;
}

/**
 * Retire un professionnel des favoris.
 *
 * Le serveur renvoie la liste a jour (redirection vers la page courante) :
 * la carte disparait donc du rechargement d'Inertia. En cas d'echec
 * (session expiree, erreur reseau), la page est rechargee pour rester
 * fidele a la base.
 */
function retirer(id) {
    if (retraitEnCours.value !== null) {
        return;
    }

    retraitEnCours.value = id;

    router.delete(route('client.favoris.destroy', id), { preserveScroll: true })
        .catch(() => {
            window.location.reload();
        })
        .finally(() => {
            retraitEnCours.value = null;
            retraitEnAttente.value = null;
        });
}

function confirmerRetrait() {
    if (!retraitEnAttente.value) {
        return;
    }

    retirer(retraitEnAttente.value.prestataire.id);
}

function noteFavori(favori) {
    return noteNumerique(favori?.prestataire?.note);
}
</script>

<template>
    <Head :title="t('pages.client.favoris.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
                :eyebrow="t('pages.client.favoris.eyebrow')"
                :title="t('pages.client.favoris.title')"
                :subtitle="t('pages.client.favoris.subtitle')"
            >
                <template #actions>
                    <KcButton :href="route('client.recherche')" variant="outline">
                        {{ t('pages.client.favoris.actions.find_provider') }}
                    </KcButton>
                </template>
            </KcPageHeader>
        </template>

        <div class="min-h-screen bg-kc-cream">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div v-if="favorisList.length" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <KcCard v-for="favori in favorisList" :key="favori.id" :padded="false">
                        <div class="flex items-start gap-4 p-5">
                            <img
                                v-if="favori.prestataire.photo"
                                :src="favori.prestataire.photo"
                                :alt="t('pages.client.favoris.salon_alt', { name: favori.prestataire.nom })"
                                class="h-20 w-20 shrink-0 rounded-lg border border-kc-border object-cover"
                            />
                            <div
                                v-else
                                class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg border border-kc-border bg-kc-surface-3 text-kc-text-faint"
                                aria-hidden="true"
                            >
                                <Scissors class="h-6 w-6" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="kc-eyebrow">{{ favori.prestataire.type_professionnel || t('pages.client.favoris.type_fallback') }}</p>
                                <h2 class="mt-1 font-display text-lg font-black leading-tight text-kc-text">
                                    <KcButton
                                        variant="link"
                                        size="sm"
                                        :href="route('client.prestataire.show', favori.prestataire.id)"
                                        class="!px-0 !text-left font-display !text-lg !font-black !text-kc-text"
                                    >
                                        {{ favori.prestataire.nom }}
                                    </KcButton>
                                </h2>

                                <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-kc-text-subtle">
                                    <MapPin class="h-4 w-4" aria-hidden="true" />
                                    {{ favori.prestataire.ville }}<span v-if="favori.prestataire.quartier"> • {{ favori.prestataire.quartier }}</span>
                                </p>

                                <div class="mt-2">
                                    <KcRating
                                        v-if="noteFavori(favori) !== null"
                                        :note="noteFavori(favori)"
                                        :count="favori.prestataire.nombre_avis ?? null"
                                        size="sm"
                                    />
                                    <span v-else class="text-xs text-kc-text-subtle">{{ t('pages.client.favoris.no_review') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-kc-border px-5 py-4">
                            <p class="inline-flex items-center gap-1.5 text-xs text-kc-text-subtle">
                                <Heart class="h-3.5 w-3.5 fill-kc-danger text-kc-danger" aria-hidden="true" />
                                {{ t('pages.client.favoris.added_on', { date: favori.ajoute_le }) }}
                            </p>
                            <KcButton
                                variant="ghost"
                                size="sm"
                                type="button"
                                :disabled="retraitEnCours === favori.id"
                                :aria-label="t('pages.client.favoris.actions.remove_label')"
                                @click="demanderRetrait(favori)"
                            >
                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                                {{ t('pages.client.favoris.actions.remove') }}
                            </KcButton>
                        </div>
                    </KcCard>
                </div>

                <KcEmptyState
                    v-else
                    :title="t('pages.client.favoris.empty.title')"
                    :description="t('pages.client.favoris.empty.description')"
                >
                    <template #icon>
                        <Heart class="h-4 w-4" aria-hidden="true" />
                    </template>
                    <template #action>
                        <KcButton :href="route('client.recherche')" variant="primary" size="lg">
                            {{ t('pages.client.favoris.empty.browse') }}
                        </KcButton>
                    </template>
                </KcEmptyState>

                <KcPagination
                    v-if="favorisList.length"
                    class="mt-10"
                    :paginator="props.favoris"
                />

                <!--
                    Le retrait d'un favori demande une confirmation explicite :
                    l'utilisateur peut revenir en arriere sans rien perdre.
                -->
                <KcModal
                    :open="retraitEnAttente !== null"
                    :title="t('pages.client.favoris.remove_confirm.title')"
                    :description="t('pages.client.favoris.remove_confirm.message')"
                    size="sm"
                    @close="annulerRetrait"
                >
                    <template #footer>
                        <KcButton variant="outline" :disabled="retraitEnCours !== null" @click="annulerRetrait">
                            {{ t('common.cancel') }}
                        </KcButton>
                        <KcButton
                            variant="danger"
                            :loading="retraitEnCours !== null"
                            :disabled="retraitEnCours !== null"
                            @click="confirmerRetrait"
                        >
                            {{ t('pages.client.favoris.remove_confirm.confirm') }}
                        </KcButton>
                    </template>
                </KcModal>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
