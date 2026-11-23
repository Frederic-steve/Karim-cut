<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\NouveauProfessionnelNotification;
use App\Support\Libelle;
use App\Support\Notificateur;
use Illuminate\Auth\Events\Registered;

/**
 * Prevenit les super administrateurs a chaque creation de compte professionnel.
 *
 * L'evenement `Registered` est emis par le controleur d'inscription : ce
 * listener est donc le point d'accroche unique, quel que soit le chemin de
 * creation du compte.
 */
class NotifierSuperAdmins
{
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->role !== 'prestataire') {
            return;
        }

        $profile = $user->prestataireProfile;

        $notification = new NouveauProfessionnelNotification(
            professionnelNom: $profile?->nom_salon ?: $user->name,
            professionnelEmail: (string) $user->email,
            metier: Libelle::typeProfessionnel($profile?->type_professionnel),
            ville: $profile?->ville ?: $user->adresse,
            professionnelId: (int) $user->id,
        );

        User::query()
            ->where('role', 'super_admin')
            ->where('actif', true)
            ->each(fn (User $admin) => Notificateur::envoyer($admin, $notification));
    }
}
