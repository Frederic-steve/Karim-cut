<?php

namespace Tests\Feature;

use App\Models\PrestataireProfile;
use App\Models\User;
use App\Notifications\NouveauProfessionnelNotification;
use App\Notifications\PrestataireValidationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class NotificationInscriptionProfessionnelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Enregistre un nouveau compte professionnel.
     */
    private function inscrire(string $email, string $accountType = 'prestataire'): void
    {
        $this->post(route('register'), [
            'name' => 'Nouveau Salon',
            'email' => $email,
            'account_type' => $accountType,
            'type_professionnel' => $accountType === 'prestataire' ? 'coiffeuse' : null,
            'password' => 'password1234',
            'password_confirmation' => 'password1234',
        ])->assertRedirect(route('login'));
    }

    public function test_the_super_admin_is_notified_when_a_professional_registers(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->inscrire('nouveau@example.test');

        $this->assertDatabaseCount('notifications', 1);

        $notification = $superAdmin->fresh()->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('Nouveau professionnel à vérifier', $notification->data['title']);
        $this->assertStringContainsString('/super-admin/professionnels/', (string) $notification->data['url']);
    }

    public function test_a_client_registration_does_not_notify_the_super_admin(): void
    {
        User::factory()->create(['role' => 'super_admin']);

        $this->inscrire('client@example.test', 'client');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_the_super_admin_notification_is_also_sent_by_email(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        Notification::fake();

        $this->inscrire('e-mail@example.test');

        Notification::assertSentTo(
            $superAdmin,
            NouveauProfessionnelNotification::class,
            fn ($notification, $channels) => $channels === ['database', 'mail'],
        );
    }

    public function test_the_professional_is_notified_by_email_when_the_profile_is_validated(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $prestataire = User::factory()->create(['role' => 'prestataire']);
        PrestataireProfile::factory()->create([
            'user_id' => $prestataire->id,
            'statut_validation' => 'en_attente',
        ]);

        Notification::fake();

        $this->actingAs($superAdmin)
            ->patch(route('super-admin.professionnels.validation', $prestataire->id), [
                'statut_validation' => 'valide',
            ])
            ->assertRedirect();

        Notification::assertSentTo(
            $prestataire,
            PrestataireValidationNotification::class,
            fn ($notification, $channels) => $channels === ['database', 'mail'],
        );
    }

    public function test_a_broken_mail_transport_does_not_block_the_registration(): void
    {
        User::factory()->create(['role' => 'super_admin']);

        // Transport en panne : le canal `mail` echoue, le canal `database` non.
        Mail::extend('panne', fn () => new Mailer(new TransportEnPanne, app('events')));
        config([
            'mail.mailers.panne' => ['transport' => 'panne'],
            'mail.default' => 'panne',
        ]);

        Log::spy();

        $this->inscrire('panne@example.test');

        // L'inscription aboutit et la notification interne est bien creee.
        $this->assertDatabaseHas('users', ['email' => 'panne@example.test']);
        $this->assertDatabaseCount('notifications', 1);

        // Deux incidents sont journalises : l'e-mail de la notification
        // interne et l'e-mail de verification du compte.
        $messages = [];

        Log::shouldHaveReceived('warning')
            ->withArgs(function (...$arguments) use (&$messages) {
                $messages[] = (string) ($arguments[0] ?? '');

                return true;
            })
            ->twice();

        $this->assertContains('Notification KARIM-CUT non delivree', $messages);
        $this->assertContains('E-mail de verification non delivree', $messages);
    }
}

/**
 * Transport de test : toute tentative d'envoi echoue.
 */
class TransportEnPanne extends AbstractTransport
{
    protected function doSend(SentMessage $message): void
    {
        throw new TransportException('Serveur SMTP indisponible');
    }

    public function __toString(): string
    {
        return 'transport-en-panne';
    }
}
