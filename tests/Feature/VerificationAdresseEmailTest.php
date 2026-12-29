<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerificationAdresseEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * Transport de test : tout envoi echoue.
 */
class TransportVerificationEnPanne extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        throw new TransportException('Serveur SMTP indisponible');
    }

    public function __toString(): string
    {
        return 'transport-verification-en-panne';
    }
}

/**
 * Verification de l'adresse e-mail : envoi, renvoi, confirmation, changement.
 */
class VerificationAdresseEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_inscription_envoie_l_e_mail_de_verification_de_la_marque(): void
    {
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Client Test',
            'email' => 'client@example.test',
            'account_type' => 'client',
            'password' => 'password1234',
            'password_confirmation' => 'password1234',
        ])->assertRedirect(route('login'));

        Notification::assertSentTo(User::where('email', 'client@example.test')->sole(), VerificationAdresseEmail::class);
    }

    public function test_l_e_mail_est_redige_en_francais_avec_le_lien_signe(): void
    {
        $user = User::factory()->unverified()->create();

        $message = (new VerificationAdresseEmail)->toMail($user);

        $this->assertSame('Confirmez votre adresse e-mail — KARIM CUT', $message->subject);
        $this->assertSame('Confirmer mon adresse', $message->actionText);
        $this->assertStringContainsString('/verify-email/'.$user->id.'/', $message->actionUrl);
        $this->assertStringContainsString('signature=', $message->actionUrl);
        $this->assertStringContainsString('60 minutes', implode(' ', $message->outroLines));
    }

    public function test_l_e_mail_suit_la_langue_anglaise(): void
    {
        $user = User::factory()->unverified()->create();
        app()->setLocale('en');

        $message = (new VerificationAdresseEmail)->toMail($user);

        $this->assertSame('Confirm your email address — KARIM CUT', $message->subject);
    }

    public function test_le_renvoi_reussi_l_annonce(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHas('status', 'verification-link-sent')
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($user, VerificationAdresseEmail::class);
    }

    public function test_un_echec_d_envoi_est_signale_au_lieu_d_annoncer_un_envoi(): void
    {
        Mail::extend('panne', fn () => new Mailer(new TransportVerificationEnPanne, app('events')));
        config(['mail.mailers.panne' => ['transport' => 'panne'], 'mail.default' => 'panne']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('status');
    }

    public function test_la_page_de_verification_montre_l_adresse(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'moi@example.test']);

        $this->actingAs($user)->get(route('verification.notice'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/VerifyEmail')
                ->where('email', 'moi@example.test')
                ->where('expireMinutes', 60)
                // Hors environnement local, aucun diagnostic n'est expose.
                ->where('mailerSansEnvoi', null));
    }

    public function test_le_lien_confirme_l_adresse_et_le_dit(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_un_lien_expire_est_refuse(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_changer_d_adresse_renvoie_un_lien(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => 'nouvelle@example.test',
        ])->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user->fresh(), VerificationAdresseEmail::class);
    }

    public function test_la_commande_de_test_signale_le_mode_journal(): void
    {
        config(['mail.default' => 'log']);

        $this->artisan('karimcut:tester-email', ['adresse' => 'test@example.test'])
            ->expectsOutputToContain('aucun e-mail ne part')
            ->assertSuccessful();

        $this->artisan('karimcut:tester-email', ['adresse' => 'pas-une-adresse'])->assertFailed();
    }
}
