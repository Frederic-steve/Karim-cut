<?php

namespace App\Http\Controllers;

use App\Models\Paiement;
use App\Support\CurrencyFormatter;
use App\Support\Libelle;
use App\Support\ReglagesPlateforme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace super administration : reglages financiers de la plateforme.
 *
 * Le taux de commission et les numeros Mobile Money du collecteur de la
 * plateforme sont stockes dans la table `settings` (couple cle / valeur) :
 * aucun schema de base n'est necessaire.
 */
class SuperAdminReglageController extends Controller
{
    /**
     * Reglages de la plateforme et resume des commissions encaissees.
     */
    public function index(): Response
    {
        // La plateforme ne preleve sa commission que sur les reglements
        // passes par son numero collecteur (spec §19, modele A) : les
        // reglements faits au salon ne lui rapportent rien.
        $collectes = Paiement::query()
            ->whereIn('statut', Paiement::STATUTS_PAYES)
            ->where('canal', Paiement::CANAL_COLLECTEUR);
        $collectesMois = (clone $collectes)->where('created_at', '>=', now()->startOfMonth());

        return Inertia::render('SuperAdmin/Reglages', [
            'reglages' => ReglagesPlateforme::tous(),
            'resume' => [
                'montant_encaisse' => CurrencyFormatter::format((clone $collectes)->sum('montant')),
                'commissions' => CurrencyFormatter::format((clone $collectes)->sum('commission')),
                'commissions_mois' => CurrencyFormatter::format((clone $collectesMois)->sum('commission')),
                'transactions' => (string) (clone $collectes)->count(),
            ],
        ]);
    }

    /**
     * Enregistre les coordonnees de la plateforme.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'numero_orange_money' => ['nullable', 'string', 'max:30'],
            'numero_mtn_momo' => ['nullable', 'string', 'max:30'],
            'email_administration' => ['nullable', 'email', 'max:180'],
        ]);

        foreach (['numero_orange_money', 'numero_mtn_momo'] as $champ) {
            $brut = trim((string) ($validated[$champ] ?? ''));

            if ($brut === '') {
                $validated[$champ] = '';

                continue;
            }

            $numero = ReglagesPlateforme::normaliserNumero($brut);

            if (strlen(ltrim($numero, '+')) < 8) {
                throw ValidationException::withMessages([
                    $champ => 'Le numéro doit contenir au moins 8 chiffres.',
                ]);
            }

            $validated[$champ] = $numero;
        }

        ReglagesPlateforme::enregistrerTexte(ReglagesPlateforme::CLE_NUMERO_ORANGE_MONEY, $validated['numero_orange_money'] ?? '');
        ReglagesPlateforme::enregistrerTexte(ReglagesPlateforme::CLE_NUMERO_MTN_MOMO, $validated['numero_mtn_momo'] ?? '');
        ReglagesPlateforme::enregistrerTexte(ReglagesPlateforme::CLE_EMAIL_ADMINISTRATION, $validated['email_administration'] ?? '');

        return back()->with(
            'success',
            Libelle::message('reglages_enregistres', [], 'Les réglages de la plateforme ont été enregistrés.')
        );
    }
}
