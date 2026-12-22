<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KcBreadcrumb from '@/Components/KcBreadcrumb.vue';
import KcButton from '@/Components/KcButton.vue';
import KcFicheSalon from '@/Components/KcFicheSalon.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Heart } from 'lucide-vue-next';
import { t } from '@/utils/i18n';

const props = defineProps({
    prestataire: Object,
    est_favori: { type: Boolean, default: false },
});

const page = usePage();
const isClient = page.props.auth?.user?.role === 'client';
const isLoggedIn = Boolean(page.props.auth?.user);

// L'etat du favori est mis a jour localement apres l'appel : le serveur
// reste seul juge de l'etat reel (le props `est_favori` fait foi).
const favori = ref(props.est_favori);
const favoriEnCours = ref(false);

const breadcrumbItems = computed(() => [
    { label: t('pages.client.prestataire.breadcrumb.home'), href: route('home') },
    { label: t('pages.client.prestataire.breadcrumb.professionals'), href: route('client.recherche') },
    { label: props.prestataire?.nom ?? t('pages.client.prestataire.breadcrumb.fallback') },
]);

/**
 * Ajoute ou retire le professionnel des favoris du client connecte.
 *
 * L'etat local n'est inverse qu'apres le succes de l'appel : en cas
 * d'echec (session expirée, quota), l'interface reste fidele a la base.
 */
function basculerFavori() {
    if (favoriEnCours.value) {
        return;
    }

    favoriEnCours.value = true;

    // `onSuccess` n'est appele que si la reponse du serveur est un succes :
    // en cas d'erreur (404, 422, 500), l'etat local n'est pas inverse et
    // l'interface reste fidele a la base.
    const options = {
        preserveState: true,
        onSuccess: () => {
            favori.value = !favori.value;
        },
        onError: () => {
            favoriEnCours.value = false;
        },
        onFinish: () => {
            favoriEnCours.value = false;
        },
    };

    if (favori.value) {
        router.delete(route('client.favoris.destroy', props.prestataire.id), options);
    } else {
        router.post(route('client.favoris.store', props.prestataire.id), {}, options);
    }
}
</script>

<template>
    <Head :title="props.prestataire.nom" />

    <PublicLayout>
        <div class="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8 lg:pb-24 lg:pt-8">
            <KcBreadcrumb :items="breadcrumbItems" class="mb-6" />

            <KcFicheSalon :prestataire="props.prestataire" verified>
                <template v-if="isClient" #actions>
                    <KcButton
                        variant="outline"
                        :disabled="favoriEnCours"
                        :aria-pressed="favori"
                        @click="basculerFavori"
                    >
                        <Heart class="h-4 w-4" :class="favori ? 'fill-kc-danger text-kc-danger' : ''" aria-hidden="true" />
                        {{ favori ? t('pages.client.prestataire.actions.favorite_remove') : t('pages.client.prestataire.actions.favorite_add') }}
                    </KcButton>
                </template>

                <template #booking>
                    <KcButton
                        v-if="isClient"
                        variant="primary"
                        size="lg"
                        class="w-full"
                        :href="route('client.prestataire.reserver', props.prestataire.id)"
                    >
                        {{ t('pages.client.prestataire.actions.book') }}
                    </KcButton>
                    <KcButton v-else-if="!isLoggedIn" variant="primary" size="lg" class="w-full" :href="route('login')">
                        {{ t('pages.client.prestataire.actions.login') }}
                    </KcButton>
                    <p v-else class="text-sm leading-6 text-kc-text-muted">
                        {{ t('pages.client.prestataire.actions.client_only') }}
                    </p>
                </template>
            </KcFicheSalon>
        </div>
    </PublicLayout>
</template>
