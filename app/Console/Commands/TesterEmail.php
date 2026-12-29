<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Diagnostic de l'envoi des e-mails : envoie un message de test et affiche
 * le reglage utilise, sans jamais afficher d'identifiant ni de mot de passe.
 */
class TesterEmail extends Command
{
    protected $signature = 'karimcut:tester-email {adresse : Adresse qui recevra le message de test}';

    protected $description = 'Envoie un e-mail de test pour verifier la configuration d envoi';

    public function handle(): int
    {
        $adresse = (string) $this->argument('adresse');

        if (! filter_var($adresse, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $this->line("Mode d envoi : {$mailer}");

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn('Avec ce mode, aucun e-mail ne part : il est ecrit dans storage/logs/laravel.log.');
            $this->warn('Configurez MAIL_MAILER=smtp et les reglages MAIL_* du fichier .env, puis relancez.');
        } else {
            $this->line('Serveur : '.config("mail.mailers.{$mailer}.host").':'.config("mail.mailers.{$mailer}.port"));
        }

        try {
            Mail::raw('Ceci est un message de test envoye par KARIM CUT. La configuration d envoi fonctionne.', function ($message) use ($adresse): void {
                $message->to($adresse)->subject('KARIM CUT : e-mail de test');
            });
        } catch (Throwable $exception) {
            $this->error('Echec de l envoi : '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info($mailer === 'log' || $mailer === 'array'
            ? 'Message ecrit dans le journal (aucun envoi reel).'
            : "Message remis au serveur d envoi pour {$adresse}. Verifiez la boite de reception et les indesirables.");

        return self::SUCCESS;
    }
}
