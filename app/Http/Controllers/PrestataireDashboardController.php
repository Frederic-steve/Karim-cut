<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Disponibilite;
use App\Models\Service;
use App\Models\User;
use App\Notifications\ReservationStatusNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class PrestataireDashboardController extends Controller
{
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $paidStatuses = ['payé', 'paye', 'paid'];
        $upcoming = $user->commandesPrestataire()
            ->with('client')
            ->whereIn('statut', ['en_attente', 'confirmee'])
            ->where('date_rendez_vous', '>=', now())
            ->orderBy('date_rendez_vous')
            ->limit(5)
            ->get();

        return Inertia::render('Prestataire/Dashboard', [
            'stats' => [
                ['label' => 'Rendez-vous à venir', 'value' => (string) $upcoming->count(), 'trend' => 'Confirmés et en attente'],
                ['label' => 'Prestations', 'value' => (string) $user->services()->count(), 'trend' => 'Dans votre catalogue'],
                ['label' => 'Demandes en attente', 'value' => (string) $user->commandesPrestataire()->where('statut', 'en_attente')->count(), 'trend' => 'À traiter'],
                ['label' => 'Revenus nets encaissés', 'value' => CurrencyFormatter::format($user->paiementsRecus()->whereIn('statut', $paidStatuses)->sum('montant_net')), 'trend' => 'Paiements réglés'],
            ],
            'upcoming' => $upcoming->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client supprimé',
                'service' => $commande->nom_service,
                'heure' => $commande->date_rendez_vous?->format('d/m H:i'),
                'statut' => $commande->statut === 'confirmee' ? 'Confirmé' : 'En attente',
            ])->all(),
            'services' => $user->services()->latest()->limit(5)->get()->map(fn (Service $service) => [
                'nom' => $service->nom_service,
                'prix' => CurrencyFormatter::format($service->prix),
                'type' => $service->type_service === 'domicile' ? 'À domicile' : 'Au salon',
            ])->all(),
        ]);
    }

    public function planning(): Response
    {
        /** @var User $user */
        $user = Auth::user();
        $stored = $user->disponibilites()->get()->keyBy('jour_semaine');
        $weekdays = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

        return Inertia::render('Prestataire/Planning', [
            'days' => collect($weekdays)->map(fn (string $label, int $number) => [
                'numero' => $number,
                'jour' => $label,
                'ouvert' => (bool) ($stored->get($number)?->ouvert ?? false),
                'heure_debut' => $stored->get($number)?->heure_debut ? substr($stored->get($number)->heure_debut, 0, 5) : '',
                'heure_fin' => $stored->get($number)?->heure_fin ? substr($stored->get($number)->heure_fin, 0, 5) : '',
            ])->values()->all(),
        ]);
    }

    public function updatePlanning(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $validator = Validator::make($request->all(), [
            'horaires' => ['required', 'array', 'size:7'],
            'horaires.*.numero' => ['required', 'integer', 'between:1,7', 'distinct'],
            'horaires.*.ouvert' => ['required', 'boolean'],
            'horaires.*.heure_debut' => ['nullable', 'date_format:H:i'],
            'horaires.*.heure_fin' => ['nullable', 'date_format:H:i'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            foreach ($request->input('horaires', []) as $index => $schedule) {
                if (! filter_var($schedule['ouvert'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    continue;
                }
                if (empty($schedule['heure_debut']) || empty($schedule['heure_fin'])) {
                    $validator->errors()->add("horaires.{$index}.heure_debut", 'Indiquez les heures d’ouverture et de fermeture.');
                } elseif ($schedule['heure_fin'] <= $schedule['heure_debut']) {
                    $validator->errors()->add("horaires.{$index}.heure_fin", 'L’heure de fermeture doit être après l’ouverture.');
                }
            }
        });

        $validated = $validator->validate();
        DB::transaction(function () use ($user, $validated): void {
            foreach ($validated['horaires'] as $schedule) {
                $open = (bool) $schedule['ouvert'];
                $user->disponibilites()->updateOrCreate(
                    ['jour_semaine' => $schedule['numero']],
                    [
                        'ouvert' => $open,
                        'heure_debut' => $open ? $schedule['heure_debut'] : null,
                        'heure_fin' => $open ? $schedule['heure_fin'] : null,
                    ],
                );
            }
        });

        return back()->with('success', 'Vos horaires ont été enregistrés.');
    }

    public function services(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('Prestataire/Services', [
            'services' => $user->services()->latest()->get()->map(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
                'description' => $service->description,
                'duree' => $service->duree_minutes,
                'prix' => (int) round((float) $service->prix),
                'prix_formate' => CurrencyFormatter::format($service->prix),
                'type' => $service->type_service,
            ])->all(),
            'accepteDomicile' => (bool) $user->prestataireProfile?->accepte_domicile,
        ]);
    }

    public function storeService(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->services()->create($this->validateService($request));

        return back()->with('success', 'La prestation a été ajoutée.');
    }

    public function updateService(Request $request, Service $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $service = $user->services()->findOrFail($service->id);
        $service->update($this->validateService($request));

        return back()->with('success', 'La prestation a été mise à jour.');
    }

    public function destroyService(Service $service): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $user->services()->findOrFail($service->id)->delete();

        return back()->with('success', 'La prestation a été supprimée.');
    }

    private function validateService(Request $request): array
    {
        $validated = $request->validate([
            'nom_service' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'prix' => ['required', 'integer', 'min:1', 'max:100000000'],
            'duree_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'type_service' => ['required', Rule::in(['salon', 'domicile'])],
        ]);

        if ($validated['type_service'] === 'domicile' && ! Auth::user()->prestataireProfile?->accepte_domicile) {
            throw ValidationException::withMessages([
                'type_service' => 'Activez d’abord les prestations à domicile dans votre profil.',
            ]);
        }

        return $validated;
    }

    public function commandes(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('Prestataire/Commandes', [
            'commandes' => $user->commandesPrestataire()->with('client')->latest()->get()->map(fn (Commande $commande) => [
                'id' => $commande->id,
                'client' => $commande->client?->name ?? 'Client supprimé',
                'service' => $commande->nom_service,
                'lieu' => $commande->lieu_prestation ?? 'salon',
                'adresse' => $commande->adresse_rendez_vous,
                'date' => $commande->date_rendez_vous?->format('d/m/Y H:i'),
                'montant' => CurrencyFormatter::format($commande->montant_total),
                'statut' => $commande->statut,
                'modifiable' => $commande->statut === 'en_attente',
            ])->all(),
        ]);
    }

    public function updateCommande(Request $request, Commande $commande): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $commande = $user->commandesPrestataire()->findOrFail($commande->id);

        // Seul le professionnel concerne peut statuer sur la demande.
        $this->authorize('update', $commande);

        $validated = $request->validate([
            'statut' => ['required', Rule::in(['confirmee', 'annulee'])],
        ]);

        // Une demande deja traitee (ou annulee) ne change plus de statut.
        abort_unless($commande->statut === 'en_attente', 409);
        abort_unless($commande->transitionAutorisee($validated['statut']), 409);

        $commande->update(['statut' => $validated['statut']]);

        // Le client est prévenu de la décision (notification en base, visible
        // dans la cloche de la barre supérieure).
        $commande->client?->notify(new ReservationStatusNotification(
            statut: $validated['statut'],
            service: (string) $commande->nom_service,
            date: Libelle::dateHeure($commande->date_rendez_vous),
            url: route('client.commandes'),
        ));

        return back()->with('success', $validated['statut'] === 'confirmee'
            ? 'La réservation est confirmée.'
            : 'La réservation a été refusée.');
    }
}
