<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\User;
use App\Support\CurrencyFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClientDashboardController extends Controller
{
    public function index(): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $commandes = Commande::where('client_id', $user->id)
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->take(4)
            ->get();

        $prestataires = User::where('role', 'prestataire')
            ->whereHas('prestataireProfile', fn ($query) => $query->where('statut_validation', 'valide'))
            ->with(['prestataireProfile', 'services'])
            ->latest()
            ->take(6)
            ->get();

        $notifications = $user->notifications()->latest()->take(3)->get()->map(function ($notification) {
            $data = $notification->data ?? [];

            return [
                'id' => $notification->id,
                'title' => $data['title'] ?? 'Notification',
                'message' => $data['message'] ?? '',
                'type' => $data['type'] ?? 'info',
                'created_at' => $notification->created_at?->format('d M Y H:i'),
            ];
        })->all();

        return Inertia::render('Client/Dashboard', [
            'stats' => [
                ['label' => 'Réservations', 'value' => (string) $commandes->count()],
                ['label' => 'Prestataires favoris', 'value' => '08'],
                ['label' => 'Notifications', 'value' => (string) count($notifications)],
            ],
            'commandes' => $commandes->map(function ($commande) {
                return [
                    'id' => $commande->id,
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire',
                    'service' => $commande->nom_service ?? 'Service',
                    'date' => $commande->date_rendez_vous?->format('d M Y H:i') ?? 'À planifier',
                    'statut' => $commande->statut,
                    'montant' => CurrencyFormatter::format($commande->montant_total),
                ];
            })->all(),
            'prestataires' => $prestataires->map(function ($prestataire) {
                return [
                    'id' => $prestataire->id,
                    'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                    'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                    'photo_vitrine' => $this->photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                    'note' => '4.9',
                    'services' => $prestataire->services->take(3)->map(function ($service) {
                        return ['nom' => $service->nom_service, 'prix' => (float) $service->prix];
                    })->all(),
                ];
            })->all(),
            'notifications' => $notifications,
        ]);
    }

    public function recherche(): Response
    {
        $filters = request()->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'ville' => ['nullable', 'string', 'max:100'],
            'lieu' => ['nullable', Rule::in(['salon', 'domicile'])],
            'prix_max' => ['nullable', 'integer', 'min:0'],
        ]);
        $search = trim($filters['q'] ?? '');

        $serviceFilter = function ($query) use ($filters): void {
            if (! empty($filters['lieu'])) {
                $query->where('type_service', $filters['lieu']);
            }
            if (isset($filters['prix_max']) && $filters['prix_max'] !== '') {
                $query->where('prix', '<=', $filters['prix_max']);
            }
        };

        $providerQuery = User::query()
            ->where('role', 'prestataire')
            ->whereHas('prestataireProfile', fn ($profile) => $profile->where('statut_validation', 'valide'))
            ->with(['prestataireProfile', 'services' => $serviceFilter])
            ->whereHas('services', $serviceFilter);

        if ($search !== '') {
            $providerQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('adresse', 'like', "%{$search}%")
                    ->orWhereHas('prestataireProfile', fn ($profile) => $profile
                        ->where('nom_salon', 'like', "%{$search}%")
                        ->orWhere('type_professionnel', 'like', "%{$search}%")
                        ->orWhere('ville', 'like', "%{$search}%")
                        ->orWhere('quartier', 'like', "%{$search}%"))
                    ->orWhereHas('services', fn ($service) => $service
                        ->where('nom_service', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%"));
            });
        }
        if (! empty($filters['ville'])) {
            $location = '%' . trim($filters['ville']) . '%';
            $providerQuery->where(function ($query) use ($location): void {
                $query->where('adresse', 'like', $location)
                    ->orWhereHas('prestataireProfile', fn ($profile) => $profile
                        ->where('ville', 'like', $location)
                        ->orWhere('quartier', 'like', $location)
                        ->orWhere('adresse_salon', 'like', $location));
            });
        }

        $prestataires = $providerQuery
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Client/Rechercher', [
            'filters' => [
                'q' => $filters['q'] ?? '',
                'ville' => $filters['ville'] ?? '',
                'lieu' => $filters['lieu'] ?? '',
                'prix_max' => $filters['prix_max'] ?? '',
            ],
            'prestataires' => $prestataires->through(function ($prestataire) {
                return [
                    'id' => $prestataire->id,
                    'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                    'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                    'quartier' => $prestataire->prestataireProfile?->quartier,
                    'bio' => $prestataire->prestataireProfile?->bio ?? 'Professionnel certifié pour la beauté et le style.',
                    'type_professionnel' => $prestataire->prestataireProfile?->type_professionnel,
                    'photo_vitrine' => $this->photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                    'note' => '4.9',
                    'services' => $prestataire->services->map(fn ($service) => [
                        'id' => $service->id,
                        'nom' => $service->nom_service,
                        'prix' => (float) $service->prix,
                        'lieu' => $service->type_service,
                    ])->all(),
                ];
            }),
        ]);
    }

    public function showPrestataire(User $prestataire): Response
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        return Inertia::render('Client/PrestataireProfil', [
            'prestataire' => [
                'id' => $prestataire->id,
                'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                'type_professionnel' => $prestataire->prestataireProfile?->type_professionnel,
                'ville' => $prestataire->prestataireProfile?->ville ?? $prestataire->adresse ?? 'Douala',
                'quartier' => $prestataire->prestataireProfile?->quartier,
                'adresse_salon' => $prestataire->prestataireProfile?->adresse_salon,
                'telephone_salon' => $prestataire->prestataireProfile?->telephone_salon ?? $prestataire->phone,
                'accepte_domicile' => (bool) $prestataire->prestataireProfile?->accepte_domicile,
                'photo_vitrine' => $this->photoUrl($prestataire->prestataireProfile?->photo_vitrine),
                'photos' => collect($prestataire->prestataireProfile?->photos ?? [])
                    ->map(fn (string $path) => $this->photoUrl($path))
                    ->filter()
                    ->values()
                    ->all(),
                'bio' => $prestataire->prestataireProfile?->bio ?? 'Salon de beauté et coiffure premium.',
                'note' => '4.9',
                'services' => $prestataire->services->map(function ($service) {
                    return [
                        'id' => $service->id,
                        'nom' => $service->nom_service,
                        'description' => $service->description ?? 'Prestation premium proposée par le professionnel.',
                        'prix' => (float) $service->prix,
                        'duree' => $service->duree_minutes . ' min',
                        'type' => $service->type_service,
                    ];
                })->all(),
            ],
        ]);
    }

    public function createReservation(User $prestataire): Response
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        return Inertia::render('Client/Reservation', [
            'prestataire' => [
                'id' => $prestataire->id,
                'nom' => $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                'ville' => $prestataire->adresse ?? 'Douala',
            ],
            'services' => $prestataire->services->map(function ($service) {
                return [
                    'id' => $service->id,
                    'nom' => $service->nom_service,
                    'prix' => (float) $service->prix,
                    'duree' => $service->duree_minutes,
                    'type' => $service->type_service,
                ];
            })->all(),
        ]);
    }

    public function storeReservation(Request $request, User $prestataire): RedirectResponse
    {
        if ($prestataire->role !== 'prestataire' || $prestataire->prestataireProfile?->statut_validation !== 'valide') {
            abort(404);
        }

        $validated = $request->validate([
            'service_id' => ['required', 'integer', Rule::exists('services', 'id')->where('prestataire_id', $prestataire->id)],
            'date_rendez_vous' => 'required|date|after_or_equal:today',
            'frais_deplacement' => 'nullable|integer|min:0',
            'adresse_rendez_vous' => 'nullable|string|max:500',
        ]);

        $service = $prestataire->services()->findOrFail($validated['service_id']);
        if ($service->type_service === 'domicile' && blank($validated['adresse_rendez_vous'] ?? null)) {
            return back()->withErrors(['adresse_rendez_vous' => 'Indiquez l’adresse du rendez-vous à domicile.'])->withInput();
        }
        if ($service->type_service === 'domicile' && ! $prestataire->prestataireProfile?->accepte_domicile) {
            abort(422, 'Ce prestataire ne propose pas de rendez-vous à domicile.');
        }
        $montant = (int) round((float) $service->prix);
        $frais = (int) ($validated['frais_deplacement'] ?? 0);

        Commande::create([
            'client_id' => Auth::id(),
            'prestataire_id' => $prestataire->id,
            'nom_service' => $service->nom_service,
            'lieu_prestation' => $service->type_service,
            'adresse_rendez_vous' => $service->type_service === 'domicile' ? $validated['adresse_rendez_vous'] : null,
            'montant' => $montant,
            'frais_deplacement' => $frais,
            'montant_total' => $montant + $frais,
            'commission_plateforme' => 0,
            'date_rendez_vous' => $request->input('date_rendez_vous'),
            'statut' => 'en_attente',
        ]);

        return redirect()->route('client.commandes')->with('success', 'Votre réservation a bien été enregistrée.');
    }

    public function commandes(): Response
    {
        $commandes = Commande::where('client_id', Auth::id())
            ->with('prestataire.prestataireProfile')
            ->latest()
            ->get();

        return Inertia::render('Client/Commandes', [
            'commandes' => $commandes->map(function ($commande) {
                return [
                    'id' => $commande->id,
                    'prestataire' => $commande->prestataire?->prestataireProfile?->nom_salon ?? $commande->prestataire?->name ?? 'Prestataire',
                    'service' => $commande->nom_service ?? 'Service',
                    'date' => $commande->date_rendez_vous?->format('d M Y H:i') ?? 'À planifier',
                    'statut' => $commande->statut,
                    'montant' => CurrencyFormatter::format($commande->montant_total),
                ];
            })->all(),
        ]);
    }

    private function photoUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://'])
            ? $path
            : asset('storage/' . ltrim($path, '/'));
    }
}
