<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Check, Clock3 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    plans: Array,
    current: Object,
    history: Array,
});

const form = useForm({
    offre: 'free',
    moyen_paiement: 'orange_money',
    reference_paiement: '',
});
const page = usePage();

const selectedPlan = computed(() => props.plans.find((plan) => plan.code === form.offre));
const hasPending = computed(() => props.current?.statut === 'en_attente');
const hasPaidActive = computed(() => props.current?.statut === 'actif' && props.current?.offre !== 'free');
const freeAlreadyActive = computed(() => props.current?.statut === 'actif' && props.current?.offre === 'free' && form.offre === 'free');
const cannotSubmit = computed(() => form.processing || hasPending.value || hasPaidActive.value || freeAlreadyActive.value);

function subscribe() {
    form.post(route('prestataire.abonnements.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('reference_paiement'),
    });
}
</script>

<template>
    <Head title="Abonnements professionnels" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-stone-900">Offres professionnelles</h2>
                <Link :href="route('prestataire.dashboard')" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:border-rose-300 hover:text-rose-800">Retour au tableau de bord</Link>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-10 px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <section class="flex flex-col justify-between gap-5 border-b border-stone-200 pb-7 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-rose-700">KARIM CUT PRO</p>
                    <h1 class="mt-2 text-3xl font-black tracking-tight text-stone-900">Choisissez votre formule</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-600">Des outils adaptés à la croissance de votre activité. Les formules payantes sont activées après vérification de la transaction.</p>
                </div>
                <div v-if="props.current" class="flex items-start gap-3 border-l-2 border-amber-400 pl-4 text-sm">
                    <Clock3 v-if="props.current.statut === 'en_attente'" class="mt-0.5 h-5 w-5 text-amber-700" aria-hidden="true" />
                    <BadgeCheck v-else class="mt-0.5 h-5 w-5 text-emerald-700" aria-hidden="true" />
                    <div>
                        <p class="font-bold text-stone-900">{{ props.current.nom }} · {{ props.current.statut_label }}</p>
                        <p class="mt-1 text-stone-600">{{ props.current.montant }}<span v-if="props.current.reference"> · Réf. {{ props.current.reference }}</span></p>
                    </div>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4" aria-label="Formules disponibles">
                <label
                    v-for="plan in props.plans"
                    :key="plan.code"
                    class="relative flex cursor-pointer flex-col border p-5 transition"
                    :class="form.offre === plan.code ? 'border-rose-500 bg-rose-50/40 ring-1 ring-rose-500' : 'border-stone-200 bg-white hover:border-stone-400'"
                >
                    <input v-model="form.offre" class="sr-only" type="radio" name="offre" :value="plan.code" />
                    <span v-if="form.offre === plan.code" class="absolute right-4 top-4 flex h-6 w-6 items-center justify-center rounded-full bg-rose-600 text-white"><Check class="h-4 w-4" aria-hidden="true" /></span>
                    <span class="text-xs font-bold uppercase tracking-[0.16em] text-stone-500">{{ plan.nom }}</span>
                    <span class="mt-5 text-2xl font-black text-stone-900">{{ plan.prix_formate }}</span>
                    <span class="mt-1 text-xs text-stone-500">{{ plan.periode }}</span>
                    <ul class="mt-6 space-y-3 border-t border-stone-200 pt-5 text-sm text-stone-700">
                        <li v-for="benefit in plan.avantages" :key="benefit" class="flex gap-2">
                            <Check class="mt-0.5 h-4 w-4 shrink-0 text-emerald-700" aria-hidden="true" />
                            <span>{{ benefit }}</span>
                        </li>
                    </ul>
                </label>
            </section>

            <section class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <form class="max-w-2xl space-y-5" @submit.prevent="subscribe">
                    <div>
                        <h2 class="text-lg font-bold text-stone-900">{{ selectedPlan?.prix ? 'Informations de paiement' : 'Activer l’offre Free' }}</h2>
                        <p class="mt-1 text-sm text-stone-600">{{ selectedPlan?.prix ? 'Effectuez votre paiement via votre opérateur, puis indiquez la référence de transaction.' : 'L’offre gratuite est activée immédiatement.' }}</p>
                    </div>

                    <template v-if="selectedPlan?.prix">
                        <div>
                            <label for="moyen_paiement" class="block text-sm font-semibold text-stone-800">Moyen de paiement</label>
                            <select id="moyen_paiement" v-model="form.moyen_paiement" class="mt-2 block w-full rounded-lg border-stone-300 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <option value="orange_money">Orange Money</option>
                                <option value="mtn_momo">MTN MoMo</option>
                                <option value="virement">Virement bancaire</option>
                            </select>
                            <p v-if="form.errors.moyen_paiement" class="mt-1 text-sm text-rose-700">{{ form.errors.moyen_paiement }}</p>
                        </div>
                        <div>
                            <label for="reference_paiement" class="block text-sm font-semibold text-stone-800">Référence de transaction</label>
                            <input id="reference_paiement" v-model="form.reference_paiement" required maxlength="120" autocomplete="off" class="mt-2 block w-full rounded-lg border-stone-300 text-sm focus:border-rose-500 focus:ring-rose-500" placeholder="Référence fournie après paiement" />
                            <p v-if="form.errors.reference_paiement" class="mt-1 text-sm text-rose-700">{{ form.errors.reference_paiement }}</p>
                        </div>
                    </template>

                    <p v-if="form.errors.offre" class="text-sm font-medium text-rose-700" role="alert">{{ form.errors.offre }}</p>
                    <button type="submit" :disabled="cannotSubmit" class="inline-flex min-h-11 items-center justify-center bg-stone-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-stone-700 disabled:cursor-not-allowed disabled:opacity-50">
                        {{ form.processing ? 'Envoi…' : selectedPlan?.prix ? `Demander ${selectedPlan.nom}` : 'Activer Free' }}
                    </button>
                </form>

                <aside class="self-start border-l-2 border-amber-400 bg-amber-50/70 p-5 text-sm leading-6 text-stone-700">
                    <h2 class="font-bold text-stone-900">Validation sécurisée</h2>
                    <p class="mt-2">Votre offre payante reste en attente tant que l’équipe KARIM CUT n’a pas vérifié la référence et confirmé la réception des fonds.</p>
                    <p class="mt-3 text-xs text-stone-600">Ne partagez jamais votre code PIN Mobile Money.</p>
                </aside>
            </section>

            <section v-if="props.history.length" class="border-t border-stone-200 pt-8">
                <h2 class="text-lg font-bold text-stone-900">Historique des offres</h2>
                <div class="mt-4 divide-y divide-stone-200">
                    <div v-for="item in props.history" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-4 text-sm">
                        <div><span class="font-semibold text-stone-900">{{ item.nom }}</span><span class="ml-3 text-stone-500">{{ item.created_at }}</span></div>
                        <div class="flex items-center gap-4"><span class="font-medium text-stone-800">{{ item.montant }}</span><span class="text-stone-600">{{ item.statut_label }}</span></div>
                    </div>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
