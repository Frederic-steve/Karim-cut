<?php

use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ClientDashboardController;
use App\Http\Controllers\CollecteurPaiementController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\EmployeDashboardController;
use App\Http\Controllers\FavorisController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MessagerieController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaiementAbonnementController;
use App\Http\Controllers\PaiementController;
use App\Http\Controllers\PrestataireDashboardController;
use App\Http\Controllers\PrestataireProfileController;
use App\Http\Controllers\PrestatairePromotionController;
use App\Http\Controllers\PrestataireRelanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ServiceVariantController;
use App\Http\Controllers\SuperAdminAbonnementController;
use App\Http\Controllers\SuperAdminCategorieController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminPaiementController;
use App\Http\Controllers\SuperAdminProfessionnelController;
use App\Http\Controllers\SuperAdminReglageController;
use App\Http\Controllers\SuperAdminReversementController;
use App\Http\Controllers\SuperAdminUserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Langue de l'interface (disponible pour tous les visiteurs, connectes ou non).
Route::post('/langue', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/professionnels', [ClientDashboardController::class, 'recherche'])->name('client.recherche');
Route::get('/professionnels/{prestataire}', [ClientDashboardController::class, 'showPrestataire'])->name('client.prestataire.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $user = Auth::user();

        if ($user?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($user?->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user?->role === 'prestataire') {
            return redirect()->route('prestataire.dashboard');
        }

        if ($user?->role === 'employe') {
            return redirect()->route('employe.dashboard');
        }

        return redirect()->route('client.dashboard');
    })->name('dashboard');
});

