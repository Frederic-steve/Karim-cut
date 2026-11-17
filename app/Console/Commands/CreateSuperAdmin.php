<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Creation (ou promotion) d'un compte super administrateur.
 *
 * L'inscription publique de KARIM-CUT n'accepte que les roles « client » et
 * « prestataire » : le role « super_admin » se reserve donc a une creation
 * volontaire depuis la console serveur.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'karimcut:creer-super-admin
                            {email : Adresse e-mail du compte super administrateur}
                            {--name= : Nom affiche du compte}
                            {--password= : Mot de passe (sinon il est demande de facon masquee)}';

    protected $description = 'Cree ou promeut un compte super administrateur KARIM-CUT';

    public function handle(): int
    {
        $email = str((string) $this->argument('email'))->trim()->lower()->toString();

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Adresse e-mail invalide : {$email}");

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: '');

        if ($password === '') {
            $password = (string) secret('Mot de passe du super administrateur');
        }

        if (strlen($password) < 8) {
            $this->error('Le mot de passe doit contenir au moins 8 caracteres.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'role' => 'super_admin',
                'actif' => true,
                'password' => Hash::make($password),
            ])->save();

            $this->info("Compte existant promu en super administrateur : {$email}");
        } else {
            $user = User::forceCreate([
                'name' => (string) ($this->option('name') ?: 'Super Administrateur'),
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'super_admin',
                'actif' => true,
            ]);

            $this->info("Super administrateur cree : {$email}");
        }

        // L'adresse est marquee comme verifiee : le compte doit pouvoir
        // atteindre les espaces admin sans dependre du service d'e-mail.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $this->line('Connexion sur /login avec cette adresse : '.$user->email);

        return self::SUCCESS;
    }
}
