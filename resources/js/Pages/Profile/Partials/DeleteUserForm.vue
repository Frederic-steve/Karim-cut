<script setup>
import Modal from '@/Components/Modal.vue';
import KcAlert from '@/Components/KcAlert.vue';
import KcButton from '@/Components/KcButton.vue';
import KcInput from '@/Components/KcInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import { LockKeyhole, TriangleAlert } from 'lucide-vue-next';

const confirmingUserDeletion = ref(false);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => document.getElementById('delete_password')?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => document.getElementById('delete_password')?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <p class="text-xs font-bold uppercase tracking-[0.19em] text-kc-accent">Zone sensible</p>
            <h2 class="mt-2 text-xl font-black leading-tight text-kc-text">Supprimer le compte</h2>
            <p class="mt-2 text-sm leading-6 text-kc-text-muted">Une fois votre compte supprimé, toutes vos ressources et vos données seront définitivement effacées. Avant cela, téléchargez les informations que vous souhaitez conserver.</p>
        </header>

        <KcAlert variant="error" title="Action irréversible">
            Cette suppression est définitive : vos rendez-vous, vos messages et votre profil seront perdus.
        </KcAlert>

        <KcButton variant="danger" @click="confirmUserDeletion">
            <TriangleAlert class="h-4 w-4" aria-hidden="true" />
            Supprimer mon compte
        </KcButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal" max-width="md">
            <template #header>
                <div class="flex items-start gap-3">
                    <TriangleAlert class="mt-0.5 h-4 w-4 shrink-0 text-kc-accent" aria-hidden="true" />
                    <h2 class="text-lg font-black leading-tight text-kc-text">
                        Voulez-vous vraiment supprimer votre compte ?
                    </h2>
                </div>
            </template>

            <div class="px-5 pb-6 sm:px-6">
                <p class="text-sm leading-6 text-kc-text-muted">
                    Une fois votre compte supprimé, toutes ses ressources et données seront définitivement effacées. Saisissez votre mot de passe pour confirmer la suppression définitive de votre compte.
                </p>

                <form class="mt-6" @submit.prevent="deleteUser">
                    <KcInput
                        id="delete_password"
                        v-model="form.password"
                        type="password"
                        name="password"
                        label="Mot de passe"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        :error="form.errors.password"
                    >
                        <template #icon>
                            <LockKeyhole class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-kc-text-faint" aria-hidden="true" />
                        </template>
                    </KcInput>
                    <div class="mt-6 flex flex-wrap justify-end gap-3">
                        <KcButton variant="outline" @click="closeModal">
                            Annuler
                        </KcButton>

                        <KcButton type="submit" variant="danger" :loading="form.processing">
                            {{ form.processing ? 'Suppression…' : 'Supprimer le compte' }}
                        </KcButton>
                    </div>
                </form>
            </div>
        </Modal>
    </section>
</template>
