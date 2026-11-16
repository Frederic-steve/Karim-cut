<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    reviewableCommandes: Array,
    reviews: Array,
});
</script>

<template>
    <Head title="Mes avis" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Mes avis et évaluations</h2>
                <Link :href="route('client.dashboard')" class="rounded-full border border-stone-300 px-3 py-1.5 text-sm font-medium text-stone-700">Retour</Link>
            </div>
        </template>

        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-2">
                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">À évaluer</h3>
                    <div v-if="props.reviewableCommandes && props.reviewableCommandes.length" class="mt-5 space-y-4">
                        <div v-for="commande in props.reviewableCommandes" :key="commande.id" class="rounded-2xl border border-stone-200 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-stone-900">{{ commande.prestataire }}</p>
                                    <p class="text-sm text-stone-500">{{ commande.service }} • {{ commande.date }}</p>
                                </div>
                            </div>

                            <form v-if="commande.can_review" :action="route('client.commandes.avis.store', commande.id)" method="post" class="mt-4 space-y-3">
                                <input type="hidden" name="_token" :value="$page.props.csrf ?? ''" />
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-stone-700">Note</label>
                                    <select name="note" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-700">
                                        <option value="5">5 / 5</option>
                                        <option value="4">4 / 5</option>
                                        <option value="3">3 / 5</option>
                                        <option value="2">2 / 5</option>
                                        <option value="1">1 / 5</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-2 block text-sm font-medium text-stone-700">Commentaire</label>
                                    <textarea name="commentaire" rows="3" class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-700" placeholder="Décrivez votre expérience..."></textarea>
                                </div>
                                <button type="submit" class="w-full rounded-2xl bg-stone-900 px-4 py-3 text-sm font-semibold text-white">Publier l'avis</button>
                            </form>
                            <p v-else class="mt-3 text-sm text-emerald-600">Avis déjà publié pour cette réservation.</p>
                        </div>
                    </div>
                    <p v-else class="mt-5 text-sm text-stone-500">Aucune prestation terminée à évaluer pour le moment.</p>
                </div>

                <div class="rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-stone-900">Historique de mes avis</h3>
                    <div v-if="props.reviews && props.reviews.length" class="mt-5 space-y-4">
                        <div v-for="review in props.reviews" :key="review.id" class="rounded-2xl border border-stone-200 p-4">
                            <div class="flex items-center justify-between">
                                <p class="font-semibold text-stone-900">{{ review.prestataire }}</p>
                                <span class="text-sm font-bold text-amber-500">★ {{ review.note }}/5</span>
                            </div>
                            <p class="mt-2 text-sm text-stone-600">{{ review.commentaire || 'Sans commentaire.' }}</p>
                            <p class="mt-2 text-xs text-stone-500">{{ review.date }}</p>
                        </div>
                    </div>
                    <p v-else class="mt-5 text-sm text-stone-500">Vous n’avez pas encore laissé d’avis.</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