Route::middleware(['auth', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');
    Route::get('/commandes', [ClientDashboardController::class, 'commandes'])->name('commandes');
    Route::get('/paiements', [PaiementController::class, 'clientIndex'])->name('paiements');
    Route::get('/avis', [ReviewController::class, 'index'])->name('avis');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/commandes/{commande}/avis', [ReviewController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('commandes.avis.store');
    Route::post('/commandes/{commande}/paiement', [PaiementController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('commandes.paiement.store');
    // Reglement via le numero collecteur de la plateforme (Orange Money /
    // MTN MoMo) : le client declare son transfert, la commission est
    // prelevee automatiquement et le net est prepare en reversement.
    Route::get('/commandes/{commande}/paiement/collecteur', [CollecteurPaiementController::class, 'create'])
        ->name('commandes.paiement.collecteur.create');
    Route::post('/commandes/{commande}/paiement/collecteur', [CollecteurPaiementController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('commandes.paiement.collecteur.store');
    Route::get('/commandes/{commande}/messages', [MessagerieController::class, 'show'])->name('messagerie.show');
    Route::post('/commandes/{commande}/messages', [MessagerieController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('messagerie.store');
    // Annulation et reprogrammation d'une reservation par le client.
    Route::patch('/commandes/{commande}/annuler', [ClientDashboardController::class, 'cancelReservation'])
        ->name('commandes.annuler');
    Route::patch('/commandes/{commande}/reprogrammer', [ClientDashboardController::class, 'rescheduleReservation'])
        ->name('commandes.reprogrammer');
    Route::get('/messagerie', [MessagerieController::class, 'clientIndex'])->name('messagerie');
    // Favoris du client (spec §33).
    Route::get('/favoris', [FavorisController::class, 'index'])->name('favoris');
    Route::post('/favoris/{prestataire}', [FavorisController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('favoris.store');
    Route::delete('/favoris/{prestataire}', [FavorisController::class, 'destroy'])
        ->name('favoris.destroy');
    Route::get('/prestataires/{prestataire}/reserver', [ClientDashboardController::class, 'createReservation'])->name('prestataire.reserver');
    Route::post('/prestataires/{prestataire}/reserver', [ClientDashboardController::class, 'storeReservation'])
        ->middleware('throttle:10,1')
        ->name('prestataire.reserver.store');
    // Promotions disponibles chez un professionnel (spec §26) : la liste et
    // les remises sont recalculees par le serveur a chaque changement.
    Route::get('/prestataires/{prestataire}/promotions', [ClientDashboardController::class, 'promotionsDisponibles'])
        ->name('prestataire.promotions');
});

Route::middleware(['auth', 'role:prestataire'])->prefix('prestataire')->name('prestataire.')->group(function () {
    Route::get('/dashboard', [PrestataireDashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [PrestataireProfileController::class, 'edit'])->name('profil.edit');
    Route::get('/profil/apercu', [PrestataireProfileController::class, 'apercu'])->name('profil.apercu');
    Route::patch('/profil', [PrestataireProfileController::class, 'update'])->name('profil.update');
    Route::get('/planning', [PrestataireDashboardController::class, 'planning'])->name('planning');
    Route::patch('/planning', [PrestataireDashboardController::class, 'updatePlanning'])->name('planning.update');
    Route::get('/services', [PrestataireDashboardController::class, 'services'])->name('services');
    Route::post('/services', [PrestataireDashboardController::class, 'storeService'])->name('services.store');
    Route::patch('/services/{service}', [PrestataireDashboardController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{service}', [PrestataireDashboardController::class, 'destroyService'])->name('services.destroy');
    // Variantes de prestation (spec §7) : elles appartiennent a une prestation
    // du professionnel connecte.
    Route::post('/services/{service}/variantes', [ServiceVariantController::class, 'store'])->name('services.variantes.store');
    Route::patch('/variantes/{variante}', [ServiceVariantController::class, 'update'])->name('variantes.update');
    Route::delete('/variantes/{variante}', [ServiceVariantController::class, 'destroy'])->name('variantes.destroy');
    Route::get('/commandes', [PrestataireDashboardController::class, 'commandes'])->name('commandes');
    Route::patch('/commandes/{commande}', [PrestataireDashboardController::class, 'updateCommande'])->name('commandes.update');
    // Encaissement au salon : le professionnel declare le reglement qu'il a
    // recu sur place (especes ou Mobile Money verse directement au salon).
    // Le montant est recalcule par le serveur, le canal est « direct ».
    Route::post('/commandes/{commande}/paiement', [PaiementController::class, 'storePrestataire'])
        ->middleware('throttle:10,1')
        ->name('commandes.paiement.store');
    Route::get('/commandes/{commande}/messages', [MessagerieController::class, 'show'])->name('messagerie.show');
    Route::post('/commandes/{commande}/messages', [MessagerieController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('messagerie.store');
    Route::get('/messagerie', [MessagerieController::class, 'prestataireIndex'])->name('messagerie');
    // Relances de rendez-vous (spec §16 « rappel », §38) : le professionnel
    // rappelle ses clients sur les reservations a venir.
    Route::get('/relances', [PrestataireRelanceController::class, 'index'])->name('relances');
    Route::post('/relances/{commande}', [PrestataireRelanceController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('relances.store');
    // Promotions (spec §26) : le professionnel definit ses reductions, la
    // plateforme les applique a la reservation.
    Route::get('/promotions', [PrestatairePromotionController::class, 'index'])->name('promotions');
    Route::post('/promotions', [PrestatairePromotionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('promotions.store');
    Route::patch('/promotions/{promotion}', [PrestatairePromotionController::class, 'update'])->name('promotions.update');
    Route::delete('/promotions/{promotion}', [PrestatairePromotionController::class, 'destroy'])->name('promotions.destroy');
    Route::get('/paiements', [PaiementController::class, 'prestataireIndex'])->name('paiements');
    Route::get('/abonnements', [AbonnementController::class, 'index'])->name('abonnements');
    Route::post('/abonnements', [AbonnementController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('abonnements.store');
    // Paiement automatique Mobile Money (404 tant qu'aucun compte marchand n'est branche).
    Route::post('/abonnements/paiement', [PaiementAbonnementController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('abonnements.paiement');
    // Employes du salon (spec §8).
    Route::get('/employes', [EmployeController::class, 'index'])->name('employes');
    Route::post('/employes', [EmployeController::class, 'store'])->name('employes.store');
    Route::patch('/employes/{employe}', [EmployeController::class, 'update'])->name('employes.update');
    Route::delete('/employes/{employe}', [EmployeController::class, 'destroy'])->name('employes.destroy');
});

Route::middleware(['auth', 'role:employe'])->prefix('employe')->name('employe.')->group(function () {
    Route::get('/dashboard', [EmployeDashboardController::class, 'index'])->name('dashboard');
    Route::get('/commandes', [EmployeDashboardController::class, 'commandes'])->name('commandes');
    Route::patch('/commandes/{commande}', [EmployeDashboardController::class, 'updateCommande'])->name('commandes.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/prestataires', [AdminDashboardController::class, 'prestataires'])->name('prestataires');
    Route::get('/commandes', [AdminDashboardController::class, 'commandes'])->name('commandes');
});

Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/dashboard', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    // Fiches professionnelles : la fiche est consultee avant toute validation.
    Route::get('/professionnels', [SuperAdminProfessionnelController::class, 'index'])->name('professionnels.index');
    Route::get('/professionnels/{prestataire}', [SuperAdminProfessionnelController::class, 'show'])->name('professionnels.show');
    Route::patch('/professionnels/{prestataire}/validation', [SuperAdminDashboardController::class, 'updatePrestataireValidation'])->name('professionnels.validation');
    // Paiements, commissions et reglages financiers de la plateforme.
    Route::get('/paiements', [SuperAdminPaiementController::class, 'index'])->name('paiements');
    // File des reversements dus aux professionnels (net des paiements
    // collectes via le numero de la plateforme).
    Route::get('/reversements', [SuperAdminReversementController::class, 'index'])->name('reversements');
    Route::patch('/reversements/{virement}', [SuperAdminReversementController::class, 'update'])
        ->name('reversements.update');
    Route::patch('/commission', [SuperAdminDashboardController::class, 'updateCommission'])->name('commission.update');
    Route::get('/reglages', [SuperAdminReglageController::class, 'index'])->name('reglages');
    Route::patch('/reglages', [SuperAdminReglageController::class, 'update'])->name('reglages.update');
    Route::get('/abonnements', [SuperAdminAbonnementController::class, 'index'])->name('abonnements');
    Route::patch('/abonnements/{abonnement}', [SuperAdminAbonnementController::class, 'update'])->name('abonnements.update');
    // Actions commerciales sur un abonnement deja arbitre : prolongation de
    // la periode de couverture et changement de formule. Le montant est
    // toujours recalcule par le serveur.
    Route::patch('/abonnements/{abonnement}/prolonger', [SuperAdminAbonnementController::class, 'prolonger'])
        ->name('abonnements.prolonger');
    Route::patch('/abonnements/{abonnement}/formule', [SuperAdminAbonnementController::class, 'changerFormule'])
        ->name('abonnements.formule');
    Route::get('/utilisateurs', [SuperAdminUserController::class, 'index'])->name('utilisateurs');
    Route::patch('/utilisateurs/{user}/statut', [SuperAdminUserController::class, 'updateStatus'])->name('utilisateurs.statut');
    // Categories de prestations (spec §2.1, §6) : taxonomie globale de la
    // plateforme, geree par le Super Admin.
    Route::get('/categories', [SuperAdminCategorieController::class, 'index'])->name('categories.index');
    Route::post('/categories', [SuperAdminCategorieController::class, 'store'])->name('categories.store');
    Route::patch('/categories/{categorie}', [SuperAdminCategorieController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{categorie}', [SuperAdminCategorieController::class, 'destroy'])->name('categories.destroy');
});

Route::middleware('auth')->group(function () {
    // Centre de notifications commun a tous les roles (barre superieure).
    // Les routes `client.notifications` ci-dessus restent enregistrees.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Messagerie en JSON (page Vue) : memes routes que l'API Android.
Route::middleware(['auth'])->prefix('messagerie/api')->name('messagerie.')->group(base_path('routes/messagerie.php'));

// Confirmation de paiement envoyee par le fournisseur Mobile Money (serveur a
// serveur, sans session : authentifiee par la signature de la passerelle).
Route::post('/paiements/mobile-money/notification', [PaiementAbonnementController::class, 'notification'])
    ->middleware('throttle:60,1')
    ->name('mobile-money.notification');

require __DIR__.'/auth.php';

// Adresse inconnue : toujours une 404, mais en passant par le groupe `web` pour
// que la page d'erreur soit dans la langue choisie par le visiteur.
Route::fallback(fn () => abort(404));
