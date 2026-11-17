<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Outil de developpement local : marque comme verifiee l adresse e-mail d un
 * compte, afin de lever l impasse "verifiez votre e-mail" quand aucun serveur
 * SMTP n est configure (MAIL_MAILER=log).
 *
 * Refuse de s executer hors environnement local : aucun usage en production.
 */
class VerifyUserEmail extends Command
{
    protected $signature = 'karimcut:verifier-email {email : Adresse e-mail du compte}';

    protected $description = 'Marque comme verifiee l adresse e-mail d un compte (outil de developpement local)';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Cette commande est reservee a l environnement local.');

            return self::FAILURE;
        }

        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("Aucun compte avec l adresse {$email}.");

            return self::FAILURE;
        }

        if ($user->hasVerifiedEmail()) {
            $this->info('Cette adresse e-mail est deja verifiee.');

            return self::SUCCESS;
        }

        $user->markEmailAsVerified();

        $this->info("Adresse e-mail verifiee pour le compte (id {$user->id}).");

        return self::SUCCESS;
    }
}
