<?php

namespace App\Http\Controllers;

use App\Support\CurrencyFormatter;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                ['label' => 'Prestataires', 'value' => '147', 'trend' => '+12%'],
                ['label' => 'Commandes', 'value' => '640', 'trend' => '+18%'],
                ['label' => 'CA mensuel', 'value' => CurrencyFormatter::format(2440000), 'trend' => '+9%'],
            ],
            'prestataires' => [
                ['nom' => 'KARIM CUT Bonamoussadi', 'ville' => 'Douala', 'statut' => 'Validé', 'note' => '4.9'],
                ['nom' => 'Lueur Beauty Studio', 'ville' => 'Yaoundé', 'statut' => 'En attente', 'note' => '4.7'],
                ['nom' => 'Barber House', 'ville' => 'Bafoussam', 'statut' => 'Validé', 'note' => '4.8'],
            ],
            'recentOrders' => [
                ['client' => 'Steve A.', 'service' => 'Dégradé', 'prestataire' => 'KARIM CUT', 'statut' => 'Confirmée'],
                ['client' => 'Celine F.', 'service' => 'Braids', 'prestataire' => 'Lueur Beauty', 'statut' => 'En attente'],
                ['client' => 'Armand K.', 'service' => 'Barbe', 'prestataire' => 'Barber House', 'statut' => 'Terminée'],
            ],
        ]);
    }

    public function prestataires(): Response
    {
        return Inertia::render('Admin/Prestataires', [
            'prestataires' => [
                ['nom' => 'KARIM CUT Bonamoussadi', 'ville' => 'Douala', 'statut' => 'Validé', 'type' => 'Salon'],
                ['nom' => 'Lueur Beauty Studio', 'ville' => 'Yaoundé', 'statut' => 'En attente', 'type' => 'Beauté'],
                ['nom' => 'Barber House', 'ville' => 'Bafoussam', 'statut' => 'Validé', 'type' => 'Barbier'],
            ],
        ]);
    }

    public function commandes(): Response
    {
        return Inertia::render('Admin/Commandes', [
            'summary' => [
                ['label' => 'Réservations aujourd’hui', 'value' => '88'],
                ['label' => 'Confirmées', 'value' => '64'],
                ['label' => 'Annulées', 'value' => '9'],
            ],
            'commandes' => [
                ['id' => 'KC-1048', 'client' => 'Steve A.', 'prestataire' => 'KARIM CUT', 'service' => 'Dégradé', 'date' => '07 Oct 2026', 'statut' => 'Confirmée'],
                ['id' => 'KC-1049', 'client' => 'Celine F.', 'prestataire' => 'Lueur Beauty', 'service' => 'Braids', 'date' => '08 Oct 2026', 'statut' => 'En attente'],
                ['id' => 'KC-1050', 'client' => 'Armand K.', 'prestataire' => 'Barber House', 'service' => 'Barbe', 'date' => '09 Oct 2026', 'statut' => 'Terminée'],
            ],
        ]);
    }
}
