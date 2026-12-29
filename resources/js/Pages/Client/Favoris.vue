<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import KcButton from '@/Components/KcButton.vue';
import KcEmptyState from '@/Components/KcEmptyState.vue';
import KcModal from '@/Components/KcModal.vue';
import KcPageHeader from '@/Components/KcPageHeader.vue';
import KcPagination from '@/Components/KcPagination.vue';
import KcSalonCard from '@/Components/KcSalonCard.vue';
import { Heart } from 'lucide-vue-next';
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
 * Le serveur redirige vers la liste a jour : la carte disparait avec la
 * reponse. En cas d'echec, la modale se ferme et la liste reste celle de la
 * base.
 */
function retirer(id) {
    if (retraitEnCours.value !== null) {
        return;
    }

    retraitEnCours.value = id;

    router.delete(route('client.favoris.destroy', id), {
        preserveScroll: true,
        onFinish: () => {
            retraitEnCours.value = null;
            retraitEnAttente.value = null;
        },
    });
}

function confirmerRetrait() {
    if (!retraitEnAttente.value) {
        return;
    }

    retirer(retraitEnAttente.value.prestataire.id);
}
</script>

<template>
    <Head :title="t('pages.client.favoris.title')" />

    <AuthenticatedLayout>
        <template #header>
            <KcPageHeader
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

        <div>
            <div>
                <div v-if="favorisList.length" class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                    <KcSalonCard heading-tag="h2" v-for="favori in favorisList" :key="favori.id" :prestataire="favori.prestataire" bookable>
                        <template #footer>
                            <div class="mt-4 flex items-center justify-between gap-3 border-t border-kc-border pt-3">
                                <p class="text-sm text-kc-text-subtle">{{ t('pages.client.favoris.added_on', { date: favori.ajoute_le }) }}</p>
                                <KcButton
                                    variant="ghost"
                                    size="sm"
                                    class="relative -mr-2"
                                    :disabled="retraitEnCours === favori.id"
                                    :aria-label="t('pages.client.favoris.actions.remove_label')"
                                    @click="demanderRetrait(favori)"
                                >
                                    {{ t('pages.client.favoris.actions.remove') }}
                                </KcButton>
                            </div>
                        </template>
                    </KcSalonCard>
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
                    class="mt-8"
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
