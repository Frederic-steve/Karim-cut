<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\Promotion;
use App\Models\Service;
use App\Models\User;
use App\Notifications\PromotionNotification;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\Notificateur;
use App\Support\PromotionApplicabilite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Promotions du professionnel (spec §26).
 *
 * Le professionnel definit ses promotions : type, valeur, conditions et
 * plafonds. La plateforme applique ensuite les memes regles a chaque
 * reservation (voir `App\Support\PromotionApplicabilite`).
 *
 * Deux garde-fous :
 *
 *  - une promotion deja utilisee n'est pas supprimee, elle est desactivee :
 *    l'historique des reservations qui l'ont utilisee reste lisible ;
 *  - les prix, remises et plafonds sont recalcules par le serveur : le
 *    navigateur ne fixe aucun montant (spec §31).
 */
class PrestatairePromotionController extends Controller
{
    /**
     * Nombre de promotions listees dans l'espace professionnel.
     */
    private const PAR_PAGE = 30;

    /**
     * Longueur maximale du code saisi par le client.
     */
    private const CODE_MAX = 40;

    /**
     * Liste des promotions du professionnel, avec leur usage reel.
     */
    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        $promotions = Promotion::query()
            ->where('prestataire_id', $user->id)
            ->withCount('usages')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Promotion $promotion) => $this->payload($promotion, $user))
            ->all();

        return Inertia::render('Prestataire/Promotions', [
            'promotions' => $promotions,
            // Les prestations du salon : une promotion peut viser une
            // prestation precise, ou l'ensemble du catalogue.
            'services' => $user->services()->orderBy('nom_service')->get()->map(fn (Service $service) => [
                'id' => $service->id,
                'nom' => $service->nom_service,
                'prix' => (float) $service->prix,
            ])->all(),
            'types' => Promotion::TYPES,
            // Statistiques reelles : comptees sur les reservations du salon.
            'stats' => [
                'actives' => count(array_filter($promotions, fn (array $promotion) => $promotion['actif'])),
                'total' => count($promotions),
                'utilisations' => PromotionApplicabilite::nbUsagesPour($user),
                'remise_accordee' => PromotionApplicabilite::remiseAccordee($user),
            ],
        ]);
    }

    /**
     * Cree une promotion.
     */
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validatePromotion($request, $user);

        $promotion = DB::transaction(function () use ($user, $validated, $request) {
            return Promotion::create([
                'prestataire_id' => $user->id,
                'type' => $validated['type'],
                'titre' => $validated['titre'],
                'description' => $validated['description'] ?? null,
                'valeur' => $validated['valeur'],
                'unite_valeur' => $this->unitePour($validated),
                'service_id' => $validated['service_id'] ?? null,
                'date_debut' => $validated['date_debut'] ?? null,
                'date_fin' => $validated['date_fin'] ?? null,
                'heure_debut' => $validated['heure_debut'] ?? null,
                'heure_fin' => $validated['heure_fin'] ?? null,
                'jours' => $this->joursPour($validated),
                'max_utilisations' => $validated['max_utilisations'] ?? null,
                'max_utilisations_par_client' => $validated['max_utilisations_par_client'] ?? null,
                'code' => $this->codePour($user, $validated),
                'actif' => $request->boolean('actif', true),
            ]);
        });

        // Les clients du salon sont prevenus de la nouvelle promotion
        // (spec §16 « promotion »).
        $this->prevenirClients($user, $promotion);

        return back()->with(
            'success',
            Libelle::message('promotion_creee', ['titre' => $promotion->titre], 'La promotion a été créée.')
        );
    }

    /**
     * Met a jour une promotion du professionnel connecte.
     */
    public function update(Request $request, Promotion $promotion): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $promotion = $this->promotionDuProfessionnel($user, $promotion);

        $validated = $this->validatePromotion($request, $user, $promotion);

        DB::transaction(function () use ($promotion, $validated, $request) {
            $promotion->update([
                'type' => $validated['type'],
                'titre' => $validated['titre'],
                'description' => $validated['description'] ?? null,
                'valeur' => $validated['valeur'],
                'unite_valeur' => $this->unitePour($validated),
                'service_id' => $validated['service_id'] ?? null,
                'date_debut' => $validated['date_debut'] ?? null,
                'date_fin' => $validated['date_fin'] ?? null,
                'heure_debut' => $validated['heure_debut'] ?? null,
                'heure_fin' => $validated['heure_fin'] ?? null,
                'jours' => $this->joursPour($validated),
                'max_utilisations' => $validated['max_utilisations'] ?? null,
                'max_utilisations_par_client' => $validated['max_utilisations_par_client'] ?? null,
                'code' => $this->codePour($promotion->prestataire_id, $validated, $promotion),
                'actif' => $request->boolean('actif'),
            ]);
        });

        return back()->with(
            'success',
            Libelle::message('promotion_mise_a_jour', ['titre' => $promotion->titre], 'La promotion a été mise à jour.')
        );
    }

    /**
     * Supprime ou desactive une promotion.
     *
     * Une promotion deja utilisee n'est pas supprimee : elle est desactivee,
     * pour que les reservations qui l'ont utilisee restent lisibles.
     */
    public function destroy(Promotion $promotion): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $promotion = $this->promotionDuProfessionnel($user, $promotion);

        if ($promotion->usages()->exists()) {
            $promotion->update(['actif' => false]);

            return back()->with(
                'success',
                Libelle::message(
                    'promotion_desactivee',
                    ['titre' => $promotion->titre],
                    'Cette promotion a déjà été utilisée : elle a été désactivée afin de préserver l’historique des réservations.'
                )
            );
        }

        $titre = $promotion->titre;
        $promotion->delete();

        return back()->with(
            'success',
            Libelle::message('promotion_supprimee', ['titre' => $titre], 'La promotion a été supprimée.')
        );
    }

    /**
     * La promotion appartient-elle au professionnel connecte ?
     */
    private function promotionDuProfessionnel(User $user, Promotion $promotion): Promotion
    {
        $trouvee = Promotion::query()
            ->where('prestataire_id', $user->id)
            ->find($promotion->id);

        abort_if($trouvee === null, 404);

        return $trouvee;
    }

    /**
     * Regles de validation d'une promotion.
     *
     * Les conditions propres au type sont verifiees apres la validation
     * generique : elles dependent du mecanisme choisi (periode obligatoire
     * pour une promotion sur une periode, jours et heures pour une offre
     * heures creuses, prestation visee pour une prestation offerte).
     *
     * @return array<string, mixed>
     */
    private function validatePromotion(Request $request, User $user, ?Promotion $promotion = null): array
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(Promotion::TYPES)],
            'titre' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'valeur' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'unite_valeur' => ['nullable', Rule::in(Promotion::UNITES)],
            // La prestation visee doit appartenir au salon du professionnel.
            'service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('prestataire_id', $user->id),
            ],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'heure_debut' => ['nullable', 'string', 'regex:/^\d{1,2}:\d{2}$/'],
            'heure_fin' => ['nullable', 'string', 'regex:/^\d{1,2}:\d{2}$/'],
            'jours' => ['nullable', 'array', 'max:7'],
            'jours.*' => ['integer', 'between:1,7'],
            'max_utilisations' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'max_utilisations_par_client' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'code' => ['nullable', 'string', 'max:'.self::CODE_MAX],
            'actif' => ['nullable', 'boolean'],
        ]);

        $type = $validated['type'];

        // Une promotion sur une periode a besoin de ses deux bornes.
        if ($type === Promotion::TYPE_PROMOTION_PERIODE) {
            if (blank($validated['date_debut'] ?? null) || blank($validated['date_fin'] ?? null)) {
                throw ValidationException::withMessages([
                    'date_debut' => 'Indiquez la date de début et la date de fin de la période.',
                ]);
            }
        }

        // Une prestation offerte vise une prestation precise.
        if ($type === Promotion::TYPE_PRESTATION_OFFERTE && blank($validated['service_id'] ?? null)) {
            throw ValidationException::withMessages([
                'service_id' => 'Choisissez la prestation offerte.',
            ]);
        }

        // Une offre heures creuses a besoin de ses jours et de sa plage horaire.
        if ($type === Promotion::TYPE_OFFRE_HEURES_CREUSES) {
            if (empty($validated['jours'])) {
                throw ValidationException::withMessages([
                    'jours' => 'Sélectionnez au moins un jour concerné.',
                ]);
            }

            if (blank($validated['heure_debut'] ?? null) || blank($validated['heure_fin'] ?? null)) {
                throw ValidationException::withMessages([
                    'heure_debut' => 'Indiquez l’heure de début et l’heure de fin de l’offre.',
                ]);
            }
        }

        // La valeur d'une reduction en pourcentage ne peut pas depasser 100 %.
        if ($this->unitePour($validated) === Promotion::UNITE_POURCENTAGE && (float) $validated['valeur'] > 100) {
            throw ValidationException::withMessages([
                'valeur' => 'Un pourcentage de remise ne peut pas dépasser 100 %.',
            ]);
        }

        return $validated;
    }

    /**
     * Unite de la valeur : imposee par le type, ou choisie par le
     * professionnel pour les autres mecanismes.
     *
     * @param  array<string, mixed>  $validated
     */
    private function unitePour(array $validated): string
    {
        $type = (string) $validated['type'];

        $imposee = Promotion::UNITES_IMPOSEES[$type] ?? null;

        if ($imposee !== null) {
            return $imposee;
        }

        $choisie = (string) ($validated['unite_valeur'] ?? '');

        return in_array($choisie, Promotion::UNITES, true) ? $choisie : Promotion::UNITE_POURCENTAGE;
    }

    /**
     * Jours concernes, au format du planning (1 = lundi … 7 = dimanche).
     *
     * @param  array<string, mixed>  $validated
     * @return list<int>|null
     */
    private function joursPour(array $validated): ?array
    {
        $jours = $validated['jours'] ?? null;

        if (! is_array($jours) || $jours === []) {
            return null;
        }

        $jours = array_map('intval', $jours);
        sort($jours);

        return array_values(array_unique($jours));
    }

    /**
     * Code de la promotion.
     *
     * Le code est unique par professionnel : un code deja pris est refuse,
     * et le professionnel peut en laisser un vide.
     *
     * @param  array<string, mixed>  $validated
     */
    private function codePour(User|int $prestataire, array $validated, ?Promotion $promotion = null): ?string
    {
        $code = trim((string) ($validated['code'] ?? ''));

        if ($code === '') {
            return null;
        }

        $prestataireId = $prestataire instanceof User ? $prestataire->id : $prestataire;

        $existe = Promotion::query()
            ->where('prestataire_id', $prestataireId)
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
            ->when($promotion !== null, fn ($query) => $query->where('id', '!=', $promotion->id))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'code' => 'Ce code promotion est déjà utilisé par votre salon.',
            ]);
        }

        return Str::upper($code);
    }

    /**
     * Prevenir les clients du salon de la nouvelle promotion.
     *
     * Seuls les clients qui ont deja reserve chez ce professionnel sont
     * prevenus : la promotion leur est proposee au moment de leur prochaine
     * reservation.
     */
    private function prevenirClients(User $prestataire, Promotion $promotion): void
    {
        $clients = Commande::query()
            ->where('prestataire_id', $prestataire->id)
            ->distinct()
            ->pluck('client_id')
            ->map(fn ($id) => User::find($id))
            ->filter()
            ->each(fn (User $client) => Notificateur::envoyer($client, new PromotionNotification(
                prenom: Str::before((string) $client->name, ' '),
                salon: $prestataire->prestataireProfile?->nom_salon ?? $prestataire->name,
                titre: $promotion->titre,
                remise: $this->remiseAnnoncee($promotion),
                conditions: $this->conditionsAnnoncees($promotion),
                url: route('client.commandes'),
            )));
    }

    /**
     * Remise annoncee au client, en clair.
     */
    private function remiseAnnoncee(Promotion $promotion): string
    {
        if ($promotion->type === Promotion::TYPE_PRESTATION_OFFERTE) {
            return $promotion->service?->nom_service
                ? '« '.$promotion->service->nom_service.' » offerte'
                : 'Une prestation offerte';
        }

        if ($promotion->unite_valeur === Promotion::UNITE_MONTANT) {
            return '-'.CurrencyFormatter::format($promotion->valeur);
        }

        return '-'.rtrim(rtrim(number_format((float) $promotion->valeur, 2, ',', ' '), '0'), ',').' %';
    }

    /**
     * Conditions de la promotion, en clair.
     */
    private function conditionsAnnoncees(Promotion $promotion): string
    {
        $conditions = match ($promotion->type) {
            Promotion::TYPE_PROMOTION_PERIODE => 'Du '.$this->date($promotion->date_debut).' au '.$this->date($promotion->date_fin).'.',
            Promotion::TYPE_OFFRE_NOUVEAU_CLIENT => 'Valable sur votre première réservation.',
            Promotion::TYPE_OFFRE_ANNIVERSAIRE => 'Valable le jour anniversaire de votre première visite.',
            Promotion::TYPE_OFFRE_HEURES_CREUSES => $this->joursAnonces($promotion).' '.$promotion->heure_debut.' - '.$promotion->heure_fin.'.',
            Promotion::TYPE_PRESTATION_OFFERTE => '',
            default => '',
        };

        if ($promotion->service_id !== null && $promotion->type !== Promotion::TYPE_PRESTATION_OFFERTE) {
            $conditions .= ' Sur « '.$promotion->service?->nom_service.' ».';
        }

        return $conditions;
    }

    /**
     * Jours concernes, en clair.
     */
    private function joursAnonces(Promotion $promotion): string
    {
        $jours = is_array($promotion->jours) ? $promotion->jours : [];

        if ($jours === []) {
            return '';
        }

        $noms = array_map(fn (int $jour) => Libelle::jour($jour), array_map('intval', $jours));

        return implode(', ', $noms).' :';
    }

    /**
     * Date lisible.
     */
    private function date(?Carbon $date): string
    {
        return $date ? Libelle::date($date) : '—';
    }

    /**
     * Donnees d'une promotion pour la page Inertia.
     *
     * @return array<string, mixed>
     */
    private function payload(Promotion $promotion, User $prestataire): array
    {
        return [
            'id' => $promotion->id,
            'type' => $promotion->type,
            'titre' => $promotion->titre,
            'description' => $promotion->description,
            'valeur' => (float) $promotion->valeur,
            'unite_valeur' => $promotion->unite_valeur,
            'remise' => $this->remiseAnnoncee($promotion),
            'service_id' => $promotion->service_id,
            'service' => $promotion->service?->nom_service,
            'date_debut' => $promotion->date_debut ? Libelle::date($promotion->date_debut) : null,
            'date_fin' => $promotion->date_fin ? Libelle::date($promotion->date_fin) : null,
            // Version brute, pour pre-remplir le champ `date` du formulaire.
            'date_debut_iso' => $promotion->date_debut?->format('Y-m-d'),
            'date_fin_iso' => $promotion->date_fin?->format('Y-m-d'),
            'heure_debut' => $promotion->heure_debut,
            'heure_fin' => $promotion->heure_fin,
            'jours' => is_array($promotion->jours) ? array_map('intval', $promotion->jours) : [],
            'max_utilisations' => $promotion->max_utilisations,
            'max_utilisations_par_client' => $promotion->max_utilisations_par_client,
            'code' => $promotion->code,
            'actif' => $promotion->actif,
            'utilisations' => PromotionApplicabilite::nbUsages($promotion),
            'clients' => PromotionApplicabilite::nbClients($promotion),
            'remise_accordee' => CurrencyFormatter::format(PromotionApplicabilite::remiseAccordeePromo($promotion)),
            'conditions' => $this->conditionsAnnoncees($promotion),
        ];
    }
}
