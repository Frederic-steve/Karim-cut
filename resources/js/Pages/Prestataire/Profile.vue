<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Camera, ImagePlus, MapPin, Save, Store, Trash2, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({ profile: Object });
const page = usePage();
const form = useForm({
    nom_salon: props.profile.nom_salon ?? '',
    type_professionnel: props.profile.type_professionnel ?? '',
    bio: props.profile.bio ?? '',
    telephone_salon: props.profile.telephone_salon ?? '',
    ville: props.profile.ville ?? '',
    quartier: props.profile.quartier ?? '',
    adresse_salon: props.profile.adresse_salon ?? '',
    accepte_domicile: Boolean(props.profile.accepte_domicile),
    photo_vitrine: null,
    supprimer_photo_vitrine: false,
    photos: [],
    supprimer_photos: [],
});

const visiblePhotos = computed(() => props.profile.photos.filter((photo) => !form.supprimer_photos.includes(photo.path)));
const galleryRemaining = computed(() => Math.max(0, 8 - visiblePhotos.value.length - form.photos.length));

function choosePhotos(event) {
    form.photos = [...(event.target.files ?? [])];
}

function removePhoto(path) {
    if (!form.supprimer_photos.includes(path)) form.supprimer_photos.push(path);
}

function undoRemovePhoto(path) {
    form.supprimer_photos = form.supprimer_photos.filter((item) => item !== path);
}

function saveProfile() {
    form.patch(route('prestataire.profil.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Fiche de mon salon" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3"><Store class="h-5 w-5 text-rose-700" aria-hidden="true" /><h2 class="text-xl font-semibold leading-tight text-stone-900">Fiche de mon salon</h2></div>
                <Link :href="route('client.prestataire.show', page.props.auth.user.id)" target="_blank" class="text-sm font-semibold text-stone-600 underline underline-offset-4 hover:text-rose-700">Voir le profil public</Link>
            </div>
        </template>

        <div class="mx-auto max-w-5xl space-y-8 px-4 py-8 sm:px-6 lg:px-8">
            <p v-if="page.props.flash?.success" role="status" class="border-l-2 border-emerald-600 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ page.props.flash.success }}</p>
            <div class="border-l-2 border-amber-400 bg-amber-50/70 px-4 py-3 text-sm leading-6 text-stone-700">
                <p class="font-semibold text-stone-900">{{ props.profile.statut_validation === 'valide' ? 'Votre fiche est publiée.' : 'Votre fiche est en attente de validation.' }}</p>
                <p class="mt-1">Complétez les informations et ajoutez des photos nettes de votre salon pour aider les clients à vous choisir.</p>
            </div>

            <form class="space-y-9" enctype="multipart/form-data" @submit.prevent="saveProfile">
                <section class="border-y border-stone-200 bg-white">
                    <div class="border-b border-stone-200 px-5 py-4"><h3 class="font-bold text-stone-900">Identification du salon</h3><p class="mt-1 text-sm text-stone-500">Nom, spécialité et coordonnées professionnelles.</p></div>
                    <div class="grid gap-5 p-5 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-stone-700">Nom du salon / professionnel
                            <input v-model="form.nom_salon" required maxlength="160" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                            <span v-if="form.errors.nom_salon" class="mt-1 block text-sm text-rose-700">{{ form.errors.nom_salon }}</span>
                        </label>
                        <label class="block text-sm font-semibold text-stone-700">Spécialité
                            <select v-model="form.type_professionnel" required class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500">
                                <option value="" disabled>Choisir un métier</option>
                                <option value="coiffeur">Coiffeur</option><option value="coiffeuse">Coiffeuse</option><option value="barbier">Barbier</option><option value="salon_beaute">Salon / beauté</option>
                            </select>
                            <span v-if="form.errors.type_professionnel" class="mt-1 block text-sm text-rose-700">{{ form.errors.type_professionnel }}</span>
                        </label>
                        <label class="block text-sm font-semibold text-stone-700">Téléphone professionnel
                            <input v-model="form.telephone_salon" type="tel" maxlength="30" autocomplete="tel" placeholder="+237 6XX XXX XXX" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                            <span v-if="form.errors.telephone_salon" class="mt-1 block text-sm text-rose-700">{{ form.errors.telephone_salon }}</span>
                        </label>
                        <label class="flex items-start gap-3 self-end pb-2 text-sm text-stone-700">
                            <input v-model="form.accepte_domicile" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-stone-300 text-rose-700 focus:ring-rose-600" />
                            <span>J’accepte les rendez-vous à domicile</span>
                        </label>
                        <label class="block text-sm font-semibold text-stone-700 sm:col-span-2">Présentation
                            <textarea v-model="form.bio" rows="4" maxlength="2000" placeholder="Présentez votre expérience, votre équipe et votre approche…" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500"></textarea>
                            <span v-if="form.errors.bio" class="mt-1 block text-sm text-rose-700">{{ form.errors.bio }}</span>
                        </label>
                    </div>
                </section>

                <section class="border-y border-stone-200 bg-white">
                    <div class="flex items-start gap-3 border-b border-stone-200 px-5 py-4"><MapPin class="mt-0.5 h-4 w-4 text-rose-700" aria-hidden="true" /><div><h3 class="font-bold text-stone-900">Localisation du salon</h3><p class="mt-1 text-sm text-stone-500">Ces informations aideront les clients à trouver votre établissement.</p></div></div>
                    <div class="grid gap-5 p-5 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-stone-700">Ville
                            <input v-model="form.ville" required maxlength="100" placeholder="Douala" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                            <span v-if="form.errors.ville" class="mt-1 block text-sm text-rose-700">{{ form.errors.ville }}</span>
                        </label>
                        <label class="block text-sm font-semibold text-stone-700">Quartier
                            <input v-model="form.quartier" maxlength="100" placeholder="Bonamoussadi" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500" />
                            <span v-if="form.errors.quartier" class="mt-1 block text-sm text-rose-700">{{ form.errors.quartier }}</span>
                        </label>
                        <label class="block text-sm font-semibold text-stone-700 sm:col-span-2">Adresse et repère
                            <textarea v-model="form.adresse_salon" rows="2" maxlength="255" placeholder="Rue, immeuble, en face de…" class="mt-2 block w-full rounded-lg border-stone-300 text-sm font-normal focus:border-rose-500 focus:ring-rose-500"></textarea>
                            <span v-if="form.errors.adresse_salon" class="mt-1 block text-sm text-rose-700">{{ form.errors.adresse_salon }}</span>
                        </label>
                    </div>
                </section>

                <section class="border-y border-stone-200 bg-white">
                    <div class="flex items-start gap-3 border-b border-stone-200 px-5 py-4"><Camera class="mt-0.5 h-4 w-4 text-rose-700" aria-hidden="true" /><div><h3 class="font-bold text-stone-900">Photos du salon</h3><p class="mt-1 text-sm text-stone-500">JPEG, PNG ou WebP · 5 Mo maximum par image · 8 photos dans la galerie.</p></div></div>
                    <div class="space-y-6 p-5">
                        <div class="grid gap-5 sm:grid-cols-[12rem_1fr] sm:items-center">
                            <div class="aspect-[4/3] overflow-hidden bg-stone-100">
                                <img v-if="form.photo_vitrine instanceof File" :src="URL.createObjectURL(form.photo_vitrine)" alt="Aperçu de la couverture" class="h-full w-full object-cover" />
                                <img v-else-if="props.profile.photo_vitrine && !form.supprimer_photo_vitrine" :src="props.profile.photo_vitrine" alt="Photo de couverture du salon" class="h-full w-full object-cover" />
                                <div v-else class="flex h-full items-center justify-center text-stone-400"><Store class="h-8 w-8" aria-hidden="true" /></div>
                            </div>
                            <div>
                                <label for="photo_vitrine" class="block text-sm font-semibold text-stone-800">Photo principale du salon</label>
                                <input id="photo_vitrine" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-md file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-stone-700 hover:file:bg-stone-200" @change="form.photo_vitrine = $event.target.files?.[0] ?? null; form.supprimer_photo_vitrine = false" />
                                <button v-if="props.profile.photo_vitrine && !form.supprimer_photo_vitrine" type="button" class="mt-3 text-xs font-semibold text-rose-700 underline underline-offset-4" @click="form.supprimer_photo_vitrine = true; form.photo_vitrine = null">Retirer la photo principale</button>
                                <button v-else-if="form.supprimer_photo_vitrine" type="button" class="mt-3 text-xs font-semibold text-stone-600 underline underline-offset-4" @click="form.supprimer_photo_vitrine = false">Annuler le retrait</button>
                                <p v-if="form.errors.photo_vitrine" class="mt-2 text-sm text-rose-700">{{ form.errors.photo_vitrine }}</p>
                            </div>
                        </div>

                        <div class="border-t border-stone-200 pt-5">
                            <div class="flex flex-wrap items-center justify-between gap-3"><div><h4 class="text-sm font-bold text-stone-900">Galerie</h4><p class="mt-1 text-xs text-stone-500">{{ visiblePhotos.length }} photo(s) enregistrée(s) · {{ galleryRemaining }} emplacement(s) libre(s)</p></div><ImagePlus class="h-5 w-5 text-rose-700" aria-hidden="true" /></div>
                            <div v-if="visiblePhotos.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <figure v-for="photo in visiblePhotos" :key="photo.path" class="group relative aspect-square overflow-hidden bg-stone-100">
                                    <img :src="photo.url" alt="Photo du salon" class="h-full w-full object-cover" />
                                    <button type="button" :aria-label="'Retirer une photo de la galerie'" title="Retirer cette photo" class="absolute right-2 top-2 rounded-md bg-white/90 p-2 text-stone-700 shadow hover:text-rose-700" @click="removePhoto(photo.path)"><Trash2 class="h-4 w-4" aria-hidden="true" /></button>
                                </figure>
                            </div>
                            <div v-if="form.supprimer_photos.length" class="mt-3 flex flex-wrap gap-2">
                                <button v-for="path in form.supprimer_photos" :key="path" type="button" class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-800" @click="undoRemovePhoto(path)">Photo marquée pour suppression <X class="h-3 w-3" aria-hidden="true" /></button>
                            </div>
                            <label for="photos" class="mt-4 block text-sm font-semibold text-stone-800">Ajouter des photos
                                <input id="photos" type="file" accept="image/jpeg,image/png,image/webp" multiple :disabled="galleryRemaining === 0" class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-md file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-stone-700 hover:file:bg-stone-200 disabled:opacity-50" @change="choosePhotos" />
                            </label>
                            <p v-if="form.photos.length" class="mt-2 text-xs text-stone-500">{{ form.photos.map((photo) => photo.name).join(' · ') }}</p>
                            <p v-if="form.errors.photos" class="mt-2 text-sm text-rose-700">{{ form.errors.photos }}</p>
                            <p v-for="(photo, index) in form.photos" :key="`${photo.name}-${index}`" class="mt-1 text-xs text-rose-700">{{ form.errors[`photos.${index}`] }}</p>
                        </div>
                    </div>
                </section>

                <div class="flex flex-col-reverse justify-between gap-4 sm:flex-row sm:items-center">
                    <p class="text-xs text-stone-500">En enregistrant, votre fiche publique sera mise à jour.</p>
                    <button type="submit" :disabled="form.processing" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-stone-900 px-5 py-3 text-sm font-semibold text-white hover:bg-stone-700 disabled:cursor-not-allowed disabled:opacity-50"><Save class="h-4 w-4" aria-hidden="true" />{{ form.processing ? 'Enregistrement…' : 'Enregistrer la fiche' }}</button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
