# Progression — KARIM-CUT

> **Fichier de continuité entre les sessions.** À lire **au début** de chaque session, avant de
> proposer la suite du développement. Mettre à jour à la fin de chaque intervention.

---

## Dernière intervention

**Date : 02/01/2027**
**Type :** **Messagerie en temps réel, médias et appels audio ; mise à jour de sécurité des
dépendances.**
**Demande :** « mise à jour complète de la messagerie du site web, expérience proche de
WhatsApp Web », partagée avec l'application Android : interface à deux colonnes, coches
d'envoi et de lecture, modification, photos, vidéos, vocaux, appels audio réels, temps réel,
notifications, sécurité des fichiers, API.
**Décisions du responsable :** Laravel Reverb pour le temps réel ; API REST Sanctum pour
Android ; STUN public et TURN configurable pour les appels.

### Tâches terminées — messagerie

- **Audit** : conversation par réservation (table `messages`), page rechargée toutes les 8 s,
  aucune diffusion (`BROADCAST_CONNECTION=log`), aucune API, pas de fichiers, pas de
  modification ; micro interdit par `Permissions-Policy`.
- **Dépendances ajoutées (accord du responsable)** : `laravel/reverb`, `laravel-echo`,
  `pusher-js` ; Sanctum (déjà présent) activé pour l'API.
- **Base** : migration additive (colonnes de `messages`, tables `message_pieces_jointes`,
  `conversations_epinglees`, `appels`) et jetons Sanctum.
- **Serveur** : service `Messagerie`, `MessagerieApiController`, `AppelController`,
  `Api/ConnexionController`, `routes/messagerie.php`, `routes/api.php`, `routes/channels.php`,
  `config/messagerie.php`, commande `karimcut:nettoyer-appels`, notification d'appel manqué.
- **Interface** : page à deux colonnes, bulles, saisie (photos, vidéo, vocal), visionneuse,
  lecteur vocal, écran d'appel global.
- **Sécurité** : voir `docs/SECURITY.md` §5 bis (CSP, micro, fichiers, canaux, API).
- **Tests** : `MessagerieTempsReelTest` (20 tests) ; scénario réel à deux navigateurs, 25
  contrôles sur 25 (voir Vérifications).
- **Dépendances** : `composer update` (62 paquets dans leurs versions compatibles, Laravel
  12.69 → 12.78) et `npm audit fix` : **0 vulnérabilité** PHP et JavaScript (91 avis et 7
  vulnérabilités auparavant).

### Vérifications — messagerie

- Suite complète : voir le rapport de la session ; Pint conforme ; build réussi.
- Navigateur (deux utilisateurs, Reverb réel, micro simulé) : réception sans rechargement
  (0,6 à 2,6 s), une coche, deux coches, modification vue immédiatement, photo, vidéo, vocal,
  appel WebRTC établi, micro coupé, fin d'appel, journal d'appel, persistance, intrus refusé
  (403), console sans erreur.
- API Android (curl, jeton) : connexion, conversations, envoi, fichier, autorisation de canal,
  révocation.

### Point à valider par le responsable — messagerie

- ✅ Migrations appliquées sur `karim_cut_db` le 02/01/2027 (effectifs identiques avant et après).
- Lancer `php artisan reverb:start` et `php artisan schedule:work` ; en production, HTTPS et
  serveur TURN (`docs/INSTALLATION.md` §2.10).

## Intervention précédente — Notifications en haut à droite et Gmail (30/12/2026)

**Date : 30/12/2026**
**Type :** **Notifications d'action en haut à droite et envoi des e-mails par Gmail.**
**Demande :** « configurer l'envoi des e-mails avec Gmail ; les notifications lorsqu'on effectue
une action sont en bas à droite et pas bien visibles : mettez-les en haut à droite ».

### Tâches terminées — notifications et Gmail

- **Notifications d'action en haut à droite** (`KcToaster`, `KcToast`, `utils/toaster.js`) :
  sous la barre supérieure au lieu du coin inférieur droit ; carte pleine avec liseré de
  couleur, icône et titre ; 6 s, 8 s pour une alerte, 10 s pour une erreur ; pause au survol et au
  focus ; quatre messages au plus, sans doublon.
- **Envoi par Gmail préparé** dans `.env` (`MAIL_MAILER=smtp`, `smtp.gmail.com`, port 587) ;
  ancienne configuration sauvegardée dans `.env.backup` (ignoré par Git). L'adresse Gmail et le
  mot de passe d'application restent à saisir par le responsable ; sans eux, Gmail ferme la
  connexion (constaté avec `karimcut:tester-email`).

### Envoi Gmail — validé le 30/12/2026

- Identifiants saisis par le responsable dans `.env` (non versionné). Premier essai refusé par
  Gmail (code 535 : mot de passe du compte au lieu d'un mot de passe d'application) ; second
  essai bloqué parce que le mot de passe d'application contenait les espaces affichés par
  Google (`.env` illisible, application arrêtée) ; espaces retirés.
- `php artisan karimcut:tester-email` : message remis à Gmail, **reçu par le responsable**.
- ⚠️ Le message d'erreur du lecteur `.env` a affiché le mot de passe d'application en clair
  pendant la session : il est recommandé de le révoquer et d'en créer un nouveau.
- Rappel : coller le mot de passe d'application **sans espaces** dans `MAIL_PASSWORD`.

## Intervention précédente — Vérification de l'adresse e-mail (29/12/2026)

**Date : 29/12/2026**
**Type :** **Vérification de l'adresse e-mail.**
**Demande :** « faites une bonne mise à jour de l'implémentation de la vérification de l'adresse
e-mail ; je ne reçois pas d'e-mail de vérification, ni de lien ».
**Cause :** `MAIL_MAILER=log` dans `.env` : les e-mails sont écrits dans
`storage/logs/laravel.log` (24 liens de vérification y figuraient), jamais envoyés. Aucun
serveur SMTP n'est configuré.

### Tâches terminées — vérification d'adresse

- **E-mail de vérification à la marque** : `App\Notifications\VerificationAdresseEmail`, en
  français ou en anglais selon la langue active, avec la durée de validité du lien ; textes du
  gabarit Laravel traduits (`lang/fr.json`).
- **Renvoi honnête** : `User::envoyerEmailVerification()` dit si l'envoi a réussi ; en cas
  d'échec, la page affiche une erreur au lieu de « lien envoyé ».
- **Page de vérification** : adresse destinataire, lien « Modifier mon adresse », durée de
  validité, et en développement un encadré signalant que les e-mails ne partent pas.
- **Changement d'adresse** dans le profil : un nouveau lien part aussitôt.
- **Confirmation** : message de réussite après le clic sur le lien.
- **Diagnostic** : commande `php artisan karimcut:tester-email adresse` (mode d'envoi, serveur,
  erreur exacte ; jamais d'identifiant).
- **Documentation** : configuration SMTP dans `docs/INSTALLATION.md` §2.8 bis.
- **Tests** : `VerificationAdresseEmailTest` (10 tests).

### Point à valider par le responsable — vérification d'adresse

- Renseigner un serveur SMTP dans `.env` (le code est prêt ; voir `docs/INSTALLATION.md`
  §2.8 bis), puis `php artisan karimcut:tester-email`.

## Intervention précédente — Abonnements, aperçu et tableaux de bord (29/12/2026)

**Date : 29/12/2026**
**Type :** **Abonnements (prix, échéances, paiement Mobile Money préparé), aperçu de la fiche et
tableaux de bord.**
**Demande :** (1) paiement de l'abonnement par MTN ou Orange Money avec activation automatique
à la réception ; (2) aperçu de la fiche du professionnel réorganisé ; (3) fonctionnement des
abonnements côté Super Admin, échéances, prix 3 000 / 5 000 / 10 000 FCFA ; réorganisation de
tous les tableaux de bord.
**Décisions du responsable (22/12/2026) :** paiement automatique **préparé mais désactivé**
tant qu'aucun compte marchand n'est fourni ; prix Essentiel 3 000, Pro 5 000, Premium
10 000 FCFA.
**Aucune donnée modifiée.** La migration additive `paiements_abonnement` a été **appliquée** sur
`karim_cut_db` le 29/12/2026, sur accord du responsable (effectifs identiques avant et après).

### Tâches terminées — abonnements, aperçu, tableaux de bord

- **Prix** : `config/abonnements.php` (Essentiel 3 000, Pro 5 000, Premium 10 000 FCFA) ; les
  abonnements existants gardent le prix déjà payé.
- **Paiement automatique (désactivé)** : contrat `PasserelleMobileMoney`, `MobileMoney`,
  `PaiementAbonnementController` (demande + confirmation signée et idempotente),
  `PaiementAbonnement`, migration `paiements_abonnement`, `config/mobile_money.php`, routes
  `prestataire.abonnements.paiement` et `mobile-money.notification` (exclue du CSRF, signée).
  Détail : `docs/FEATURES.md` §30.
- **Activation partagée** : `App\Support\ActivationAbonnement`, utilisée par la validation du
  Super Admin et par la confirmation de paiement (même règle : un mois à partir de l'activation).
- **Page Abonnement du professionnel** : numéros Mobile Money de la plateforme affichés, étapes
  numérotées, récapitulatif, échéance et jours restants.
- **Abonnements du Super Admin** : prix et durée de chaque formule, effectifs calculés sur tous
  les abonnements (et non plus sur la seule page affichée), colonne « Période » avec les jours
  restants.
- **Aperçu de la fiche** : bilan de la fiche (six éléments vérifiés sur les données réelles),
  fiche présentée dans un cadre « Ce que voient vos clients » ; fiche restructurée (couverture
  moins haute, navigation par sections, infos pratiques titrées, prix d'appel et note).
- **Tableaux de bord** : Super Admin (« À traiter », indicateurs groupés, listes courtes),
  professionnel (agenda, carte « Mon abonnement », raccourcis), client, employé et
  administration (listes alignées, grilles mobiles).
- **Test corrigé** : `PromotionTest` (offre anniversaire) échouait les jours où la réservation
  tombait un 1er janvier ; la date de première visite ne peut plus coïncider.

### Vérifications — abonnements, aperçu, tableaux de bord

- `php artisan test` → **295 tests verts** ; `vendor/bin/pint --test` → `passed`.
- Captures dans le navigateur : voir le rapport de la session.

### Point à valider par le responsable

- Choisir l'agrégateur Mobile Money et ouvrir le compte marchand pour activer le paiement
  automatique.

## Intervention précédente — Refonte UI/UX (14/12/2026)

**Date : 14/12/2026**
**Type :** **Refonte UI/UX « KARIM-CUT Signature Experience »** de l'interface existante
(demande : « PROMPT MASTER 3.0 — KARIM-CUT WORLD CLASS UI/UX DESIGN »), et correction de
l'erreur « Fatal Error VirtualProtect() failed » signalée le 14/12/2026.
**Aucune migration, aucune donnée modifiée, aucune dépendance ajoutée, aucun changement de
framework.** Rien n'est encore commité.

### Tâches terminées — refonte

- [x] **Identité** : palettes Ivory Luxury et Obsidian Luxury, motif du peigne, polices locales.
- [x] **Navigation** : barre latérale groupée, barre du bas sur mobile, un seul titre par page.
- [x] **Toutes les interfaces** : public, authentification, client, professionnel, employé,
      administration, super administration, messagerie, notifications, profil, pages d'erreur.
- [x] **Défauts trouvés et corrigés** : erreur 500 de l'administration sans avis, récapitulatif
      de réservation à 0 FCFA, favoris bloqués, notifications et 404 non traduites, montants
      écrits de deux façons, débordements sur petit écran.
- **Corrections côté serveur, limitées et justifiées** :
  - `AdminDashboardController` : `['note'] ?? null` (erreur 500 sans avis) ;
  - `ReviewController` : dates par `Libelle::dateHeure()` (mois en anglais) ;
  - `ClientDashboardController` : notifications retraduites dans la langue du lecteur ;
  - `AbonnementController` : avantages et période des offres traduits ;
  - `routes/web.php` : `Route::fallback(fn () => abort(404))`, pour que la 404 suive la langue ;
  - `AppServiceProvider` : `Vite::prefetch()` retiré (136 requêtes à l'accueil, 31 ensuite) ;
  - modèles de rappel et de promotion : émoji retirés (les messages déjà envoyés sont inchangés).

### Erreur « VirtualProtect() failed » (14/12/2026)

- **Cause** : les serveurs PHP de recette lancés pendant la refonte partageaient le cache
  OPcache du serveur de l'utilisateur avec une taille différente (96 Mo contre 128 Mo) ; sous
  Windows, le second serveur ne peut pas se rattacher au cache et s'arrête. Reproduit, puis
  disparu une fois ces serveurs arrêtés.
- **Corrigé** : les serveurs de recette utilisent un `opcache.cache_id` distinct. `php.ini`
  n'a pas été modifié.
- **Effets associés** : MySQL n'était pas démarré (redémarré) ; un `public/hot` périmé, laissé
  par l'arrêt de `npm run dev`, aurait donné une page blanche (supprimé).

### Vérifications — refonte

- `php artisan test` → **285 tests / 1876 assertions verts** ; `vendor/bin/pint --test` →
  `passed` ; `npm run build` réussi.
- Navigateur : parcours fonctionnel 22/22 ; balayage de 45 pages à 9 largeurs (405 états) sans
  anomalie en français ; axe-core sans violation ; Lighthouse mesuré. Détail et limites :
  `KARIM_CUT_TEST_REPORT.md`.

### Fichiers touchés — refonte

- **Socle** : `resources/css/app.css`, `tailwind.config.js`, `resources/views/app.blade.php`,
  `resources/js/app.js`, `public/fonts/`, `public/images/marque/`, `public/favicon.svg`.
- **Interface** : 7 composants ajoutés (`KcMonogram`, `KcMedia`, `KcSalonCard`, `KcFicheSalon`,
  `KcNavList`, `KcBottomNav`, `KcTooltip`), la plupart des autres `Kc*` repris, les trois layouts,
  les 48 pages, `navigation.js`, `statut.js`, `role.js`, `currency.js`.
- **Vues d'erreur** : `generic.blade.php` et `403`, `404`, `419`, `429`, `500`, `503`.
- **Serveur (petites corrections, justifiées ci-dessus)** : `AdminDashboardController`,
  `ReviewController`, `ClientDashboardController`, `AbonnementController`,
  `PrestataireRelanceController`, `PromotionNotification`, `RappelRendezVousNotification`,
  `AppServiceProvider`, `routes/web.php` (`Route::fallback`).
- **Traductions** : `lang/{fr,en}/ui.php`, `pages/admin.php`, `pages/client.php`,
  `pages/prestataire.php`.
- **Tests** : `tests/Feature/AdminEspaceTest.php` *(ajouté)*, `tests/Feature/LocaleTest.php`.
- **Documentation** : quatre documents à la racine (`DESIGN_SYSTEM_KARIM_CUT.md`,
  `KARIM_CUT_UI_UX_AUDIT.md`, `KARIM_CUT_CHANGELOG.md`, `KARIM_CUT_TEST_REPORT.md`),
  `KARIM_CUT_UI_UX_DOCUMENTATION.md` marqué historique, `docs/ARCHITECTURE.md`,
  `docs/FEATURES.md`, `docs/CHANGELOG.md`, `docs/PROGRESS.md`.

## Intervention précédente — Revenus, commission Modèle A, abonnements, relances et promotions (12/12/2026)

**Date : 12/12/2026**
**Type :** **Revenus du professionnel, encaissement cash, commission Modèle A, actions
d'abonnement, relances et promotions** (demande, dans l'ordre : « corriger d'abord le revenu
affiché au professionnel et lui donner le bouton d'encaissement cash ; puis trancher le sort de
la commission sur canal direct ; ensuite les actions d'abonnement manquantes (prolonger, changer
de formule) ; enfin les relances et les promotions, qui sont des pans entiers à construire »).
**Portée (relevée sur le commit `1b3e143`) :** 9 contrôleurs **modifiés** et 2 **ajoutés**,
1 modèle **modifié** et 3 **ajoutés**, 1 politique **modifiée**, 2 classes de support **modifiées**
et 2 **ajoutées**, 3 migrations **ajoutées**, 4 notifications **ajoutées**, 2 pages Vue
**ajoutées** et 6 **modifiées**, 8 fichiers de langue **modifiés**, 4 fichiers de test **ajoutés**
et 4 **modifiés**.
**Aucune donnée existante modifiée ou supprimée, aucun changement de framework, aucun appel à
une API marchande.**

### Diagnostic — ce qui bloquait

- **Le revenu du professionnel était sous-estimé** : il était calculé par `SUM(montant_net)` sur
  tous ses paiements. Or `montant_net` est le montant **après commission** : sur un règlement au
  salon, le professionnel a reçu la **totalité** du montant, et le code retenait un montant
  amputé d'une commission qui n'a jamais été prélevée.
- **Aucun bouton d'encaissement cash côté professionnel** : seul le client pouvait déclarer un
  règlement au salon, depuis « Mes commandes ». Le professionnel, qui encaisse réellement
  l'argent, n'avait aucun moyen de l'enregistrer.
- **Le sort de la commission sur canal direct n'était pas tranché** : le code calculait une
  commission sur les deux canaux, et les écrans d'administration l'affichaient comme de l'argent
  en banque.
- **Les actions d'abonnement manquaient** : le Super Admin ne pouvait que valider ou refuser une
  demande — ni prolonger une période, ni changer de formule.
- **Les relances et les promotions n'existaient pas** : deux pans entiers, de la table au
  contrôleur, de l'interface à la règle métier.

### Tâches terminées

- [x] **Vague 1 — Revenu réel et encaissement cash**
      - `App\Support\RevenusProfessionnel` (`calculer()`, `revenuPaiement()`,
        `commissionApplicable()`) : mesure du revenu **canal par canal**. Les paiements au canal
        nul (antérieurs à l'ajout du canal) sont traités comme des règlements directs.
      - `PaiementController::storePrestataire()` + route
        `POST /prestataire/commandes/{commande}/paiement` : encaissement au salon par le
        professionnel. Montant recalculé côté serveur, moyen de paiement validé contre la
        liste blanche, référence et statut produits par le serveur, canal forcé à `direct`,
        commande relue sous verrou, politique `PaiementPolicy::encaisser()`.
      - `CashPaymentRecordedNotification` : le client est prévenu.
      - Écrans du professionnel (tableau de bord, « Mes paiements ») et écrans d'administration
        alignés sur la même source.
- [x] **Vague 2 — Commission sur canal direct (Modèle A)**
      - `CommissionPlateforme::repartition(Commande $commande, string $canal)` : commission nulle
        sur `direct`, commission sur `montant_total` sur `collecteur`. Le taux reste figé sur la
        commande.
      - Les deux points d'entrée (`PaiementController::store()` et
        `CollecteurPaiementController::store()`) passent désormais **explicitement** leur canal.
      - « Commissions à recouvrer » devient « Règlements au salon » ; le net à reverser ne
        compte que le canal `collecteur`.
- [x] **Vague 3 — Actions d'abonnement**
      - `SuperAdminAbonnementController::prolonger()` (1 à 24 mois ; renouvellement d'un
        abonnement échu, prolongation d'un abonnement actif ; offre gratuite exclue).
      - `SuperAdminAbonnementController::changerFormule()` (formules issues de
        `config('abonnements.plans')`, montant recalculé par le serveur, période repartant du
        jour, autres abonnements actifs du compte clos).
      - `AbonnementModifieNotification` : le professionnel est prévenu dans les deux cas.
- [x] **Vague 4a — Relances de rendez-vous**
      - `PrestataireRelanceController` (`index()`, `store()`), table `relances`, page
        `Prestataire/Relances.vue`, bouton « Relancer » aussi sur la liste des commandes.
      - La plateforme compose le message ; le professionnel le complète (300 caractères max).
      - Garde-fous serveur : un seul rappel par commande et par jour, réservations encore
        ouvertes et à venir uniquement.
      - `RappelRendezVousNotification`.
- [x] **Vague 4b — Promotions (spec §26)**
      - `App\Support\PromotionApplicabilite` : moteur de règles **côté serveur** (activité,
        prestation, période, nouveau client, anniversaire, heures creuses, plafonds). Chaque
        refus porte une raison explicite.
      - `Promotion`, `PromotionUsage`, `Relance` (modèles), table `promotions` +
        `promotion_usages`, colonnes `commandes.promotion_id` et `commandes.remise`.
      - `ReservationBooking` recalcule la remise, la fige sur la commande et écrit l'usage
        **dans la même transaction**. La commission est calculée sur le montant **réduit**.
      - `PrestatairePromotionController` (CRUD + statistiques réelles), page
        `Prestataire/Promotions.vue`, `PromotionNotification`.
      - Côté client : page de réservation (liste des promotions applicables recalculée par le
        serveur + saisie d'un code) et route
        `GET /prestataires/{prestataire}/promotions`.
      - Suppression : une promotion **utilisée** est **désactivée**, une promotion inutilisée est
        supprimée.
- [x] **Documentation** — `docs/FEATURES.md` (§25 à §29, table §15 corrigée),
      `docs/DATABASE.md` (3 tables + 2 colonnes, §0 et §6 mis à jour),
      `docs/ARCHITECTURE.md` (2 classes de support, migrations, modèle de données),
      `docs/SECURITY.md` (§ 3 ter + points 26 à 30 du tableau de priorité),
      `docs/DEVELOPMENT_PLAN.md` (vague 4 livrée), `docs/CHANGELOG.md`, `docs/PROGRESS.md`.

### Vérifications

- `php artisan test` → **281 tests / 1834 assertions verts** (durée 91,31 s).
- `php artisan test --filter=PromotionTest` → **29 tests / 132 assertions verts**.
- `vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}`.
- `npm run build` → build Vite réussi (`Reservation-DAB0iRnT.js` 19,71 kB).
- `php artisan migrate --pretend` → SQL vérifié : **3 `CREATE TABLE`, 2 `ALTER TABLE ADD COLUMN`,
  aucun `DROP`**, aucune donnée existante touchée.
- `php artisan migrate --force` → les 3 migrations du 12/12/2026 **appliquées** sur `karim_cut_db`
  (`migrate:status` → *Ran*). Effectifs relevés **après** la migration : **10 utilisateurs,
  3 commandes, 2 paiements, 1 abonnement, 7 prestations** ; les 3 tables neuves sont vides. Aucun
  relevé n'avait été fait avant la migration.

### Point à valider par le responsable

- **Aucun.** Les trois migrations du 12/12/2026 ont été **appliquées** sur la base de
  développement le 12/12/2026, sur accord explicite du responsable : les pages « Relances » et
  « Promotions » ont été vérifiées dans un navigateur le 13/12/2026 (voir
  `KARIM_CUT_TEST_REPORT.md` à la racine).

### Fichiers touchés

- **Contrôleurs** : `app/Http/Controllers/PaiementController.php`,
  `app/Http/Controllers/PrestatairePromotionController.php` *(ajouté)*,
  `app/Http/Controllers/PrestataireRelanceController.php` *(ajouté)*,
  `app/Http/Controllers/SuperAdminAbonnementController.php`,
  `app/Http/Controllers/ClientDashboardController.php`,
  `app/Http/Controllers/CollecteurPaiementController.php`,
  `app/Http/Controllers/PrestataireDashboardController.php`,
  `app/Http/Controllers/SuperAdminDashboardController.php`,
  `app/Http/Controllers/SuperAdminPaiementController.php`,
  `app/Http/Controllers/SuperAdminProfessionnelController.php`,
  `app/Http/Controllers/SuperAdminReglageController.php`
- **Support** : `app/Support/RevenusProfessionnel.php` *(ajouté)*,
  `app/Support/PromotionApplicabilite.php` *(ajouté)*,
  `app/Support/CommissionPlateforme.php`, `app/Support/ReservationBooking.php`
- **Modèles** : `app/Models/Promotion.php` *(ajouté)*, `app/Models/PromotionUsage.php` *(ajouté)*,
  `app/Models/Relance.php` *(ajouté)*, `app/Models/Commande.php`
- **Politique** : `app/Policies/PaiementPolicy.php` (ability `encaisser`)
- **Notifications** : `app/Notifications/CashPaymentRecordedNotification.php` *(ajouté)*,
  `app/Notifications/AbonnementModifieNotification.php` *(ajouté)*,
  `app/Notifications/PromotionNotification.php` *(ajouté)*,
  `app/Notifications/RappelRendezVousNotification.php` *(ajouté)*
- **Migrations** : `database/migrations/2026_12_12_090000_create_relances_table.php` *(ajouté)*,
  `database/migrations/2026_12_12_100000_create_promotions_tables.php` *(ajouté)*,
  `database/migrations/2026_12_12_100100_add_promotion_to_commandes_table.php` *(ajouté)*
- **Routes** : `routes/web.php`, `resources/js/utils/navigation.js`
- **Interface** : `resources/js/Pages/Prestataire/Promotions.vue` *(ajouté)*,
  `resources/js/Pages/Prestataire/Relances.vue` *(ajouté)*,
  `resources/js/Pages/Prestataire/Commandes.vue`, `resources/js/Pages/Prestataire/Paiements.vue`,
  `resources/js/Pages/Client/Reservation.vue`, `resources/js/Pages/Client/Commandes.vue`,
  `resources/js/Pages/SuperAdmin/Abonnements.vue`, `resources/js/Pages/SuperAdmin/Paiements.vue`
- **Langues** : `lang/{fr,en}/ui.php`, `lang/{fr,en}/pages/client.php`,
  `lang/{fr,en}/pages/prestataire.php`, `lang/{fr,en}/pages/superadmin.php`
- **Tests** : `tests/Feature/PromotionTest.php` *(ajouté)*,
  `tests/Feature/RelanceTest.php` *(ajouté)*,
  `tests/Feature/PrestatairePaiementTest.php` *(ajouté)*,
  `tests/Feature/SuperAdminAbonnementTest.php` *(ajouté)*,
  `tests/Feature/PaiementEspecesTest.php`, `tests/Feature/ReservationReliabilityTest.php`,
  `tests/Feature/SecurityHardeningTest.php`, `tests/Feature/SuperAdminPaiementTest.php`
- **Documents** : `docs/FEATURES.md`, `docs/DATABASE.md`, `docs/ARCHITECTURE.md`,
  `docs/SECURITY.md`, `docs/DEVELOPMENT_PLAN.md`, `docs/CHANGELOG.md`, `docs/PROGRESS.md`

---

## Intervention précédente — Réservation, règlement au salon et suivi des commissions par canal (26/11/2026)

**Date : 26/11/2026**
**Type :** **Réservation, règlement au salon et suivi des commissions par canal**
(demande : « je ne peux pas faire une réservation, aucun bouton d'actions et pour le paiement ?
comment le super admin fait pour avoir un pourcentage quand le client paie en cash ? »).
**Portée :** 7 fichiers **modifiés** (2 contrôleurs, 4 pages Vue, 2 fichiers de langue),
1 fichier de test **ajouté**, 2 fichiers de test **mis à jour**, 3 documents **mis à jour**.
**Aucune route ajoutée, aucun modèle, aucune migration, aucune donnée, aucun changement de
framework.**

### Diagnostic — les trois questions du responsable

- **« Pourquoi je ne peux pas réserver ? aucun bouton d'actions »** — le bouton « Réserver »
  existait **uniquement sur la fiche** du professionnel (`Client/PrestataireProfil.vue`), rendu
  seulement pour une session de rôle `client`. Sur les **listes** (résultats de recherche et
  « prestataires recommandés » du tableau de bord client), les services étaient affichés **sans
  aucun bouton d'action**. Le parcours serveur était déjà fonctionnel : vérifié par test
  d'intégration (fiche → formulaire → création de commande ; un prestataire reçoit bien un 403).
- **« Aucun bouton de paiement »** — la route `POST client/commandes.paiement.store` acceptait
  déjà `cash` / `especes` et calculait la commission, mais **aucun code Vue ne l'appelait** : le
  parcours existait, il était invisible. Seul le « Payer » via le **collecteur** était exposé.
- **« Comment le Super Admin récupère son pourcentage sur un paiement cash ? »** — sur le canal
  `direct`, l'argent ne passe **jamais** par la plateforme et **aucun reversement** n'est créé
  (seul le parcours collecteur en crée un). Mais les écrans du Super Admin additionnaient la
  commission de **tous** les paiements : une commission due était affichée comme de l'argent
  encaissé.

### Tâches terminées

- [x] **Bouton « Réserver » sur les listes** (`Client/Rechercher.vue`, `Client/Dashboard.vue`) —
      cartes de résultats, tableau de recherche et cartes du tableau de bord client. Conditionné par
      `auth.user.role === 'client'`.
- [x] **Bouton « Payé au salon »** (`Client/Commandes.vue`) — version tableau et version mobile,
      précédé d'une **modale de confirmation**, appelant la route existante avec `moyen_paiement =
      'especes'`. Le serveur reste maître (statut, référence, commission au taux figé, commande
      confirmée, un seul paiement par commande).
- [x] **Agrégats séparés par canal** (`SuperAdminPaiementController.php`,
      `SuperAdminDashboardController.php`) — *Montant encaissé par la plateforme*, *Commissions
      encaissées* (`canal = collecteur`) et *Commissions à recouvrer* (`canal = direct`).
      Suppression des agrégats `summary.commissions` et `summary.commissions_mois`, remplacés par
      `summary.commissions_encaissees`, `summary.commissions_encaissees_mois` et
      `summary.commissions_a_recouvrer`. Le **net à reverser** ne compte plus que le canal
      `collecteur` : sur un règlement direct, la plateforme n'a jamais détenu la somme.
- [x] **Libellés FR / EN** (`lang/{fr,en}/pages/superadmin.php`, `lang/{fr,en}/pages/client.php`,
      `lang/{fr,en}/ui.php`) — six indicateurs, le bouton « Payé au salon », sa confirmation et son
      message d'erreur.
- [x] **Icône du 7ᵉ KPI** (`SuperAdmin/Dashboard.vue`) — `statIcon()` ne couvrait que six indices ;
      `HandCoins` complète la liste pour les commissions à recouvrer.
- [x] **Tests** — `tests/Feature/PaiementEspecesTest.php` (nouveau, 4 tests) ; mise à jour de
      `tests/Feature/SuperAdminPaiementTest.php` (nouveau test « split by canal ») et de
      `tests/Feature/SuperAdminFinanceTest.php` (canal explicite + KPI 6).

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **229 tests / 1529 assertions** (code de sortie 0).
- `npm run build` ✅ — build Vite sans erreur (code de sortie 0).
- `tests/Feature/PaiementEspecesTest.php` — 4 tests / 76 assertions, exécutés isolément ✅.
- Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework.

### Décision métier à trancher par le responsable

- Le cahier des charges (spec §19, **Modèle A — paiement au salon**) prévoit que la plateforme
  **ne prenne pas de commission** sur ce mode de paiement et que son revenu provienne des
  **abonnements** des professionnels. Le code actuel **constate** la commission due et l'affiche
  comme « à recouvrer », mais **ne prélève rien** et **ne crée aucun reversement** sur ce canal.
- Deux options : **(a)** abandonner la commission sur le règlement au salon (conformité au Modèle A),
  ou **(b)** l'exiger en pratique, ce qui suppose un recouvrement manuel auprès du professionnel et
  un circuit de reversement pour le canal `direct` — aujourd'hui inexistant.
- **Aucune des deux n'a été implémentée** : le choix appartient au responsable. Voir
  `docs/FEATURES.md` §24.4.

### Fichiers touchés

- `app/Http/Controllers/SuperAdminPaiementController.php`
- `app/Http/Controllers/SuperAdminDashboardController.php`
- `resources/js/Pages/Client/Rechercher.vue`
- `resources/js/Pages/Client/Dashboard.vue`
- `resources/js/Pages/Client/Commandes.vue`
- `resources/js/Pages/SuperAdmin/Paiements.vue`
- `resources/js/Pages/SuperAdmin/Dashboard.vue`
- `lang/fr/pages/client.php`, `lang/en/pages/client.php`
- `lang/fr/pages/superadmin.php`, `lang/en/pages/superadmin.php`
- `lang/fr/ui.php`, `lang/en/ui.php`
- `tests/Feature/PaiementEspecesTest.php` (nouveau)
- `tests/Feature/SuperAdminPaiementTest.php`, `tests/Feature/SuperAdminFinanceTest.php`
- `docs/FEATURES.md` (§3, §7, §8, §12, §24), `docs/CHANGELOG.md`, `docs/PROGRESS.md`

---

## Intervention précédente — Audit Markdown : les 12 documents Markdown du dépôt passent le linter (26/11/2026)

**Date : 26/11/2026**
**Type :** **Audit Markdown — les 12 documents Markdown du dépôt passent le linter**
(demande : « verifier les autres documents du markdaw du depot »).
**Portée :** 12 documents Markdown **modifiés**, 1 fichier de configuration **ajouté**
(`.markdownlint.json`), `.vscode/settings.json` **versionné**, `.gitignore` **modifié**.
**Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework.**

### Tâches terminées — audit Markdown

- [x] **Analyse par le moteur réel** — les documents ont été vérifiés avec l'extension VS Code
      `markdownlint` 0.63.0 (markdownlint 0.42.2), le moteur exact qui affiche les
      avertissements dans l'éditeur. Les règles ambiguës (`MD028`, `MD036`, `MD038`, `MD024`,
      `MD025`) ont été établies par sondage du moteur avant toute correction.
- [x] **Corrections de forme** — lignes vides autour des titres, des listes et des blocs de
      code ; blocs de code sans langage déclaré (`text`) ; tableaux à style de séparateur et à
      nombre de colonnes incohérents ; espaces accidentels dans un code inline et code inline à
      accents graves imbriqués (`docs/DATABASE.md`) ; emphase utilisée en guise de titre
      (`KARIM_CUT_UI_UX_DOCUMENTATION.md`, `cahier-des-charges.md`) ; liste imbriquée indentée
      sur 4 espaces au lieu de 2 (`cahier-des-charges.md`).
- [x] **Citations consécutives** — une ligne vide entre deux citations `>` était signalée.
      Les cinq sites concernés (`docs/ARCHITECTURE.md`, `docs/FEATURES.md`,
      `docs/DEVELOPMENT_PLAN.md`, `docs/DATABASE.md` ×2) sont corrigés : la ligne vide est
      remplacée par une ligne `>`, ce qui réunit les deux citations en un seul encadré tout en
      conservant leur séparation en paragraphes.
- [x] **`cahier-des-charges.md` : un seul titre de niveau 1** — le document en comptait 48
      (les 47 sections numérotées et le cahier des charges annexé). Les sections passent au
      niveau 2 et leurs sous-titres aux niveaux 3 et 4 ; seul `# KARIM-CUT` reste au niveau 1.
      **Le texte, l'ordre et le contenu sont inchangés** ; seules les étiquettes de niveau ont
      été descendues.
- [x] **Titres en double (MD024)** — le changelog répète volontairement `### Corrigé`,
      `### Ajouté`, `### Vérifications` sous chaque version (format *Keep a Changelog*) : ce
      sont des titres frères de sections différentes, pas des doublons. Le réglage
      `siblings_only` est activé dans `.markdownlint.json` et dans `.vscode/settings.json`,
      plutôt que de renommer les titres concernés.
      **À savoir :** l'extension VS Code n'utilise que le réglage `markdownlint.config` de
      `.vscode/settings.json` (elle ne lit pas `.markdownlint.json` pour le document courant).
      `.vscode/settings.json` est donc **versionné** — `.gitignore` n'ignore plus que le reste
      du dossier `.vscode/` — et `.markdownlint.json` reste la référence pour markdownlint-cli2
      et la CI.

### Vérifications — audit Markdown

- Analyse par le **moteur réel** : **zéro avertissement** sur les 12 fichiers Markdown du
  dépôt (`README.md`, `KARIM_CUT_UI_UX_DOCUMENTATION.md`, `cahier-des-charges.md` et les neuf
  documents de `docs/`).
- `C:/xampp/php/php.exe artisan test` ✅ — **224 tests / 1427 assertions** (code de sortie 0).
- Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework.

---

## Intervention précédente — Déconnexion : le bouton « Précédent » du navigateur ne réaffiche plus le compte (26/11/2026)

**Date : 26/11/2026**
**Type :** **Sécurité — déconnexion : le bouton « Précédent » du navigateur ne réaffiche plus le
compte connecté** (demande : « lorsque je me déconnecte et que je fais le retour sur le
navigateur, il doit me demander de me reconnecter »).
**Portée :** 4 fichiers applicatifs **modifiés** (`AuthenticatedSessionController`,
`SecurityHeaders`, `ProfileController`, `EnsureAccountIsActive`), 1 fichier front **modifié**
(`resources/js/app.js`), 2 fichiers de test **modifiés**, 3 documents **mis à jour**.
**Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework.**

### Tâches terminées — déconnexion

- [x] **Diagnostic (lu dans le source d'Inertia, pas supposé)** — la déconnexion invalidait bien
      la session côté serveur (`Auth::logout()`, `session()->invalidate()`,
      `regenerateToken()`) : le défaut était **entièrement côté client/historique**. Le client
      Inertia (`@inertiajs/core` 2.3.28) conserve la page entière — props `auth.user` comprises —
      dans `window.history.state`, et son gestionnaire `popstate` la restaure **sans requête au
      serveur** (`page.setQuietly()`). La redirection SPA `302` renvoyée par la déconnexion
      laissait donc cette page en place : le bouton « Précédent » réaffichait le compte.
- [x] **Déconnexion** — `AuthenticatedSessionController::destroy()` renvoie désormais, pour les
      requêtes Inertia, une **réponse « location visit »** (`409` + `X-Inertia-Location`) : le
      client recharge la page en entier, ce qui détruit l'état d'historique. Le retour arrière
      suivant repasse par le serveur, qui — session invalidée — redirige vers `/login`.
      Les requêtes non-Inertia (formulaire HTML) sont **inchangées** (`302` vers `/`).
- [x] **Cache du navigateur** — `SecurityHeaders` pose désormais
      `Cache-Control: no-store, no-cache, must-revalidate, private` (+ `Pragma: no-cache`,
      `Expires: 0`) sur les réponses **authentifiées** : le document HTML du compte ne peut plus
      être conservé par le cache HTTP ni par le « bfcache ». Les pages publiques ne sont pas
      concernées et restent admissibles au cache.
- [x] **Garde-fou client (« bfcache »)** — `resources/js/app.js` surveille `pageshow` : un
      document authentifié restauré depuis le « bfcache » (`event.persisted`) déclenche un
      rechargement complet, qui revalide la session côté serveur.
- [x] **Les deux autres cas qui invalident la session** — la suppression du compte
      (`ProfileController::destroy()`) et le blocage d'un compte suspendu
      (`EnsureAccountIsActive`) ont reçu le même traitement (réponse « location visit » pour les
      requêtes Inertia). L'erreur de suspension reste affichée sur la page de connexion.
- [x] **Tests de non-régression** — 5 tests ajoutés (`AuthenticationTest` ×3,
      `SecurityHardeningTest` ×2) : réponse `409` + `X-Inertia-Location` à la déconnexion,
      redirection vers `/login` après déconnexion, déconnexion d'un compte suspendu (message de
      suspension toujours affiché), `no-store` sur une réponse authentifiée, absence de
      `no-store` sur une réponse publique.

### Vérifications — déconnexion

- `C:/xampp/php/php.exe artisan test` ✅ — **224 tests / 1427 assertions** (33 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter="logout|protected_page|browser_cache|public_pages|suspended"` ✅ — **6 tests / 19 assertions**.
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `npm run build` ✅ — **56 s**, code de sortie 0.
- Diagnostics de l'éditeur sur l'ensemble du projet ✅ — aucune erreur.
- ⚠️ **Non vérifié dans un navigateur** : le comportement du bouton « Précédent » ne se constate
  qu'à l'usage. Les tests vérifient la **réponse du serveur**, pas le navigateur lui-même. Une
  vérification manuelle reste à faire sur le serveur de développement (le serveur Vite de
  développement avait été arrêté : il faut le relancer avant le test à l' navigateur).

---

## Intervention précédente — Correction du diagnostic « Undefined method 'favoris' » (25/11/2026)

**Date : 25/11/2026**
**Type :** **Correction du diagnostic « Undefined method 'favoris' »** (demande : « corriger
l'erreur favoris dans `ClientDashboardController.php:248` »).
**Portée :** 1 contrôleur **modifié** (`ClientDashboardController`), 1 fichier de test
**modifié** (`tests/Feature/FavorisTest.php`), 2 documents **mis à jour**.
**Aucune route, aucun modèle, aucune migration, aucune donnée. Aucun changement de
comportement à l'exécution.**

### Tâches terminées — diagnostic « Undefined method 'favoris' »

- [x] **Diagnostic « Undefined method 'favoris' »** — `ClientDashboardController::estFavori()`
      annotait `$user = Auth::user();` sans préciser le modèle concret, puis appelait
      `$user->favoris()`. Le type inféré par les analyseurs statiques est
      `Authenticatable|null`, sur lequel la méthode `favoris()` — définie sur
      `App\Models\User` — n'existe pas : la méthode était donc signalée comme inexistante.
      C'était le **seul** appel à `Auth::user()` du dépôt qui n'annotait pas le type, tous
      les autres suivant la convention `/** @var User $user */`.
      L'annotation `/** @var User|null $user */` a été ajoutée : le diagnostic ne peut plus
      réapparaître et **le code reste identique à l'exécution**.
      **À noter :** aucun `Undefined method` n'existe dans `storage/logs/laravel.log` —
      l'erreur n'a jamais existé à l'exécution, c'était un diagnostic d'analyse statique.
- [x] **Couverture de la branche « visiteur »** — la fiche publique d'un professionnel est
      accessible sans connexion ; `estFavori()` traitait déjà ce cas, mais aucun test ne
      l'affirmait. Le test `test_un_visiteur_voit_la_fiche_publique_sans_favori` vérifie
      désormais que le visiteur reçoit `est_favori = false`, sans erreur.

### Vérifications — diagnostic « Undefined method 'favoris' »

- `C:/xampp/php/php.exe artisan test` ✅ — **219 tests / 1412 assertions** (59 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=FavorisTest` ✅ — **11 tests / 69 assertions**.
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- Diagnostics de l'éditeur sur l'ensemble du projet ✅ — aucune erreur.

---

## Vérification complète de l'application (25/11/2026)

**Type :** **Contrôle qualité** — suite de tests complète, compilation du front et
vérification de l'application réellement servie (routes, rendu, i18n, ressources).
**Aucune modification de code, aucune donnée, aucune migration.**

### Contrôles

- `artisan test` ✅ — **219 tests / 1412 assertions** (125 s, code de sortie 0).
- `vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `check_keys.php` ✅ — 1639 clés FR / 1639 clés EN.
- `artisan migrate:status` ✅ — **toutes les migrations « Ran »**, aucune en attente.
- `npx vite build` ✅ — build vert (1 min 06 s), `public/build/manifest.json` produit.
- `artisan route:list` ✅ — **148 routes**.

### Vérification de l'application servie

- **Routes publiques** : `/` 200, `/professionnels` 200, `/professionnels?q=barbier` 200,
  `/professionnels/{id}` 200, `/login` 200, `/register` 200. `POST /langue` → 302 puis page
  servie en anglais (`locale = en`). Les pages protégées (`/dashboard`,
  `/client/dashboard`, `/prestataire/dashboard`, `/super-admin/dashboard`,
  `/super-admin/utilisateurs`, `/super-admin/categories`, `/client/favoris`) répondent
  **302** pour un visiteur : la redirection vers la connexion fonctionne.
- **Ressources** : `/build/assets/app-*.js` servi en **200** (305 Ko) depuis le build ;
  serveur Vite dev `/@vite/client` et `/resources/js/app.js` en **200**.
- **Rendu Inertia** : `id="app"` présent, composant `Client/PrestataireProfil` et prop
  `est_favori = false` sur la fiche publique.
- **i18n** : page FR « Tableau de bord », page EN « Dashboard », **aucune** chaîne française
  résiduelle sur la page anglaise.
- **Journaux** : **aucune** nouvelle entrée dans `storage/logs/laravel.log` pendant la
  vérification (les 15 erreurs qui y figurent sont toutes antérieures au 25/11 à 11 h 30).

### Point d'attention

- `public/hot` pointe vers le serveur Vite dev (`http://127.0.0.1:5173`) : tant qu'il est
  présent, le navigateur charge les ressources **via Vite** et non via `public/build`. Le
  serveur Vite doit donc tourner (`npx vite`) pour que l'application s'affiche — sans lui,
  le HTML est servi mais le JavaScript ne l'est pas. Les deux fichiers (`public/hot`,
  `public/build`) sont ignorés par Git et ne font pas partie du dépôt.

---

## Corrections de documentation (25/11/2026)

**Type :** **Avertissements Markdown MD024** — les titres de niveau 3 de ce fichier se
répétaient d'une intervention à l'autre (« Tâches terminées », « Vérifications »,
« Limites assumées »), ce que la règle MD024 signale comme titres en double.
**Aucune modification de code, aucune donnée, aucune migration.**

### Correction apportée

- **Titres de niveau 3 rendus uniques** — 45 titres ont reçu un suffixe reprenant le sujet
  de leur section parente (« Tâches terminées — catégories et variantes »,
  « Vérifications — i18n FR / EN »). **Seules les lignes de titre ont été modifiées** :
  45 lignes changées, aucun autre contenu touché.

### Contrôles effectués

- Diagnostics de l'éditeur sur `docs/PROGRESS.md` ✅ — **aucun avertissement** : MD024,
  MD060, MD038 et MD056 sont tous traités.
- `git diff --stat` ✅ — 45 insertions / 45 suppressions sur les titres, puis 18 lignes de
  séparation de tableaux et 2 lignes dont un pipe a été échappé.
- Contrôle par script ✅ — plus aucun titre de niveau 3 en double.

### Corrections apportées aux tableaux

- **MD060** (80 occurrences) — les 18 lignes de séparation de tableaux étaient écrites
  `|---|---|`, sans l'espace attendu autour du séparateur `|`. Elles passent désormais en
  `| --- | --- |`, comme le reste des tableaux du fichier.
- **MD056** (2 occurrences) et **MD038** (1 occurrence) — un `|` non échappé à l'intérieur
  d'un code span (`sometimes|boolean`) était compté comme un séparateur de cellule : la
  ligne paraissait avoir une colonne de trop et le code span était mal interprété. Le pipe
  est désormais échappé, ce qui conserve l'affichage `sometimes|boolean` à l'écran.

Ces corrections ne changent ni le nombre de colonnes ni le contenu des tableaux : seule la
mise en forme est concernée.

---

## Intervention précédente — Correction des clés de traduction dupliquées (25/11/2026)

**Date : 25/11/2026**
**Type :** **Correction des clés de traduction dupliquées** (demande : « corrige les clés
dupliquents `action_suspend` et `action_reactivate` »).
**Portée :** 2 dictionnaires **modifiés** (`lang/{fr,en}/pages/superadmin.php`), 1 page Vue
**modifiée** (`SuperAdmin/Utilisateurs.vue`), 1 fichier de test **modifié**
(`tests/Feature/LocaleTest.php`), 2 documents **mis à jour**.
**Aucune route, aucun contrôleur, aucun modèle, aucune migration, aucune donnée. Aucun
comportement métier modifié.**

### Tâches terminées — clés de traduction dupliquées

- [x] **Clés dupliquées du dictionnaire Super Admin** — `action_suspend` et `action_reactivate`
      étaient déclarées **deux fois** dans le bloc `utilisateurs` : la première déclaration
      (forme participiale, pour la phrase « Le compte de :name (:email) sera :action. ») était
      **écrasée** par la seconde (forme infinitive, pour les boutons). PHP ne signale pas ce
      genre de doublon : le dictionnaire ne portait qu'une seule des deux valeurs, et la phrase
      de confirmation affichait « sera Réactiver. » au lieu de « sera réactivé. ».
      Les deux usages sont désormais **deux clés distinctes** — `confirm_action_suspend` /
      `confirm_action_reactivate` pour la confirmation, `action_suspend` / `action_reactivate`
      pour les boutons — et `SuperAdmin/Utilisateurs.vue` pointe sur la bonne clé.
- [x] **Non-régression** — `tests/Feature/LocaleTest.php` contrôle désormais qu'**aucun**
      dictionnaire ne contient de clé dupliquée. La détection se fait sur le **source** avec le
      tokeniseur de PHP, un niveau de tableau à la fois.

### Vérifications — clés de traduction dupliquées

- `C:/xampp/php/php.exe artisan test` ✅ — **218 tests / 1401 assertions** (31 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=LocaleTest` ✅ — **10 tests / 123 assertions**.
- **Détecteur validé** : un doublon injecté volontairement dans le dictionnaire FR fait **échouer**
  le test (3 doublons signalés) ; le fichier a ensuite été restauré et le test repasse.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les clés existent (1639 clés) /
  EN : toutes les clés existent (1639 clés) ».
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `npx vite build` ✅ — build vert (46 s, code de sortie 0).

---

## Intervention précédente — Catégories et variantes de prestations (25/11/2026)

**Date : 25/11/2026**
**Type :** **Catégories et variantes de prestations** (spec §6, §7 — termine la vague 1c du
chantier 4 : la taxonomie des catégories de prestation est créée et gérée par le Super Admin, et
une prestation peut proposer plusieurs variantes, chacune avec son propre prix et sa propre durée).
**Portée :** 2 contrôleurs **créés** (`ServiceVariantController`, `SuperAdminCategorieController`),
2 modèles **créés** (`Categorie`, `ServiceVariant`), 1 modèle **modifié** (`Service`), 1 classe de
support **modifiée** (`ReservationBooking`), 2 contrôleurs **modifiés** (`ClientDashboardController`,
`PrestataireDashboardController`), 1 classe de support **modifiée** (`PrestataireFiche`), **1
migration ajoutée** (strictement additive), **8 routes ajoutées**, **1 page Vue créée**
(`SuperAdmin/Categories.vue`), **6 pages / composants Vue modifiés**, **4 dictionnaires modifiés**
(FR et EN), **1 fichier de test créé** (29 tests), **7 documents mis à jour**.
**Une seule commande de migration, additive. Aucune commande destructrice. Aucune donnée
supprimée. Aucune route supprimée. Aucune fonctionnalité existante modifiée dans son
comportement.**

### Tâches terminées — catégories et variantes

- [x] **Taxonomie des catégories (spec §2.1, §6)** — la table `categories` (nom unique,
      description, actif, ordre d'affichage) est gérée par le **Super Admin** :
      `SuperAdminCategorieController` et la page `SuperAdmin/Categories.vue` (création, édition,
      désactivation, suppression). Le nom de la catégorie est **unique** ; une catégorie **désactivée**
      reste lisible mais n'est plus proposée dans les formulaires. **Une catégorie porteuse de
      prestations ne peut pas être supprimée** : la suppression est refusée avec un message
      invitant à la désactiver — aucune prestation ne perd sa catégorie sans décision explicite.
- [x] **Catégorie et statut d'une prestation (spec §6)** — `services.category_id` (clé étrangère
      nullable, `ON DELETE SET NULL`) et `services.statut` (`actif` / `inactif`, valeur par défaut
      `actif`). Le formulaire de prestation du professionnel propose les catégories actives et un
      interrupteur « Proposer la prestation aux clients ». **Une prestation inactive reste dans le
      catalogue du professionnel** mais disparaît de toutes les surfaces clients : recherche
      publique, fiche du professionnel, page de réservation. Elle ne peut plus être réservée.
- [x] **Variantes de prestation (spec §7)** — la table `service_variants` (nom, description, prix,
      durée, actif ; **unique par `(service_id, nom)`**). Le professionnel gère les variantes de
      **ses seules prestations** : une variante d'un autre professionnel renvoie un **404**. Chaque
      variante porte son propre prix et sa propre durée, et se désactive sans disparaître de la
      fiche.
- [x] **Choix de la variante à la réservation** — le parcours client propose les variantes actives
      de la prestation retenue, chacune avec son prix et sa durée. **Le serveur recalcule tout** :
      `ReservationBooking::reserver()` résout la variante (active, appartenant à la prestation
      choisie), en déduit le montant et la durée, et **fige** sur la commande
      `service_variant_id` et `nom_variante` (comme `nom_service` fige le nom de la prestation). Une
      variante inactive ou étrangère à la prestation fait échouer la réservation.
- [x] **Filtre par catégorie dans la recherche publique** — la recherche de professionnels accepte un
      filtre `categorie` ; les catégories **actives** sont proposées dans le formulaire.
- [x] **Affichage de la catégorie et des variantes** — la carte de prestation partagée
      (`KcCartePrestation`) porte désormais la catégorie et la liste des variantes, sur la fiche
      publique, l'aperçu privé du professionnel et le parcours de réservation.
- [x] **Suppression de la modale héritée** — `resources/js/Components/Modal.vue` **est supprimé**
      (fichier indexé pour suppression) : il n'était importé nulle part, `KcModal` le remplace dans
      tous les usages, dont `Profile/Partials/DeleteUserForm.vue`. La suppression est vérifiée par
      le build Vite.
- [x] **Libellés FR / EN** — 6 clés de message ajoutées (`variante_ajoutee`, `variante_mise_a_jour`,
      `variante_supprimee`, `categorie_ajoutee`, `categorie_mise_a_jour`, `categorie_supprimee`),
      3 clés dans `ui.prestations` (`category_label`, `variants_label`, `variant_price`), 1 clé de
      navigation (`nav.categories`), 30 clés dans `lang/{fr,en}/pages/prestataire.php`,
      10 dans `lang/{fr,en}/pages/client.php` et 33 dans `lang/{fr,en}/pages/superadmin.php`.
- [x] **Tests** — `tests/Feature/CategoriesVariantesTest.php` (29 tests) : ajout / modification /
      suppression d'une variante par le professionnel, isolation d'un professionnel sur les
      variantes d'autrui, unicité du nom de variante par prestation, création / renommage /
      suppression d'une catégorie par le Super Admin, refus de suppression d'une catégorie
      occupée, catégorie et statut d'une prestation, invisibilité d'une prestation inactive côté
      clients, réservation avec variante (prix et durée recalculés par le serveur, libellé figé),
      refus d'une variante inactive ou étrangère à la prestation, filtre par catégorie.

### Corrections détectées par les tests

- **`ServiceVariantController::validateVariant()`** — la règle d'unicité sur le nom de variante
  n'excluait pas la variante en cours de modification : **renseigner le même nom à l'édition était
  refusé**. La variante courante est désormais exclue (`->ignore()`), l'ajout et la modification
  gardent la même règle.
- **`ClientDashboardController::recherche()`** — le filtre `categorie` était renvoyé au front sous
  forme de chaîne ; il est désormais renvoyé comme un **entier** (ou la chaîne vide), cohérent avec
  les autres identifiants de la page.

### Vérifications — catégories et variantes

- `C:/xampp/php/php.exe artisan test` ✅ — **217 tests / 1380 assertions** (53 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=CategoriesVariantesTest` ✅ — **29 tests /
  189 assertions** (7 s).
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les clés existent (1637 clés) /
  EN : toutes les clés existent (1637 clés) ».
- `npx vite build` ✅ — build vert (44 s, code de sortie 0 ; chunk `Categories` produit).
- `vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}` (rejoué après la correction
  des deux points signalés : `app/Models/Service.php` — docblock `@use` remis sur la convention
  des autres modèles, l'import de factory étant à nouveau vu comme utilisé — et `check_keys.php`
  (style)).
- `C:/xampp/php/php.exe artisan migrate --force` ✅ — `2026_11_25_090000` *Ran* (2 s, code de
  sortie 0). **Commande additive** : aucune donnée existante modifiée ni supprimée.
- Contrôle par agrégats sur la base de développement après migration : `users` 10, `services` 6,
  `commandes` 1, `prestataires_profiles` 4 (inchangés), `categories` 0 et `service_variants` 0
  (tables neuves, vides), `services` hors statut `actif` : 0, `services` sans catégorie : 6,
  `commandes` sans variante : 1. **Les prestations existantes restent actives et sans
  catégorie ; les commandes existantes restent sans variante.**

### Limites assumées — catégories et variantes

- **La migration a été appliquée sur la base de développement** le 25/11/2026 :
  `php artisan migrate --force` → `2026_11_25_090000` *Ran* (`php artisan migrate:status`).
  La commande est **strictement additive** (deux tables neuves, deux colonnes sur `services`, deux
  colonnes sur `commandes`, aucun `DROP`) : **aucune donnée existante n'a été modifiée ni
  supprimée**.
- **Le nom et la description d'une catégorie ne sont pas traduits** : ce sont des données
  saisies par l'administration, pas des libellés d'interface. Les libellés qui les accompanyent
  (colonnes, boutons, messages) sont bien traduits.
- **Une prestation inactive disparaît de la fiche publique** du professionnel : elle n'est plus
  proposée, mais elle reste dans l'espace professionnel (catalogue, statistiques internes).
- **Le prix et la durée d'une variante sont recalculés par le serveur** au moment de la
  réservation : si le professionnel modifie la variante entre l'affichage et la confirmation,
  l'estimation présentée au client peut différer du montant réellement enregistré.
- La suppression d'une variante **conserve** le libellé figé sur les commandes déjà passées
  (`nom_variante`) ; la référence (`service_variant_id`) devient nulle.
- L'**e-mail réel** reste non configuré (transport `log` par défaut) ; les API marchandes MTN MoMo
  et Orange Money ne sont pas connectées.

---

## Intervention précédente — Planning du professionnel : vue agenda (25/11/2026)

**Date : 25/11/2026**
**Type :** **Planning du professionnel — vue agenda** (complète la vague P2 : la page « Mon
planning » ne portait que les horaires d'ouverture ; elle porte désormais aussi l'agenda des
rendez-vous réels de la semaine).
**Portée :** 1 contrôleur modifié (`PrestataireDashboardController`), 1 page Vue réécrite
(`Prestataire/Planning.vue`), 2 dictionnaires modifiés (10 clés ajoutées), 1 fichier de test
modifié (2 tests ajoutés), 3 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée. Aucune migration.
Aucune modification de la base de données.**

### Tâches terminées — planning du professionnel

- [x] **La page Planning devient un espace à deux onglets** — `KcTabs` : « Horaires d'ouverture »
      (le formulaire existant, inchangé) et « Agenda » (nouveau). L'onglet agenda porte en badge
      le nombre de rendez-vous de la semaine.
- [x] **Agenda des sept prochains jours** — la nouvelle méthode
      `PrestataireDashboardController::agenda()` renvoie, jour par jour : le nom du jour, la date,
      le créneau d'ouverture déclaré par le professionnel (ou « fermé »), et les rendez-vous du
      jour. **Seuls les rendez-vous actifs figurent à l'agenda** : une réservation annulée,
      refusée ou terminée n'occupe plus la journée.
- [x] **Aucune donnée inventée** — l'agenda est construit à partir des tables existantes :
      `commandes` (rendez-vous du professionnel, statuts « en attente » et « confirmée », dates
      comprises entre aujourd'hui et dans sept jours) et `disponibilites` (créneaux déclarés).
      Aucune plage horaire n'est déduite, aucun total n'est extrapolé.
- [x] **Statuts et lieux traduits à la lecture** — `statutLabel()` et `statutVariant()`
      (`resources/js/utils/statut.js`) pour le badge de chaque rendez-vous, `libelles.a_domicile`
      et `libelles.au_salon` pour le lieu de réalisation.
- [x] **Libellés FR / EN** — 10 clés ajoutées dans `lang/{fr,en}/pages/prestataire.php`
      (`planning.tab_hours`, `planning.tab_agenda`, `planning.agenda.*`). Le titre de la page
      passe de « Mes horaires d'ouverture » à « Mon planning », cohérent avec l'entrée de
      navigation existante.
- [x] **Tests** — deux tests ajoutés dans `tests/Feature/MarketplaceUserFlowsTest.php` :
      l'agenda liste les rendez-vous actifs de la semaine et exclut une prestation terminée ; il
      n'affiche pas les rendez-vous d'un autre professionnel.

### Vérifications — planning du professionnel

- `C:/xampp/php/php.exe artisan test` ✅ — **188 tests / 1191 assertions** (2 min 2 s, code de
  sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=MarketplaceUserFlowsTest` ✅ — **15 tests /
  167 assertions** (14 s).
- `C:/xampp/php/php.exe vendor/bin/pint app lang tests --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les cles existent (1554 clés) /
  EN : toutes les cles existent (1554 clés) ».
- `npx vite build` ✅ — build vert (2 min 42 s, code de sortie 0).

### Limites assumées — planning du professionnel

- L'agenda couvre **les sept prochains jours** : au-delà, les rendez-vous restent accessibles dans
  « Mes demandes ».
- Une réservation peut figurer un jour déclaré fermé (un client qui a réservé hors des créneaux
  ouverts) : l'agenda affiche alors « fermé » à côté du rendez-vous, sans le masquer.
- La navigation entre les deux onglets est côté client : un rechargement de page revient sur
  l'onglet « Horaires d'ouverture ».
- L'**e-mail réel** reste non configuré (transport `log` par défaut) ; les API marchandes MTN MoMo
  et Orange Money ne sont pas connectées.

---

## Intervention précédente — Consolidation du système de composants et pagination serveur (24/11/2026)

**Date : 24/11/2026**
**Type :** **Vague P2 — consolidation du système de composants et pagination serveur** (chantier
« refonte professionnelle », phase de consolidation : les derniers formulaires et les dernières
confirmations passent par les composants partagés `Kc`, et les listes longues sont paginées côté
serveur).
**Portée :** **2 composants front créés** (`KcRadioCard.vue`, `KcFileInput.vue`), **3 composants
partagés modifiés** (`KcInput.vue`, `KcTextarea.vue`, `KcModal.vue`), **6 contrôleurs modifiés**
(`EmployeController`, `EmployeDashboardController`, `MessagerieController`, `NotificationController`,
`PrestataireDashboardController`, `SuperAdminAbonnementController`), **1 classe de support modifiée**
(`App\Support\NotificationFeed`), **18 pages Vue modifiées**, **4 fichiers de test modifiés**,
**2 dictionnaires modifiés** (3 clés ajoutées), **3 documents mis à jour**.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée. Aucune migration.
Aucune modification de la base de données.**

### Tâches terminées — composants et pagination

- [x] **Composant `KcRadioCard.vue` (créé)** — carte de sélection de type radio. Propriétés
      `modelValue`, `value`, `name`, `disabled` ; emplacements `icon`, `title`, `description`.
      Utilisé dans `Auth/Register.vue` pour le choix client / professionnel : l'apparence des deux
      cartes est inchangée, seule la structure est mutualisée.
- [x] **Composant `KcFileInput.vue` (créé)** — champ fichier au look partagé (label, aide, erreur,
      `aria-describedby`). La valeur d'un champ fichier n'étant pas liable, le composant **relance
      l'événement `change` natif** : les gestionnaires existants (`chooseCoverPhoto`,
      `choosePhotos`, `choisirImage`, `onPhotoChange`) lisent toujours `event.target.files`, sans
      modification. Utilisé dans `Prestataire/Profile.vue`, `Prestataire/Services.vue` et
      `Prestataire/Employes.vue`.
- [x] **`KcModal` étendu** — nouvelle propriété `initialFocus` (identifiant de l'élément qui reçoit
      le focus à l'ouverture ; par défaut le bouton de fermeture) et nouvel emplacement `title`
      (titre enrichi, par exemple une icône d'avertissement).
- [x] **Confirmations destructrices en modale** — quatre flux passent de la bandeau `KcAlert` posée
      dans la page à une vraie boîte de dialogue : annulation d'une réservation
      (`Client/Commandes.vue`), retrait des favoris (`Client/Favoris.vue`), refus d'une commande
      (`Prestataire/Commandes.vue`), changement de formule d'abonnement
      (`Prestataire/Abonnements.vue`). Le fil d'action, les messages et les clés de traduction sont
      inchangés ; seule la présentation change. Trois clés ajoutées dans
      `lang/{fr,en}/pages/client.php` (`favoris.remove_confirm.*`).
- [x] **Ancienne modale `Modal.vue` retirée des usages** — `Profile/Partials/DeleteUserForm.vue`
      utilise désormais `KcModal`, avec `initial-focus="delete_password"` : la saisie du mot de
      passe est directement focalisée à l'ouverture, comme dans l'ancien flux. Le fichier
      `resources/js/Components/Modal.vue` **était conservé sur le disque** à cette date : il a été
      **supprimé le 25/11/2026**, après vérification qu'il n'était importé nulle part (voir
      l'intervention du 25/11/2026).
- [x] **Champs natifs migrés vers les composants partagés** — les derniers `<input>`,
      `<textarea>` et `<select>` écrits à la main dans les pages passent par `KcInput`,
      `KcTextarea`, `KcSelect`, `KcFileInput` ou `KcRadioCard` : `Home.vue`, `Auth/Register.vue`,
      `Client/Reservation.vue`, `Client/Commandes.vue`, `Messagerie/Show.vue`,
      `Prestataire/Planning.vue`, `Prestataire/Profile.vue`, `Prestataire/Services.vue`,
      `Prestataire/Employes.vue`, `SuperAdmin/Reversements.vue`. **Il ne reste aucun champ natif
      dans les pages** : tous vivent dans `resources/js/Components/`.
- [x] **Capacités des champs partagés** — `KcInput` accepte désormais `min`, `max`, `step`,
      `maxlength`, `minlength`, `accept` et `ariaLabel`, et supporte `v-model.number` (le
      modificateur est transmis au composant, la conversion y est faite, la chaîne vide reste une
      chaîne) ; `KcTextarea` accepte `maxlength` et `ariaLabel` et émet `focus` / `blur`, utilisés
      par la messagerie pour son indicateur « en train de taper ».
- [x] **Pagination côté serveur des listes longues** — sept listes passent par le paginateur Laravel :
      les employés (`EmployeController`), les commandes de l'espace employé
      (`EmployeDashboardController`), les commandes et les prestations de l'espace professionnel
      (`PrestataireDashboardController`), les conversations de la messagerie (`MessagerieController`),
      les notifications (`NotificationController` + nouvelle méthode
      `App\Support\NotificationFeed::paginate()`) et les abonnements du super-admin
      (`SuperAdminAbonnementController`). Chaque page consomme `props.<liste>.data` et rend
      `KcPagination`. **Le résumé de la cloche n'a pas été touché** : `NotificationFeed::for()` est
      inchangé et alimente toujours `HandleInertiaRequests`.
- [x] **Tests adaptés à la nouvelle forme des props** — les quatre fichiers de test qui lisaient
      `props.commandes`, `props.employes` ou `props.notifications` lisent désormais la clé `data`
      du paginateur.

### Vérifications — composants et pagination

- `C:/xampp/php/php.exe artisan test` ✅ — **186 tests / 1146 assertions** (4 min 52 s, code de
  sortie 0 ; la suite a tourné en parallèle du build front, d'où cette durée).
- `C:/xampp/php/php.exe vendor/bin/pint app lang --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les cles existent (1544 clés) /
  EN : toutes les cles existent (1544 clés) ».
- `npx vite build` ✅ — build vert (5 min 11 s, code de sortie 0 ; build également exécuté en
  parallèle de la suite de tests).
- **Contrôle des champs natifs** : recherche sur `resources/js` → les seules occurrences de
  `<input`, `<select` et `<textarea` se trouvent dans `KcCheckbox.vue`, `KcFileInput.vue`,
  `KcGlobalSearch.vue`, `KcInput.vue`, `KcRadioCard.vue`, `KcSelect.vue` et `KcTextarea.vue`.
- **Contrôle de la modale héritée** : `resources/js/Components/Modal.vue` n'est plus importé nulle
  part (`grep` sur `resources/js` → aucune occurrence de `from '@/Components/Modal.vue'`).
  → le fichier a été **supprimé le 25/11/2026**.

### Limites assumées — composants et pagination

- `KcGlobalSearch.vue` conserve son `<input>` natif : c'est un contrôle compact de la barre
  supérieure, avec sa propre gestion du focus (`ref="input"`) et son habillage `bg-kc-surface-2`,
  et non un champ de formulaire de page.
- `resources/js/Components/Modal.vue` n'était plus utilisé mais restait sur le disque (suppression
  soumise à confirmation) : il a été **supprimé le 25/11/2026**.
- `KcFileInput` ne prévisualise pas l'image : l'aperçu reste porté par la page
  (`Prestataire/Employes.vue`).
- La pagination se fait par rechargement Inertia ; le filtre courant est conservé
  (`withQueryString()`).
- L'**e-mail réel** reste non configuré (transport `log` par défaut) ; les API marchandes MTN MoMo
  et Orange Money ne sont pas connectées — le collecteur de la plateforme et les reversements sont
  préparés et tracés, mais exécutés manuellement.

---

## Intervention précédente — Internationalisation FR / EN et refonte professionnelle (24/11/2026)

**Date : 24/11/2026**
**Type :** **Refonte professionnelle — internationalisation FR / EN** (dernière phase du chantier
« refonte professionnelle » : audit → design system → interface → vérification → documentation).
**Portée :** 2 dictionnaires partagés (`lang/{fr,en}/ui.php`), **9 dictionnaires de pages**
(`lang/{fr,en}/pages/*.php`), 1 utilitaire front créé (`resources/js/utils/i18n.js`), 1 utilitaire
front créé (`resources/js/utils/statut.js`), 2 classes de support créées
(`App\Support\Translations`, `App\Support\NotificationFeed`), 11 classes de notification modifiées,
**1 contrôleur admin modifié** (pagination), **≈ 45 fichiers Vue modifiés**, 1 document de
référence créé (`KARIM_CUT_UI_UX_DOCUMENTATION.md`), 4 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée. Aucune migration.
Aucune modification de la base de données.**

### Tâches terminées — i18n FR / EN

- [x] **Dictionnaires structurés FR / EN** — `lang/{fr,en}/ui.php` (libellés partagés : navigation,
      actions, statuts, pagination, thème, langue, notifications) et `lang/{fr,en}/pages/<domaine>.php`
      (libellés par domaine : `admin`, `auth`, `client`, `employe`, `home`, `messagerie`,
      `notifications`, `prestataire`, `superadmin`).
- [x] **Un seul jeu de fichiers pour le serveur et le front** — `App\Support\Translations` fusionne
      `ui.php` et `pages/*.php` sous `pages.<domaine>` ; `HandleInertiaRequests` partage les props
      `locale`, `locales` et `translations`. Le serveur lit `trans('ui.…')`, le front lit
      `t('pages.…')` : **une divergence est impossible par construction**.
- [x] **Choix de langue mémorisé** — cookie **chiffré** `kc-locale`
      (`App\Http\Middleware\SetLocale`, `App\Http\Controllers\LocaleController`), liste des langues
      centralisée dans `config('app.locales')`. Le sélecteur est présent dans la barre supérieure
      et dans le menu profil.
- [x] **Libellés métier traduits côté serveur** — `App\Support\Libelle` produit statuts, métiers,
      moyens de paiement, statistiques, jours et lieux **dans la langue active** ; les contrôleurs
      renvoient le libellé déjà traduit et le front l'affiche tel quel.
- [x] **Statuts centralisés côté front** — `resources/js/utils/statut.js` (`statutLabel()`,
      `statutVariant()`), familles `commande`, `paiement`, `abonnement`, `validation`, `virement`.
- [x] **Notifications retraduites à la lecture** — chaque notification est enregistrée en français
      **avec** `title_key`, `message_key` et `params` ; `App\Support\NotificationFeed` la retraduit
      dans la langue du lecteur via `Libelle::notif()`. **Aucune ligne de base n'est réécrite**,
      aucune migration n'est nécessaire.
- [x] **Aucune chaîne en dur dans les pages Vue** — les espaces client, professionnel, employé,
      messagerie, notifications, administration et super administration passent tous par `t()`.
- [x] **Devise conservée** — le franc CFA reste la devise dans les deux langues ; seuls le
      séparateur de milliers et le format des dates suivent la locale (`fr-CM` / `en-GB`).
- [x] **Données utilisateur jamais traduites** — nom de salon, avis et message restent dans la
      langue de leur auteur.
- [x] **Pagination côté serveur (espace administration)** — l'annuaire des professionnels et la
      liste des réservations passent par le paginateur Laravel (`KcPagination` côté front).
- [x] **Clé manquante corrigée** — `guest.slogan` (bandeau de la page d'accueil) n'existait dans
      aucune des deux langues : la clé a été ajoutée dans `lang/fr/ui.php` et `lang/en/ui.php`
      (« Votre beauté, près de chez vous » / « Your beauty, close to home »), texte français
      d'origine.
- [x] **Bugs de balisage corrigés** — `</KBadge>` → `</KcBadge>` (`SuperAdmin/Professionnels.vue`),
      `</KButton>` → `</KcButton>` (`Prestataire/Paiements.vue`) : le build Vite échouait.
- [x] **Composants partagés traduits** — `KcCartePrestation.vue` (lieu « À domicile » / « Au salon »
      et texte alternatif de l'illustration), `KcRating.vue` (libellé accessible « :note sur 5 »),
      `Prestataire/Abonnements.vue` (`aria-label` de la section des formules) ne portent plus
      aucune chaîne française en dur. Deux clés partagées ont été ajoutées à cet effet :
      `prestations.illustration_alt` et `rating.out_of_five`.
- [x] **Documentation de la refonte** — `KARIM_CUT_UI_UX_DOCUMENTATION.md` (racine du dépôt) :
      identité visuelle, thème, système de composants, gabarits, internationalisation, tableaux de
      bord, responsive et accessibilité, micro-animations, règles d'usage, vérification, limites.

### Vérifications — i18n FR / EN

- `C:/xampp/php/php.exe artisan test` ✅ — **186 tests / 1146 assertions** (2 min 17 s, code de
  sortie 0). L'échec transitoire observé pendant la conversion (dictionnaire
  `lang/en/pages/superadmin.php` encore en cours d'écriture) **ne se reproduit plus**.
- `vendor/bin/pint` ✅ — 2 fichiers reformatés (`ReviewController.php`,
  `SuperAdminUserController.php`), puis `vendor/bin/pint --test` **propre**.
- `npx vite build` ✅ — build vert après la passe finale (1 min 9 s).
- **Parité des clés FR / EN** : contrôle automatisé → **FR = 1541 clés, EN = 1541 clés, 0 clé
  présente dans une seule langue**.
- **Toutes les clés utilisées dans les pages Vue existent** : script `check_keys.php` (racine du
  dépôt) → « FR : toutes les clés existent (1541 clés) / EN : toutes les clés existent (1541 clés) ».
- **Recherche de chaînes françaises résiduelles dans le front** : contrôle par motif sur
  `resources/js` (texte des gabarits, attributs `aria-label` / `placeholder` / `title` / `alt`,
  littéraux JavaScript) → **plus aucune chaîne française destinée à l'utilisateur** ; les seules
  occurrences restantes sont des commentaires, des noms propres (`KARIM CUT`, `Orange Money`,
  `MTN MoMo`) et des clés techniques (`payé`, `payee` dans les tables de correspondance de statut).

### Limites assumées — i18n FR / EN

- Les **notifications créées avant** l'introduction des clés de traduction restent affichées dans
  leur langue d'origine (français) : seule la lecture est traduite, aucune donnée n'est réécrite.
- L'**anglais** est une traduction fonctionnelle : la terminologie métier reste celle du cahier
  des charges.
- La préférence de langue vit dans un **cookie du navigateur**, pas dans le compte utilisateur :
  elle n'est pas synchronisée entre appareils.
- L'**e-mail réel** reste non configuré (transport `log` par défaut) ; les API marchandes MTN MoMo
  et Orange Money ne sont pas connectées — le collecteur de la plateforme et les reversements sont
  préparés et tracés, mais exécutés manuellement.

---

## Intervention précédente — Mode sombre / clair dans tout le système (23/11/2026)

**Date : 23/11/2026**
**Type :** **Mode sombre / clair dans tout le système** (vague B — point 4 de la demande en six points
du responsable : « Ajouter le mode sombre/clair dans tout le système »).
**Portée :** 1 composant front créé, 1 utilitaire front créé, 4 fichiers de configuration modifiés
(`tailwind.config.js`, `resources/css/app.css`, `resources/views/app.blade.php`,
`resources/js/app.js`), **75 fichiers Vue modifiés**, 7 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée. Aucune migration.**
**Vague livrée : point 4.** Les six points de la demande sont désormais implémentés.

### Tâches terminées — mode sombre / clair

- [x] **Jetons sémantiques de couleur** — la palette n'est plus écrite en dur dans les composants.
      `tailwind.config.js` passe en `darkMode: 'class'` et étend la palette `kc.*` de jetons
      sémantiques (`surface`, `surface-2/3/4`, `border`, `border-soft`, `border-strong`, `text`,
      `text-strong`, `text-body`, `text-muted`, `text-subtle`, `text-faint`, `accent`,
      `accent-strong`, `accent-soft`, `accent-border`, `success`, `warning`, `inverse`,
      `inverse-text`, `inverse-hover`, `focus`). Chaque jeton pointe vers une **variable CSS** sous
      forme de triplet RGB (`rgb(var(--kc-x) / <alpha-value>)`), ce qui conserve les modificateurs
      d'opacité de Tailwind.
- [x] **Déclaration des valeurs** — `resources/css/app.css` : les triplets sont déclarés une fois
      pour le thème clair (`:root`) et une fois pour le thème sombre (`.dark`), avec
      `html.dark { color-scheme: dark }`. Le corps de page, l'anneau de focus, les skeletons et le
      lien d'évitement utilisent désormais les jetons.
- [x] **Bascule de thème** — `resources/js/utils/theme.js` (`theme`, `toggleTheme()`, `applyTheme()`,
      `initTheme()`, `THEME_STORAGE_KEY = 'kc-theme'`) et `resources/js/Components/KcThemeToggle.vue`
      (bouton icône, `aria-label` décrivant l'action, variante `inverted` pour les surfaces
      toujours sombres).
- [x] **Pas de flash au chargement** — `resources/views/app.blade.php` pose la classe `dark` sur
      `<html>` **avant le premier rendu** (script inline lisant `localStorage`, avec repli sur
      `prefers-color-scheme`) ; `resources/js/app.js` appelle `initTheme()` au démarrage.
- [x] **Points d'entrée de la bascule** — barre supérieure de l'espace connecté, en-tête public,
      écran de connexion (bouton en haut à droite) et page d'accueil (variante `inverted`, sur le
      bandeau photographique).
- [x] **Reprise des 75 fichiers Vue** — les fonds, textes, bordures et états passent des littéraux
      (`stone-50`, `stone-200`, `rose-50`, `white/70`…) aux jetons sémantiques. Les **couleurs de
      marque** (rose `rose-600`, ambre `amber-500`, prune) sont **inchangées**.
- [x] **Surfaces toujours sombres préservées** — bandeau et pied de page de l'accueil, panneau
      latéral de l'écran de connexion, voiles des tiroirs (`KcDrawer`) et des modales (`Modal.vue`),
      carte de synthèse d'une réservation : ces surfaces conservent volontairement leurs couleurs
      littérales pour rester lisibles dans les deux thèmes.

### Vérifications — mode sombre / clair

`npm run build` ✅ (1 min 15 s, aucune erreur) · `vendor/bin/phpunit` ✅ **177 tests / 1044
assertions** (1 min 13 s, code de sortie 0) · `vendor/bin/pint --test` ✅ **propre** ·
contrôle du CSS compilé : le bloc `.dark{--kc-bg: …}` est bien émis dans
`public/build/assets/app-*.css` · recherche des couleurs résiduelles dans `resources/` : **seules
subsistent les littéraux intentionnels** (voiles, dégradés de marque, `text-white` sur surfaces
sombres, aplats rose / émeraude / ambre).

### Limites assumées — mode sombre / clair

- La préférence de thème est **stockée dans le navigateur** (`localStorage`, clé `kc-theme`) : elle
  n'est ni synchronisée entre appareils, ni rattachée au compte utilisateur.
- Le thème s'applique **côté client** ; la couleur de fond déclarée par le serveur reste claire.
  Sans conséquence : la page est rendue par Vue.

---

## Intervention précédente — Collecteur de paiements de la plateforme (23/11/2026)

**Date : 23/11/2026**
**Type :** **Collecteur de paiements de la plateforme** (vague C — point 5 de la demande en six points
du responsable : « Pour les clients devrait payer un service ou un prestataire via le numéro de la
plateforme qui soustrait sa commission et envoyer le reste dans le compte du professionnel automatique
et à l'instant de la transaction »).
**Portée :** 3 migrations additives, 1 modèle créé, 1 modèle modifié, 2 classes de support créées,
3 notifications créées, 2 contrôleurs créés, 4 contrôleurs modifiés, 4 routes ajoutées, 2 pages Vue
créées, 5 pages Vue modifiées, 1 layout modifié, 1 fichier de test créé (19 tests).
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**
**Vague livrée : point 5.** Le point **4** (mode sombre / clair) était alors **à faire** : il a été
livré dans la vague B du même jour (cf. « Dernière intervention »).

### Tâches terminées — collecteur de paiements

- [x] **Migrations additives** — `2026_11_23_090000_add_canal_to_paiements_table.php` (colonne
      `canal`, défaut `direct`), `2026_11_23_090100_create_virements_table.php` (table `virements`),
      `2026_11_23_090200_add_reference_transaction_to_paiements_table.php` (colonne
      `reference_transaction`). **Aucune ligne existante n'est modifiée** : les paiements antérieurs
      restent `direct`. Appliquées sur la base de développement (`php artisan migrate --force` →
      3 × `DONE`).
- [x] **Support `App\Support\CommissionPlateforme`** — répartition d'un montant en
      montant / commission / montant net / taux, à partir du **taux figé sur la commande**.
      Le paiement direct (`PaiementController::store()`) et le paiement via le collecteur
      produisent désormais **exactement la même répartition**.
- [x] **Support `App\Support\CollecteurPlateforme`** — canaux de collecte **réellement configurés**
      (un canal sans numéro n'est pas proposé), numéro de collecte, compte Mobile Money de
      destination du professionnel (numéro du salon prioritaire, sinon celui du compte) et
      génération de la référence de reversement.
- [x] **Parcours client** — `CollecteurPaiementController` (`create` / `store`) et page
      `Client/Paiement.vue` : récapitulatif (montant, taux, commission, net), choix du canal,
      **affichage du numéro de collecte**, saisie de la **référence de transaction opérateur** et
      case de confirmation. Le bouton « Payer » apparaît sur `/client/commandes` pour les seules
      commandes **payables et sans paiement** (drapeau calculé par le serveur).
- [x] **Reversement automatique au professionnel** — à l'instant de la transaction, le net est
      **préparé** : une ligne `virements` porte le montant net, la commission prélevée, le compte
      Mobile Money de destination et une référence générée par la plateforme (statut `a_virer`).
- [x] **Espace Super Admin — file des reversements** — `SuperAdminReversementController`
      (`index` / `update`) et page `SuperAdmin/Reversements.vue` : montants à virer, déjà virés,
      commissions perçues, filtre par statut, action « Marquer viré » et **saisie possible du
      numéro de destination** lorsqu'il est inconnu. Nouveau menu « Reversements ».
- [x] **Notifications** — `ReversementEnAttenteNotification` (professionnel),
      `CollecteurPaiementNotification` (Super Admin) via `Notificateur::envoyerAuxSuperAdmins()`,
      `ReversementEffectueNotification` (professionnel, à l'exécution du virement).
- [x] **Affichage** — canal sur les listes de paiements (client, professionnel, Super Admin) et
      statut du reversement (« À virer » / « Viré ») dans les paiements du professionnel.

### Vérifications — collecteur de paiements

`vendor/bin/phpunit` ✅ **177 tests / 1044 assertions** (2 min 43 s) ·
`vendor/bin/phpunit tests/Feature/CollecteurPlateformeTest.php` ✅ **19 tests / 125 assertions** ·
`vendor/bin/pint --test` ✅ **propre** · `npm run build` ✅ (6 min 1 s, pages `Paiement` et
`Reversements` bien compilées) · `php artisan migrate --force` ✅ **3 migrations appliquées** ·
base de développement : **29 migrations / 26 tables** vérifiées.
**Aucune commande destructrice. Aucune donnée supprimée.**

### Limites assumées — collecteur de paiements

- Les **API marchandes MTN / Orange Money ne sont pas connectées** : le client transfère
  lui-même sur le numéro de la plateforme, et le reversement au professionnel est **préparé
  automatiquement mais exécuté manuellement** par l'administration, puis tracé (`a_virer` → `vire`).
  Ce n'est **pas** un virement Mobile Money automatique.
- Les **e-mails** ne sont pas réellement envoyés tant que le SMTP n'est pas configuré (transport par
  défaut : `log`). Les notifications internes, elles, sont bien créées.
- Le point **4** (mode sombre / clair) de la demande **n'était pas implémenté** à ce stade : il a
  été livré dans la vague B du même jour (cf. « Dernière intervention »).

---

## Intervention précédente — Espace Super Admin (23/11/2026)

**Date : 23/11/2026**
**Type :** **Espace Super Admin** (vague A sur la demande en six points du responsable : fiche
consultée avant validation, menus paiements / commissions / réglages, charte graphique du tableau
de bord, mode sombre / clair, paiement client par le numéro de la plateforme, notifications
d'inscription et de validation).
**Portée :** 3 contrôleurs créés, 2 notifications créées, 1 écouteur créé, 2 classes de support
créées, 1 modèle modifié, 1 provider modifié, 1 contrôleur modifié, 5 routes ajoutées, 5 pages Vue
créées ou modifiées, 1 layout modifié, 4 fichiers de test créés (18 tests).
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**
**Vague livrée : points 1, 2, 3 et 6.** Les points **4** (mode sombre / clair) et **5** (paiement
client via le collecteur de la plateforme) restent **à faire**.

### Tâches terminées — espace Super Admin

- [x] **Point 1 — fiche du professionnel consultée avant validation**
      `SuperAdminProfessionnelController::show()` : identité, localisation, présentation, galerie,
      prestations, avis, réservations, employés, activité et **points à compléter**. Les boutons
      « Valider / Refuser » ont été **retirés du tableau de bord** : seule la fiche permet de
      valider ou refuser.
- [x] **Point 2 — menus de gestion des paiements, des commissions et des réglages**
      `SuperAdminProfessionnelController` (liste), `SuperAdminPaiementController` (suivi des
      paiements et des commissions), `SuperAdminReglageController` (numéro Orange Money, numéro
      MTN MoMo, e-mail d'administration, taux de commission). Les valeurs sont stockées dans la
      table `settings` : **aucune migration**. Navigation enrichie dans `AuthenticatedLayout.vue`.
- [x] **Point 3 — charte graphique du tableau de bord refaite**
      `SuperAdmin/Dashboard.vue` réécrit avec le Design System v2 (`KcPageHeader`, `KcStat`,
      `KcTable`, `KcCard`, `KcBadge`, `KcButton`) : six KPI, profils à vérifier, commission
      plateforme, coordonnées de collecte, derniers paiements, réservations.
- [x] **Point 6 — notifications dans les deux sens**
      inscription d'un professionnel → notification **interne + e-mail** au Super Admin
      (`NouveauProfessionnelNotification`) ; validation ou refus → notification **interne + e-mail**
      au professionnel (`PrestataireValidationNotification`). Envois tolérants aux pannes SMTP
      (`App\Support\Notificateur`, `User::sendEmailVerificationNotification()`).

### Vérifications — espace Super Admin

`php artisan test` ✅ **158 tests / 919 assertions** (2 min 54 s) ·
`vendor/bin/pint --test` ✅ **propre** · `npm run build` ✅.
**Aucune commande destructrice. Aucune donnée supprimée.**

### Limites assumées — espace Super Admin

- Les **e-mails** ne sont pas réellement envoyés tant que le SMTP n'est pas configuré (transport par
  défaut : `log`). Les notifications internes, elles, sont bien créées.
- Le **retrait des commissions est manuel** : aucun lien avec les API marchandes MTN / Orange.
- Les points **4** et **5** de la demande ne sont **pas implémentés**.

---

## Intervention précédente — Illustrations des prestations (22/11/2026)

**Date : 22/11/2026**
**Type :** **Illustrations des prestations** (complément métier demandé par le responsable :
« pour chaque prestation on puisse ajouter une image d'illustration de la prestation avec un petit
détails dont la description, le prix, le lieu et bien d'autres »).
**Portée :** 1 migration additive (`services.image`), 1 classe de support créée
(`App\Support\ImageFichier`), 1 composant front créé (`KcCartePrestation.vue`), 1 contrôleur
modifié, 1 modèle modifié, 2 contrôleurs de lecture modifiés (`HomeController`,
`App\Support\PrestataireFiche`), 5 pages Vue modifiées, 1 fichier de test créé (7 tests),
5 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Tâches terminées — illustrations des prestations

- [x] **Colonne `services.image`** — migration
      `2026_11_21_160000_add_image_to_services_table.php`, **additive** et **nullable** :
      les prestations existantes ne sont pas modifiées. Appliquée sur la base de développement
      (`php artisan migrate --force` → `DONE`).
- [x] **Envoi de l'illustration** — `PrestataireDashboardController` : champ « Illustration de la
      prestation » (JPEG/PNG/WebP, 5 Mo), remplacement de l'image, retrait explicite
      (`supprimer_image`), suppression du fichier sur le disque quand il devient inutile.
      **Contrôle du type MIME réel** (signature du fichier) en plus de la règle de validation.
- [x] **Support `App\Support\ImageFichier`** — source unique : liste blanche des types MIME,
      vérification, URL publique, suppression. `PrestataireFiche::photoUrl()` s'y appuie.
- [x] **Espace prestataire — « Mes prestations »** — champ d'illustration avec aperçu local,
      retrait / annulation du retrait, vignette dans le tableau (≥ `md`) et dans les cartes
      (mobile). L'envoi passe par `resources/js/utils/formulaire.js` : requête simple sans
      fichier, `POST` + `_method` avec fichier.
- [x] **Carte partagée `KcCartePrestation.vue`** — illustration, description, prix, lieu et
      durée. Utilisée sur la fiche publique, l'aperçu privé et la page d'accueil : une seule
      présentation de la prestation dans toute l'application.
- [x] **Page d'accueil** — la section « Prestations » utilise désormais la carte partagée.
- [x] **Nettoyage des fichiers** — l'illustration remplacée, retirée ou supprimée avec sa
      prestation est effacée du disque public.
- [x] **Tests** — `tests/Feature/IllustrationsPrestationTest.php` : 7 cas (enregistrement,
      remplacement + suppression de l'ancien fichier, retrait, refus d'un fichier qui n'est pas
      une image, isolation entre professionnels, suppression de la prestation, exposition de
      l'URL dans la fiche publique).

### Vérifications — illustrations des prestations

`php artisan test` ✅ **140 tests / 760 assertions** (133 + 7 nouveaux, 43,84 s) ·
`php artisan migrate --force` ✅ (migration **additive**, aucune donnée supprimée ni modifiée) ·
`vendor/bin/pint --test` ✅ **propre** · `npm run build` ✅ (chunk `Services-D_59IK4M.js`) ·
**Parcours navigateur** ✅ (Chrome headless via CDP) — formulaire « Mes prestations » avec
illustration : `POST` `multipart/form-data` → enregistrement ; fichier retrouvé sur le disque
(`prestataires/9/prestations/7/…png`, servi en **200 `image/png`**) ; illustration affichée dans
« Mes prestations », l'aperçu privé, la fiche publique `/professionnels/9` et la page d'accueil ;
aucune erreur de validation.

### Limites assumées — illustrations des prestations

- L'illustration est **facultative** : une prestation sans image affiche une icône.
- **Une seule image** par prestation (pas de galerie) : la galerie du salon couvre déjà le
  besoin de plusieurs visuels.
- La page de réservation (`Client/Reservation.vue`) n'affiche pas encore la vignette : le choix
  de la prestation y reste en liste simple (à traiter avec les vagues suivantes).

### Problèmes rencontrés — illustrations des prestations

- **Premier test en échec** — la regle `prix` est `integer` alors que la fabrique produit un
  decimal (`prix` est un `decimal(10,2)`) : le test transmettait `12345.67` et la validation
  rejetait la saisie. Le test transmet desormais un entier, comme le fait le formulaire.
- **Encodage de la page d'accueil** — « À domicile » y etait affiche `Ã domicile` (double
  encodage UTF-8 heredite d'une edition precedente). Corrige en supprimant le libelle en dur, des
 ormais produit par la carte partagee.
- **Serveur de developpement du port 8080 hors service** — le processus `php -S` lance avec le
  routeur `server.php` (fichier absent du depot) repondait `Failed opening required
  'server.php'` a **toutes** les requetes : plus aucun cookie de session, plus aucune connexion
  possible. Le processus existant n'a pas ete arrete (il appartient a l'environnement du
  responsable) : la verification navigateur a utilise une **instance dediee sur le port 8081**,
  lancee depuis `public/` avec le routeur du framework
  (`vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`). La commande
  erronee est signalee dans `docs/ARCHITECTURE.md` (section 6).

---

## Intervention précédente — Correctif : envois des formulaires avec fichiers (21/11/2026)

**Date : 21/11/2026**
**Type :** **Correctif — envois des formulaires avec fichiers** (fiche du salon et fiche employé).
**Portée :** 1 utilitaire front créé (`resources/js/utils/formulaire.js`), 2 pages Vue modifiées
(`Prestataire/Profile.vue`, `Prestataire/Employes.vue`), 1 middleware créé
(`VerifierEnvoiMultipart`), 1 contrôleur modifié (règle `accepte_domicile`), 1 fichier de test
créé (5 tests), 4 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Diagnostic

- **Symptôme rapporté par le responsable** : sur la fiche du salon (espace prestataire), le
  formulaire était refusé systématiquement avec « Le formulaire n'a pas pu être enregistré /
  Le champ nom du salon est obligatoire / type de profession / ville / déplacements à domicile »,
  **alors que tous les champs étaient remplis**.
- **Cause racine** : PHP n'analyse le corps d'une requête `multipart/form-data` que pour les
  requêtes **POST**. Inertia envoyait la fiche en **PATCH multipart** (à cause de
  `forceFormData: true`) : les champs arrivaient **vides** au serveur, et la validation
  signalait « obligatoire » sur tous les champs obligatoires. Le message ne correspondait donc
  ni à la saisie, ni à la règle réellement en cause.
- **Étendue du défaut** : tous les formulaires contenant un fichier — fiche du salon (photo de
  couverture, galerie) et fiche employé (photo). Les créations en `POST` n'étaient pas
  concernées ; les modifications l'étaient.
- **Reproduction** : `curl` avec un `PATCH` multipart reproduit exactement les 4 messages
  d'erreur (422) ; le même envoi en `POST` + `_method=PATCH` enregistre la fiche (302).

### Correction

- [x] **Helper front `resources/js/utils/formulaire.js`** (`soumettreFormulaire`) — source unique
      des envois de formulaire de l'espace prestataire :
      - **sans fichier** → envoi classique (`PATCH`, corps simple) : requête légère, pas de
        pièce jointe inutile ;
      - **avec fichier** → envoi en `POST` + champ `_method` (method spoofing Laravel), seul
        format que PHP analyse ; la méthode réelle est respectée par le serveur.
- [x] **Le `_method` transite par `transform()`** — `useForm()` n'envoie que les champs déclarés
      à la création du formulaire : affecter `_method` sur l'objet ne l'envoyait pas (symptôme
      observé : 405). `transform()` s'applique à la charge utile juste avant l'envoi.
- [x] **Fiche du salon** (`Prestataire/Profile.vue`) — envoi via le helper + **vérification côté
      client** des champs obligatoires (message sous chaque champ et résumé en tête de page),
      sans aller-retour inutile. Le serveur reste la seule autorité et revalide tout.
- [x] **Fiche employé** (`Prestataire/Employes.vue`) — envoi via le helper (le `PATCH` avec
      photo était également concerné).
- [x] **Garde-fou serveur `VerifierEnvoiMultipart`** (middleware global, `bootstrap/app.php`) —
      un envoi multipart transporté par `PUT`/`PATCH`/`DELETE` est **refusé avec un message
      explicite (405)** au lieu de produire une erreur de validation trompeuse. Le contrôle porte
      sur `getRealMethod()` (la méthode transportée), pas `getMethod()` (qui renvoie la méthode
      usurpée, c'est-à-dire la forme attendue).
- [x] **Règle `accepte_domicile`** — `required|boolean` → `sometimes|boolean`, lecture par
      `$request->boolean()`. Une case à cocher **non cochée** n'est plus une erreur.
- [x] **Tests** — `tests/Feature/EnvoiMultipartTest.php` : 5 cas (mise à jour avec photo en
      `POST` + `_method`, refus explicite du multipart `PATCH`, mise à jour sans fichier, case à
      cocher non cochée, employé modifié avec photo).

### Vérifications — envois des formulaires

`php artisan test` ✅ **133 tests / 715 assertions** (128 + 5 nouveaux, 61 s) ·
`npm run build` ✅ · `vendor/bin/pint --test` ✅ **propre** ·
parcours navigateur (Chrome headless, protocole DevTools, serveur Apache `localhost:8080`) :

| Cas | Requête relevée | Résultat |
| --- | --- | --- |
| Formulaire rempli, **sans** fichier | `PATCH /prestataire/profil` (`application/json`) | **200**, fiche enregistrée, aucune erreur |
| Formulaire rempli, **avec** photo | `POST /prestataire/profil` (`multipart/form-data`) | **200**, photo enregistrée sur le disque (`prestataires/9/couverture/…`) et en base |
| `PATCH` multipart direct (curl) | — | **405** + message nommant `_method` |
| `POST` + `_method=PATCH` (curl) | — | **302** (enregistrement) |

Capture d'écran de contrôle : `storage/app/fiche-salon-verification.png`.

### Limites assumées — envois des formulaires

- La correction est **côté client** : un client tiers qui enverrait un `PATCH` multipart serait
  refusé par le garde-fou (405) au lieu d'être enregistré silencieusement. C'est volontaire :
  mieux vaut un refus explicite qu'une perte de données. PHP 8.4+ (`request_parse_body()`)
  lèverait la contrainte côté serveur, sans que l'application en dépende.
- La validation côté client ne remplace pas la validation serveur : elle évite l'aller-retour
  inutile, elle n'est pas une autorité.

---

## Intervention précédente — Chantier 4, vague 1b : les employés du salon (21/11/2026)

**Date : 21/11/2026**
**Type :** **Chantier 4 — complétion métier, vague 1b : les employés du salon** (spec §8, §13, §18).
**Portée :** 2 migrations additives (`employees` + `employee_services`, `commandes.employee_id`,
contrainte `chk_users_role` complétée), 2 modèles (`Employee`), 1 factory, 2 policies, 2
contrôleurs (`EmployeController`, `EmployeDashboardController`), 7 routes, 3 nouvelles pages
(`Prestataire/Employes.vue`, `Employe/Dashboard.vue`, `Employe/Commandes.vue`), 2 pages
modifiées (`Client/Reservation.vue`, `AuthenticatedLayout.vue`), 23 tests, 6 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Tâches terminées — vague 1b — employés du salon

- [x] **Tables `employees` et `employee_services`** — migration
      `2026_11_21_090000_create_employees_table.php`, **additive** : `prestataire_id` (CASCADE),
      `user_id` **unique et nullable** (compte de connexion), `nom`, `poste`, `telephone`, `photo`,
      `statut` (`actif`/`inactif`) ; pivot `employee_services` avec index **unique
      `(employee_id, service_id)`**. Colonne **`commandes.employee_id`** (`ON DELETE SET NULL`).
      Appliquées sur la base de développement : `…_create_employees_table … DONE`.
- [x] **Rôle `employe`** — `User::ROLES`, migration
      `2026_11_21_090100_add_employe_role_to_users_table.php` (recrée `chk_users_role` à 5 rôles,
      vérifié en base : `('client','prestataire','employe','admin','super_admin')`), redirection après
      connexion, redirection `/dashboard`, libellé/badge/routes dans `utils/role.js`.
- [x] **Modèle `App\Models\Employee`** + factory `EmployeeFactory` ; relations `User::employes()`,
      `User::ficheEmploye()`, `Commande::employee()`, `Employee::services()` / `commandes()`.
- [x] **Policy `App\Policies\EmployeePolicy`** — la fiche n'appartient qu'au salon qui l'emploie
      (**404** sur une fiche étrangère) ; un client reçoit un **403** sur l'espace employé.
- [x] **Contrôleur `EmployeController`** (espace professionnel) — `index()`, `store()`,
      `update()`, `destroy()`. La **suppression est refusée** si l'employé a déjà des réservations
      (l'historique prime : le salon le passe en `inactif`). Photo contrôlée par le **type MIME
      réel**. Création facultative du compte de connexion : le professionnel fixe lui-même le
      mot de passe initial, **aucun mot de passe n'est généré ni journalisé**.
- [x] **Routes prestataire** — `GET/POST /prestataire/employes`,
      `PATCH/DELETE /prestataire/employes/{employe}`.
- [x] **Interface « Mes employés »** (`Prestataire/Employes.vue`) — formulaire (nom, poste,
      téléphone, statut, photo, prestations autorisées, e-mail + mot de passe optionnels),
      tableau ≥ `md` / cartes en dessous, suppression en deux temps, entrée de navigation.
- [x] **Choix de l'employé dans le parcours de réservation** — `ClientDashboardController`
      expose les employés actifs et leurs prestations autorisées ; `storeReservation()` **valide
      côté serveur** l'appartenance au salon, le statut actif et l'autorisation sur la prestation
      (`Rule::exists` + contrôle d'appartenance) ; `Reservation.vue` affiche une étape « Employé »
      **adaptative** (absente si le salon n'a pas d'employé ou si aucun n'est autorisé pour la
      prestation choisie) et refuse la validation tant qu'aucun collaborateur n'est choisi.
- [x] **Modèle de capacité** — `ReservationPlanning` : la capacité du salon vaut
      `capacité d'un employé × nombre d'employés actifs`, et l'agenda de chaque employé est
      plafonné à une seule personne. Un salon **sans** employé garde le comportement historique
      (suite `ReservationReliabilityTest` inchangée et verte).
- [x] **Espace employé** — `EmployeDashboardController` (`index()`, `commandes()`,
      `updateCommande()`) + routes `GET /employe/dashboard`, `GET /employe/commandes`,
      `PATCH /employe/commandes/{commande}` + pages `Employe/Dashboard.vue` et
      `Employe/Commandes.vue`. L'employé ne voit que les réservations qui lui sont **confiées** ;
      `CommandePolicy::updateStatut` lui permet `confirmee`, `terminee`, `no_show` (ni refus ni
      annulation). Transition non autorisée → **409**, comme pour le professionnel.
- [x] **Tests** — `tests/Feature/EmployesTest.php` : 23 cas / 111 assertions (création,
      prestations autorisées, compte de connexion, e-mail déjà utilisé, suppression bloquée par
      l'historique, isolation entre salons, 403 des clients, proposition des employés actifs,
      réservation avec employé, refus d'un employé étranger / non autorisé / inactif, capacité en
      parallèle, agenda et statuts de l'espace employé, redirection après connexion).

### Vérifications — vague 1b — employés du salon

`php artisan test` ✅ **128 tests / 697 assertions** (119 s, code de sortie 0) ·
`npm run build` ✅ (nouveau chunk `Employes-D47Z60Ny.js`) · `vendor/bin/pint --test` ✅ ·
`php artisan migrate --force` ✅ (migrations **additives** appliquées sur `karim_cut_db`, aucune
donnée existante modifiée) · schéma vérifié en base : tables `employees` et `employee_services`,
colonne `commandes.employee_id`, contrainte `chk_users_role` à 5 rôles · `docs/` contient
exactement les 9 fichiers exigés ✅

### Limites assumées — vague 1b — employés du salon

- Le **planning par employé** (horaires et jours disponibles propres à chaque collaborateur) n'est
  pas implémenté : l'employé travaille dans les horaires du salon (à prévoir dans une vague
  ultérieure, avec `days_off` / `availability_slots`).
- La **notification client** lors d'un changement de statut par l'employé réutilise
  `ReservationStatusNotification` : le client est bien prévenu.
- Pas de RBAC granulaire : `employe` reste un rôle unique, pas un ensemble de permissions.

### Problèmes rencontrés — vague 1b — employés du salon

- **Tests de capacité** — la première version du test « un employé ne peut pas être réservé deux
  fois le même jour » était mal calibrée : avec une fenêtre de 120 minutes et un seul employé,
  deux réservations de 60 minutes tenaient legitimately. Le test a été **recalé sur deux
  employés** et une fenêtre 09:00–11:00 : le troisième rendez-vous pour l'employé A est refusé par
  le contrôle de capacité **de l'employé**, tandis que l'employé B peut encore réserver.
- **Modèle de capacité** — la capacité d'un salon est passée de « une personne » à « N personnes »
  en fonction des employés actifs : la règle historique (réserver des créneaux consécutifs sans
  dépassement de fenêtre) a été conservée **par employé**, ce qui garantit qu'un salon sans
  employé se comporte exactement comme avant.

---

## Intervention précédente — Chantier 4, vague 1a : les favoris du client (19/11/2026)

**Date : 19/11/2026**
**Type :** **Chantier 4 — complétion métier, vague 1a : les favoris du client** (spec §33).
**Portée :** 1 migration additive (`favorites`), 1 modèle (`Favorite`), 1 contrôleur
(`FavorisController`), 3 routes, 1 nouvelle page (`Client/Favoris.vue`), 1 composant modifié
(`Client/PrestataireProfil.vue`), 1 entrée de navigation, 10 tests, 5 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Tâches terminées — vague 1a — favoris du client

- [x] **Table `favorites`** — migration `2026_11_18_120000_create_favorites_table.php`, **additive** :
      `user_id`, `prestataire_id`, timestamps, index **unique `(user_id, prestataire_id)`**, index
      `(prestataire_id)`, `ON DELETE CASCADE` des deux côtés. Appliquée sur la base de
      développement (`php artisan migrate --force`) : `2026_11_18_120000_create_favorites_table … DONE`.
- [x] **Modèle `App\Models\Favorite`** + relations `User::favoris()` et `User::favorisRecus()`.
- [x] **Contrôleur `App\Http\Controllers\FavorisController`** — `index()` (liste paginée de 12,
      note moyenne par professionnel via `NoteAvis`), `store()` (ajout **idempotent**),
      `destroy()` (retrait limité aux favoris du client connecté).
- [x] **Routes** (groupe `client`) : `GET /client/favoris`, `POST /client/favoris/{prestataire}`
      (`throttle:20,1`), `DELETE /client/favoris/{prestataire}`.
- [x] **Garde serveur** — seuls les professionnels **validés** (`role = prestataire` **et**
      `statut_validation = valide`) peuvent être mis en favori ; toute autre cible renvoie un
      **404** (le compte ne doit pas être deviné). Visiteur → redirection connexion ;
      professionnel → **403**.
- [x] **Interface** — bouton cœur (`aria-pressed`, `aria-label`) sur la fiche publique
      (`Client/PrestataireProfil.vue`, alimenté par le nouvel indicateur `est_favori` de
      `ClientDashboardController::showPrestataire()`), page « Mes favoris »
      (`Client/Favoris.vue` : photo, note, adresse, bouton « Retirer », état vide, pagination) et
      entrée « Mes favoris » dans la navigation client (`AuthenticatedLayout.vue`).
- [x] **Tests** — `tests/Feature/FavorisTest.php` : 10 cas (ajout, idempotence, retrait,
      isolation entre deux clients, rejet d'un non-professionnel, rejet d'un professionnel non
      validé, redirection du visiteur, 403 du professionnel, contenu de la page Inertia, bascule
      de `est_favori`).
- [x] **Correctif d'environnement sous Apache** — `bootstrap/app.php` : `Env::disablePutenv()`
      (voir la section « Correctif d'environnement » plus bas).

### Vérifications — vague 1a — favoris du client

`php artisan test` ✅ **105 tests / 586 assertions** · `npm run build` ✅ ·
`vendor/bin/pint --test` ✅ · `php artisan migrate --force` ✅ (migration additive, aucune
donnée existante modifiée) · `docs/` contient exactement les 9 fichiers exigés ✅

**Parcours navigateur vérifié de bout en bout** (Chrome headless, protocole DevTools, serveur
dédié `php -S` avec opcache activé) :

| Étape | Résultat observé |
| --- | --- |
| Connexion (`temp.favoris@local.test`) | redirection vers `/client/dashboard` ✅ |
| Fiche publique `/professionnels/4` | bouton cœur `aria-pressed="false"`, libellé « Ajouter aux favoris » ✅ |
| Clic sur le cœur | bascule `aria-pressed="true"`, libellé « Retirer des favoris » ✅ |
| Chaîne HTTP relevée | `POST /client/favoris/4` → **302** → `GET /professionnels/4` → **200** (`application/json`, page Inertia) ✅ |
| Rechargement de la fiche | l'état serveur est bien « Retirer des favoris » (persistance confirmée) ✅ |
| Page `/client/favoris` | 1 carte affichée : *Herman junior*, Douala, 5,0 (1 avis), « Ajouté le 2026-11-20 », bouton « Retirer » ✅ |
| Erreurs JavaScript console | **aucune** ✅ |

Captures d'écran produites : `storage/app/favoris-fiche.png` et `storage/app/favoris-liste.png`.

> Le **302** observé est le comportement **normal** d'Inertia : `axios` suit la redirection et
> réapplique la page renvoyée côté client. Ce n'est pas une erreur.

### Problèmes rencontrés — vague 1a — favoris du client

- **Correctif d'environnement — `APP_KEY` aléatoirement absent sous Apache** (cause réelle de
  **HTTP 500 intermittents** pour les utilisateurs, pas un défaut métier) :
  Apache XAMPP fonctionne en `mpm_winnt`, c'est-à-dire **150 threads dans un seul processus**,
  qui partagent le même bloc d'environnement. Laravel écrivait les variables de `.env` dans
  l'environnement du processus (`putenv`), et `phpdotenv` **ne réécrit jamais** une variable déjà
  présente (`ImmutableWriter`). Résultat : selon le thread qui traitait la requête, `APP_KEY`
  pouvait manquer → **500**. Correctif appliqué dans `bootstrap/app.php` :
  `Env::disablePutenv()` (les variables ne sont plus injectées que dans `$_ENV` / `$_SERVER`).
  Vérification : 100 requêtes concurrentes → **100 × 200** (avant : 97 × 200 / 3 × 500).
- **Serveur de développement très lent** : le `php.ini` de XAMPP a la ligne
  `;zend_extension=opcache` **commentée** — l'OPcache n'est donc **pas chargé**, et chaque
  requête re-analyse tout le framework (démarrage Laravel ≈ 5 s, requêtes parfois > 120 s,
  « Maximum execution time of 120 seconds exceeded »). Le `laravel-debugbar` (actif car
  `APP_DEBUG=true`) aggrave la consommation mémoire sur une machine déjà sous tension
  (≈ 1,3 Go libre sur 7,55 Go) et `/_debugbar/open` renvoie **500**.
  **Ce n'est pas un défaut de l'application** : MySQL est sain, le back-end répond correctement.
  **Contournement utilisé pour la vérification** : serveur dédié lancé depuis `public/` avec
  `php -d zend_extension=opcache -d opcache.enable=1 -S 127.0.0.1:8080 .../server.php`
  (temps de réponse passé de ~5 s à **16–83 ms**) et **assets compilés** (`npm run build`) au
  lieu du serveur Vite.
  ⚠️ **Point d'attention pour le responsable** : l'OPcache reste désactivé pour Apache tant que
  la ligne `zend_extension=opcache` du `php.ini` de XAMPP n'est pas décommentée. C'est un
  réglage **hors dépôt** ; le correctif durable serait de l'activer dans XAMPP (et de passer
  `APP_DEBUG=false` hors développement).

---

## Intervention précédente — Ménage, formatage et corrections front (18/11/2026)

**Date : 18/11/2026**
**Type :** **Ménage, formatage et corrections front** — fin du chantier 3 (items 3.7, 3.8, 3.15),
items 5.3 et 5.4 du plan, et correction de la **page d'accueil blanche**.
**Portée :** 14 fichiers Vue supprimés (code mort), 70 fichiers remis aux normes Laravel Pint,
1 vue corrigée, 1 entrée Vite consolidée, 1 dépendance npm retirée, 5 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**
**Accord explicite du responsable obtenu** pour la suppression du code mort et pour le chantier 4.

### Diagnostic et correction de la page d'accueil blanche

- **Symptôme** : la page d'accueil s'affichait entièrement vide (`#app` sans contenu), alors que
  le back-end répondait 200 et que les routes Inertia étaient correctes.
- **Cause racine** (capturée via Chrome headless, console) : le serveur de développement Vite
  écoutait sur l'adresse IPv6 `[::1:5173]`, et les navigateurs **rejettent** une adresse IPv6
  littérale comme source de CSP (« contains an invalid source »). Les scripts de Vite étaient donc
  bloqués : `script-src` ne couvrait que `localhost:5173`.
- **Correction** : `vite.config.js` force `server.host = '127.0.0.1'` ; `SecurityHeaders` déduit
  désormais les origines autorisées du fichier `public/hot` et **écarte toute origine non
  conforme**. Test de non-régression : `SecurityHardeningTest::test_the_csp_allows_the_vite_development_server`.
- **Vérification** : rendu complet de 4 pages en Chrome headless, aucune violation de CSP.

### Tâches terminées — ménage et corrections front

- [x] **3.7 — Pages mortes supprimées** — `resources/js/Pages/Welcome.vue` (577 l., marketing
      Laravel) et `resources/js/Pages/Dashboard.vue`. Aucune route ne les cible.
- [x] **12 composants Breeze supprimés** — `ApplicationLogo`, `Checkbox`, `DangerButton`,
      `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `NavLink`, `PrimaryButton`,
      `ResponsiveNavLink`, `SecondaryButton`, `TextInput` : aucun n'était importé, le Design
      System v2 (`Kc*`) les remplace.
- [x] **Suppression annulée après vérification** — `Components/Modal.vue` et les 3 partials de
      `Pages/Profile/Partials/` **sont importés** (`Profile/Edit.vue` → `DeleteUserForm.vue` →
      `Modal.vue`). Leur suppression avait cassé le build Vite ; ils ont été restaurés depuis HEAD.
- [x] **3.8 — Entrée Vite unique** — `resources/views/app.blade.php` ne déclare plus que
      `@vite(['resources/js/app.js'])` ; la résolution des pages se fait par
      `import.meta.glob('./Pages/**/*.vue')`.
- [x] **3.15 / 5.3 — `@tailwindcss/vite` retiré** — il embarquait une **seconde copie de
      Tailwind v4** dans `node_modules`. `npm run build` revérifié ✅.
- [x] **5.4 — Formatage Laravel Pint** — 70 fichiers remis aux normes ; `vendor/bin/pint --test`
      ne signale **plus rien**. Modifications **purement cosmétiques** (imports, espaces, accolades,
      fins de ligne LF conformes à `.gitattributes`). Aucun changement de comportement.
- [x] **5.4 — Décision sur Pest** — la suite reste en **PHPUnit** (95 tests / 528 assertions) ;
      `pestphp/pest` est **conservé mais inerte** (pas de `tests/Pest.php`, aucune extension Pest
      dans `phpunit.xml`). Son retrait a été tenté mais **Packagist et GitHub sont injoignables
      depuis cet environnement** : la commande échoue sans modifier le dépôt.
- [x] **Encodage de `Home.vue`** — l'apostrophe de « Ce qu'en disent » était doublement encodée
      (`C3 A2 C2 80 C2 99`) et s'affichait de travers.

### Vérifications — ménage et corrections front

`php artisan test` ✅ **95 tests / 528 assertions** (155 s) · `npm run build` ✅ ·
`vendor/bin/pint --test` ✅ · `docs/` contient exactement les 9 fichiers exigés ✅

---

## Intervention précédente — Chantier 2 : fiabilité fonctionnelle

**Date : 18/11/2026**
**Type :** **Chantier 2 — Fiabilité fonctionnelle** (demande du responsable : « passer au chantier 2 »),
corrections 2.1 à 2.14 de `docs/DEVELOPMENT_PLAN.md`.
**Portée :** 3 classes de support créées, 1 commande console créée, 2 migrations créées,
1 fichier de test créé (16 tests), 13 fichiers applicatifs modifiés, 5 pages Vue ajustées,
8 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.** Les trois
migrations du chantier sont **additives** (colonnes, index, contraintes) : aucune donnée existante
n'a été modifiée.

### Tâches terminées — chantier 2 — fiabilité fonctionnelle

- [x] **2.1 / 2.2 — Détection des conflits de réservation** — `App\Support\ReservationBooking`
      centralise la création d'une réservation : jour ouvert vérifié, capacité de la journée
      vérifiée (durée déjà occupée + durée demandée ≤ fenêtre d'ouverture), montant et commission
      calculés **par le serveur**. Écriture en transaction avec verrou sur la fiche du
      professionnel.
- [x] **2.3 — Cycle de vie complet de la commande** — `Commande::TRANSITIONS` formalise les
      transitions autorisées ; le professionnel peut confirmer, refuser, annuler, marquer la
      prestation terminée ou le client absent. Une transition non autorisée répond **409**.
      Statuts ajoutés : `refusee`, `annulee`, `terminee`, `no_show`.
- [x] **2.4 — Annulation et reprogrammation par le client** — deux routes dédiées
      (`PATCH /client/commandes/{commande}/annuler` et `.../reprogrammer`), autorisées par
      `CommandePolicy::cancel()` / `::reschedule()` (sa propre commande, et seulement tant que la
      prestation n'a pas eu lieu). La reprogrammation applique les **mêmes** règles de planning que
      la création.
- [x] **2.5 — Commission figée sur la commande** — `commandes.taux_commission` enregistre le taux
      au moment de la réservation ; le paiement utilise ce taux, pas le taux global. Un changement
      ultérieur du taux ne réécrit plus l'historique financier.
- [x] **2.6 — Prestation et durée rattachées à la commande** — `commandes.service_id` (clé
      étrangère `services`, `nullOnDelete`) et `commandes.duree_minutes` : la commande ne dépend
      plus d'un nom de prestation recopié en texte.
- [x] **2.7 — Planification lue au moment de réserver** — `App\Support\ReservationPlanning` lit les
      disponibilités du professionnel (`jour_semaine` ISO, fenêtre d'ouverture).
- [x] **2.8 — Pagination des listes** — commandes client (10/page), paiements client et
      professionnel (10/page), avis (10/page) et commandes évaluables (5/page).
- [x] **2.9 — Expiration automatique des abonnements** — commande `karimcut:expire-abonnements`,
      planifiée chaque jour à 00 h 15 (`routes/console.php`). Les compteurs « actifs » de
      l'espace Super Admin excluent en plus les abonnements échus même si la tâche n'a pas encore
      tourné.
- [x] **2.10 — Quotas par offre** — `App\Support\PlanLimites` : l'offre gratuite limite à
      **5 prestations**. Les quotas sont configurables dans `config/abonnements.php`.
- [x] **2.11 — Un seul paiement par commande** — **index unique** sur `paiements.commande_id`.
- [x] **2.12 — Index de performance** — 20 index ajoutés (rôles, planning prestataire, historique
      client, détection de conflits, listes de paiements et d'avis).
- [x] **2.13 — Contraintes `CHECK`** — `users.role`, `commandes.statut`, `paiements.statut`,
      `abonnements.statut` (MySQL/MariaDB uniquement : SQLite ne permet pas d'ajouter une
      contrainte CHECK à une table existante).
- [x] **2.14 — Compteurs et statistiques** — le nombre de rendez-vous à venir et les statistiques
      de paiement ne sont plus calculés sur une collection tronquée.
- [x] **Vérifications** — `php artisan test` ✅ **94 tests / 524 assertions** (16 nouveaux tests
      dédiés dans `tests/Feature/ReservationReliabilityTest.php`) ; `npm run build` ✅ ;
      `php artisan migrate` ✅ (3 migrations additives appliquées sur la base de développement).

> ⚠️ **Pint n'a pas été appliqué à l'ensemble du dépôt** : `vendor/bin/pint --test` signale le code
> existant (~90 fichiers). Le dépôt n'a jamais été Pint-clean ; la mise en forme en place a été
> conservée plutôt que de reformater tout le code d'un coup.

---

## Intervention précédente — Chantier 1 : sécurité et corrections de fond

**Date : 18/11/2026**
**Type :** **Chantier 1 — Sécurité et corrections de fond** (demande du responsable : « passer au
chantier suivant »), corrections 1.1 à 1.15 de `docs/DEVELOPMENT_PLAN.md`.
**Portée :** 4 Policies créées, 1 middleware créé, 1 config créée, 1 vue d'erreur créée, 1 fichier de
test créé (13 tests), 15 fichiers applicatifs modifiés, 4 documents mis à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Tâches terminées — chantier 1 — sécurité

- [x] **1.1 / 1.2 — Paiement dicté par le serveur** — `PaiementController::store()` n'accepte plus que
      `moyen_paiement` (whitelist `Paiement::MOYENS_PAIEMENT`). Statut (`STATUT_PAYE`), `reference`
      (`KC-######-XXXXXXXX`) et montants sont produits par le serveur. Écriture dans une transaction
      avec `lockForUpdate()` sur la commande ; **un paiement existant n'est jamais réécrit** ; une
      commande `annulee` n'est pas payable (`Commande::peutEtrePayee()`).
- [x] **1.3 / 1.4 — Rôle et vérification d'e-mail** — déjà résolus au chantier 0 (rôle dans le
      `$fillable` de `User`, `MustVerifyEmail` rétabli). **Vérifiés**.
- [x] **1.5 — Middleware `role` fail-closed** — un rôle absent ou inconnu donne 403
      (`User::ROLES`), plus de repli silencieux sur `client`.
- [x] **1.6 — Plafond des frais** — `FRAIS_DEPLACEMENT_MAX = 1 000 000` ; `montant_total` recalculé
      côté serveur (`montant + frais`), la valeur du navigateur est ignorée.
- [x] **1.7 — Policies** — `CommandePolicy`, `PaiementPolicy`, `MessagePolicy`, `ReviewPolicy` ;
      `Controller` utilise `AuthorizesRequests`. Les vérifications ad hoc des contrôleurs ont été
      remplacées.
- [x] **1.8 — Throttles** — inscription et connexion `5,1` ; réservation, avis et paiement `10,1` ;
      messagerie (client et prestataire) `20,1` ; abonnements `5,1`.
- [x] **1.9 — Type MIME réel des images** — `verifierImages()` contrôle le MIME déclaré **et** la
      signature réelle (`getimagesize()`) : JPEG, PNG ou WebP uniquement.
- [x] **1.10 — Moteur InnoDB** — forcé sur MySQL et MariaDB ; `DB_DATABASE` aligné sur
      `karim_cut_db`.
- [x] **1.11 — Suppression de l'introspection du schéma** — `EnsureAccountIsActive` ne fait plus
      de `Schema::hasColumn()` (1 requête MySQL par requête HTTP).
- [x] **1.12 — `config/inertia.php`** — publié en complet (le fichier de l'application remplace la
      config du paquet), avec `ssr.enabled => false`.
- [x] **1.13 — En-têtes de sécurité** — `SecurityHeaders` (groupe `web`) : `X-Content-Type-Options`,
      `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` et CSP. CSP construite
      **conditionnellement** (les directives en double sont ignorées par les navigateurs) : en local,
      Vite est autorisé. HSTS uniquement en TLS.
- [x] **1.14 — Durcissement des sessions** — `SESSION_ENCRYPT` et `SESSION_SECURE_COOKIE` à `true` en
      production, `false`/`null` ailleurs (le cookie `secure` casserait le développement en HTTP
      local). `TELESCOPE_ENABLED=false` documenté.
- [x] **1.15 — Gestionnaire d'exceptions** — hors `local`, une exception non gérée est journalisée
      puis servie en page générique sans trace (`errors/generic.blade.php`), ou en JSON si attendu.
      Les exceptions HTTP, de validation, d'authentification et d'autorisation restent natives.
- [x] **Transitions de commande** — `Commande::TRANSITIONS` formalise les changements de statut
      autorisés ; `PrestataireDashboardController::updateCommande()` répond 409 si la demande a déjà
      été traitée.
- [x] **Vérifications** — `php artisan test` ✅ **78 tests / 463 assertions** (13 nouveaux tests
      dédiés dans `tests/Feature/SecurityHardeningTest.php`).

> ⚠️ **Pint n'a pas été appliqué à l'ensemble du dépôt** : `vendor/bin/pint --test` signale le code
> existant (~90 fichiers). Le dépôt n'a jamais été Pint-clean ; la mise en forme en place a été
> conservée plutôt que de reformater tout le code d'un coup.

---

## Intervention précédente — notifications croisées client ↔ professionnel

**Date : 17-18/11/2026**
**Type :** **notifications croisées** entre l'espace client et l'espace professionnel (demande du
responsable : « lorsque le client effectue une réservation ou laisse un message à un prestataire,
il doit recevoir une notification, et pareillement du côté du prestataire »).
**Portée :** 1 classe de base + 4 notifications métier créées, 1 classe de support, 4 contrôleurs
branchés, 2 pages frontend ajustées, 1 fichier de test (8 tests).
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.** Commit `57a3adf`
sur `main` (aucun dépôt distant configuré : rien n'a été poussé).

### Tâches terminées — notifications croisées

- [x] **Réservation → professionnel** — `ReservationRequestedNotification` : à la création d'une
      commande, le professionnel reçoit une notification (client, prestation, date) avec un lien
      vers ses commandes.
- [x] **Décision → client** — `ReservationStatusNotification` : quand le professionnel confirme ou
      refuse, le client reçoit la notification correspondante (« Réservation confirmée » /
      « Réservation refusée »), avec un lien vers ses commandes.
- [x] **Message → interlocuteur (les deux sens)** — `NewMessageNotification` : le client notifie le
      professionnel et inversement. L'auteur n'est **pas** notifié de son propre message.
- [x] **Paiement → professionnel** — `PaymentRecordedNotification` : notifié **une seule fois** par
      paiement (`$paiement->wasRecentlyCreated`), pas à chaque réécriture.
- [x] **Liens de navigation** — chaque notification porte une URL (`url`) : titre cliquable dans la
      cloche, bouton « Voir » sur la page « Centre de notifications ».
- [x] **Ordre d'affichage fiable** — marqueur `sent_at` à la micro-seconde dans la charge utile et
      tri en PHP (`App\Support\NotificationFeed`) : la colonne `created_at` étant à la seconde,
      l'ordre de deux notifications créées dans la même seconde était arbitraire.
- [x] **Source unique de mise en forme** — `App\Support\NotificationFeed` remplace la logique
      dupliquée entre `HandleInertiaRequests` et `NotificationController`.
- [x] **Classe de base** — `App\Notifications\KcNotification` : canal `database`, format
      normalisé `title` / `message` / `type` / `url` / `sent_at` ; les 6 notifications de
      l'application en héritent.
- [x] **Vérifications** — `php artisan test` ✅ **65 tests / 413 assertions** (dont 8 nouveaux tests
      dédiés) ; lecture seule sur la base de développement MySQL ✅ (2 notifications existantes
      lues et ordonnées correctement, aucune écriture).

---

## Intervention précédente — barre supérieure + compte Super Admin

**Date : 17/11/2026**
**Type :** **barre supérieure** — navigation en haut, **cloche de notifications** et **menu profil**
en haut à droite (demande du responsable), + création d'un compte Super Admin de développement.
**Portée :** 2 composants `Kc*` créés, 1 utilitaire front, 1 prop partagée, 2 routes ajoutées,
2 layouts refondus, 1 page déplacée, 1 fichier de test (5 tests).
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.** Le commit
`efcf22b` est sur `main` (aucun dépôt distant configuré : rien n'a été poussé).

### Tâches terminées — barre supérieure

- [x] **Navigation en haut** — la barre latérale de l'espace connecté est remplacée par une barre
      supérieure : logo à gauche, navigation horizontale à partir de `xl`, tiroir latéral en dessous
      (`KcDrawer` gains la prop `hide-from`). Le profil et la déconnexion ne sont plus dupliqués.
- [x] **Cloche de notifications en haut à droite** — `KcNotificationBell` : compteur de non-lus,
      dernières notifications réelles, marquage « lu » en un clic, lien « Tout voir », état vide.
- [x] **Menu profil en haut à droite** — `KcUserMenu` : avatar, nom, e-mail, badge de rôle,
      « Mon espace », « Mon profil », « Déconnexion ».
- [x] **Données réelles** — la cloche lit la prop partagée `notificationsSummary`
      (`HandleInertiaRequests`) : compteur + 5 dernières notifications issues de la table
      `notifications`. Aucun chiffre codé en dur.
- [x] **Notifications ouvertes à tous les rôles** — routes `notifications.index` et
      `notifications.read` pour tout utilisateur connecté ; la page `Client/Notifications.vue` a été
      déplacée en `Notifications/Index.vue` et rendue sensible au rôle. Les routes
      `client.notifications` et `client.notifications.read` restent enregistrées et fonctionnelles.
- [x] **Accessibilité** — `aria-expanded` / `aria-haspopup` sur les déclencheurs, fermeture au clic
      extérieur et à `Échap`, focus rendu au bouton, libellé vocal du compteur de notifications.
- [x] **Compte Super Admin de développement** — `karimcut@gmail.com` créé sur la base de
      développement (`role = super_admin`, `actif`, e-mail vérifié), connexion et accès
      `/super-admin/*` vérifiés en exécution. Mot de passe faible : à changer. Détail plus bas.
- [x] **Vérifications** — `npm run build` ✅ (1 min 27 s, 37/37 pages au manifeste) ;
      `php artisan test` ✅ **57 tests / 317 assertions** (dont 5 nouveaux tests dédiés à la barre
      supérieure).

---

## Intervention précédente — refonte UI/UX complète

**Date : 17/11/2026**
**Type :** **refonte UI/UX complète et premium** (mission « Refonte UI/UX complète et premium de
KARIM-CUT ») — construction du Design System v2, remplacement des données de démonstration par des
données réelles, unification des notifications, mobile-first sur toutes les surfaces.
**Portée :** 27 composants `Kc*` créés, 3 classes de support applicatif, 2 utilitaires front,
1 contrôleur d'accueil, 1 dossier `lang/fr`, 34 pages reprises, 3 layouts refondus, 6 documentations
mises à jour.
**Aucune commande destructrice. Aucune donnée supprimée. Aucune route modifiée. Aucun flux métier
touché.** Le commit est sur `main` (aucun dépôt distant configuré : rien n'a été poussé).

### Tâches terminées — refonte UI/UX

- [x] **Analyse du code existant** — 80 composants Vue, 41 pages, 3 layouts, 58 routes, 10 modèles.
- [x] **Design System v2** — 27 composants `Kc*` + tokens Tailwind dédiés (couleurs `kc.*`, ombres,
      rayons, typographie `display`, transitions, animations, `zIndex`).
- [x] **Données de démonstration supprimées** — accueil, tableaux de bord admin / super-admin,
      recherche, fiche publique prestataire, paiements, abonnements : tous alimentés par des
      agrégats réels (`HomeController`, `App\Support\NoteAvis`, `App\Support\Libelle`,
      `App\Support\PrestataireFiche`).
- [x] **Notifications unifiées** — un `KcToaster` par layout au lieu d'une quinzaine de blocs de
      messages dupliqués ; `pushToast()` (`resources/js/utils/toaster.js`) pour notifier depuis
      n'importe quelle page.
- [x] **Erreurs de validation visibles partout** — `KcValidationErrors` global (bandeau 422) dans
      les layouts `Authenticated` et `Public` + `onError` sur chaque mutation.
- [x] **Responsive mobile-first** — chaque tableau large existe en version **cartes** (`< md`) et
      version **tableau** (`≥ md`) ; navigation mobile par tiroir ; formulaires et tableaux de bord
      repensés.
- [x] **États d'interface** — états vides (`KcEmptyState`), chargement (`KcSkeleton`, `KcButton
      loading`), confirmations explicites en page (jamais `window.confirm`).
- [x] **Accessibilité** — `aria-label` sur les boutons icônes seuls, `aria-current="page"`,
      `role="log"` + `aria-live="polite"` sur la messagerie, `aria-expanded`/`aria-controls` sur le
      menu mobile, `v-html` = 0 occurrence, `props.csrf` = 0 occurrence.
- [x] **Internationalisation** — dossier `lang/fr` (4 fichiers), pages `Auth/*`, `Profile/*` et
      `AuthenticatedLayout` en français, format de devise unifié (`1 234 567 FCFA` côté client
      **et** côté serveur), notes affichées « 4,9 ».
- [x] **Chantier 3 du plan de développement** — 13 items sur 15 corrigés (3.7 / 3.8 / 3.15
      restants, voir `docs/DEVELOPMENT_PLAN.md`).

---

## Intervention précédente

**Date : 16/11/2026**
**Type :** audit complet (Phases 1 à 3) + documentation (Phase 7) + **chantier 0 : restauration
de l'application** (autorisation du responsable).
**Portée :** 9 fichiers source reconstitués, modèle `User` complété, 2 tests Breeze obsolètes
adaptés. **Aucune commande destructrice. Aucune donnée de la base de développement modifiée**
(les 19 migrations restent enregistrées comme appliquées).

---

## État global

| Indicateur | Valeur |
| --- | --- |
| Stack | Laravel 12.69.3 · PHP 8.2.12 · Inertia 2.0.28 · Vue 3.5.43 · Tailwind 3.4.19 · Vite 7.3.7 |
| Base de dev | MySQL/MariaDB 10.4.32 (XAMPP), base `karim_cut_db` |
| Migrations | 26 fichiers, ✅ **plus aucune vide** (5 reconstituées) |
| Modèles | 12 fichiers, ✅ **plus aucun vide** (4 reconstitués) |
| Tests | ✅ **158 tests / 919 assertions — tous verts** (vérifié le 23/11/2026) |
| Build front | `npm run build` ✅ (vérifié le 23/11/2026) |
| Formatage | ✅ `vendor/bin/pint --test` **propre** (70 fichiers remis aux normes le 18/11/2026) |
| Composants Vue | 72 fichiers `.vue`, ✅ **tous compilent** (82 avant ménage, 14 fichiers morts supprimés le 18/11/2026, 1 page ajoutée le 19/11/2026, 3 pages ajoutées le 21/11/2026) |
| Design System | ✅ **29 composants `Kc*`** + tokens Tailwind dédiés |
| Git | ✅ dépôt initialisé le 16/11/2026 — branche `main`, commits `7ef918c` (état initial), `ee357ab` (chantier 0), `90fdfb7` (Design System v2), `efcf22b` (barre supérieure), `57a3adf` (notifications croisées), `b85229b` + `f7381b2` (chantier 1), `81d58a4` (chantier 2), `498e9be` (page d'accueil blanche), `7b452a5` + `2658a0e` + `d5e6f3a` (ménage, formatage, documentation) |
| État de l'application | ✅ **fonctionnelle** (chantier 0 terminé) + **refonte UI/UX livrée** + **chantier 1 (sécurité) terminé** + **chantier 2 (fiabilité) terminé** + **chantier 3 (frontend) terminé** + **chantier 4 en cours** (vague 1a : favoris, livrée — vague 1b : employés du salon, livrée) |

---

## Tâches terminées

- [x] Inventaire de la stack technique et des versions (Phase 2).
- [x] Audit de l'architecture applicative : routes, contrôleurs, modèles, middleware, config.
- [x] Audit de la base de données : schéma réel MySQL relevé (lecture seule), 19 migrations analysées.
- [x] Audit du frontend : 41 fichiers `.vue`, build CSS vérifié, routes et pages croisées.
- [x] Exécution de la suite de tests et analyse de la cause racine des échecs.
- [x] Vérification des mises à jour disponibles (`composer outdated`, `npm outdated`).
- [x] Vérification de l'environnement (XAMPP, MySQL joignable, storage link).
- [x] Création du dossier `docs/` (9 fichiers) + réécriture du `README.md` racine.
- [x] Audit backend détaillé du flux inscription → réservation → paiement → avis (2ᵉ passe).
- [x] **Initialisation du dépôt Git** et commit de l'état initial (autorisation du responsable,
  16/11/2026) — branche `main`, commit `7ef918c`, 203 fichiers, aucun secret inclus
  (`.env` ignoré, seuls `.env.example`, `vendor/` et `node_modules/` exclus).
- [x] **Chantier 0 — restauration de l'application**
  - [x] 0.1 Écriture des 5 migrations (schéma cible = schéma MySQL réel)
  - [x] 0.2 Écriture des 4 modèles (`Commande`, `Service`, `PrestataireProfile`, `Setting`)
  - [x] 0.3 Complétion du modèle `User` (`$fillable` + `role`/`phone`/`adresse`, casts `actif`,
        7 relations, `MustVerifyEmail` rétabli)
  - [x] 0.4 Vérification : `php artisan migrate:status` → 19 migrations « Ran » (base de dev
        inchangée) ; `php artisan test` → **47/47 verts** ; modèles vérifiés sur la base réelle
        (agrégats : 2 utilisateurs, 1 profil, 1 service, 7 créneaux, 1 abonnement — données
        intactes)
  - [x] **Commit du chantier 0** (`ee357ab`, 20 fichiers — code + documentation) ; le commit
        initial `7ef918c` reste la sauvegarde de l'état d'origine.

### Constats de la 2ᵉ passe backend (intégrés à `SECURITY.md` et `FEATURES.md`)

| # | Constat | Gravité |
| --- | --- | --- |
| 1 | `MustVerifyEmail` commenté → le middleware `verified` laisse passer tout le monde | Critique |
| 2 | `role` absent du `$fillable` → `PrestataireProfile` **jamais créé** à l'inscription (bug en chaîne) | Critique |
| 3 | Statut + référence du paiement lus dans la requête → paiement déclaratif par le client | Critique |
| 4 | `Paiement::updateOrCreate` réécrit silencieusement un paiement existant | Élevée |
| 5 | `$commande->update(['statut' => 'confirmee'])` écrase le statut d'une commande annulée | Élevée |
| 6 | `RoleMiddleware` fail-open (`?? 'client'`) | Élevée |
| 7 | Aucun `throttle` sur inscription / réservation / messagerie / paiement / avis | Élevée |
| 8 | Aucun chemin ne mène au statut `terminee` (cycle de vie §15 rompu) | Élevée |
| 9 | Le planning (`disponibilites`) n'est jamais lu au moment de réserver | Élevée |
| 10 | Aucun job d'expiration des abonnements → les abonnements expirés restent `actif` | Moyenne |
| 11 | `EnsureAccountIsActive` → `Schema::hasColumn()` à chaque requête HTTP | Moyenne |
| 12 | `config/inertia.php` non publié → `ssr.enabled=true` par défaut | Moyenne |

> **Suites du chantier 0 :** les constats **1** (vérification d'email inopérante) et **2** (rôle
> non enregistré / profil prestataire jamais créé) sont corrigés et vérifiés par les tests.
> Les constats **3** (statut de paiement piloté par le navigateur), **4** (réécriture d'un
> paiement) et **5** (statut de commande écrasé) restent à traiter au chantier 1.

## Tâches en cours

- **Chantier 4 — complétion métier, vague 1** : ✅ **vague 1a livrée le 19/11/2026** (favoris, §33,
  *MVP 2*) · ✅ **vague 1b livrée le 21/11/2026** (employés du salon, §8/§13/§18, *MVP 1*) ·
  🔄 **vague 1c à démarrer** : catégories et variantes de prestations.

## Tâches à faire (par ordre)

1. **Chantier 0 — restaurer l'application** (voir `docs/DEVELOPMENT_PLAN.md`)
   - [x] 0.1 Écrire les 5 migrations vides (schéma cible dans `docs/DATABASE.md`)
   - [x] 0.2 Écrire les 4 modèles vides (`Commande`, `Service`, `PrestataireProfile`, `Setting`)
   - [x] 0.3 Compléter `app/Models/User.php` (`$fillable` + `role`/`actif` + 7 relations)
   - [x] 0.4 Vérifier : `php artisan migrate` puis `php artisan test` → 47 tests verts
2. **Chantier 1 — sécurité** — ✅ **terminé le 18/11/2026** : 1.1/1.2 paiement dicté par le serveur →
   1.5 middleware fail-closed → 1.6 plafond `frais_deplacement` → 1.7 Policies → 1.8 throttle →
   1.9 à 1.15. 1.3 et 1.4 étaient **déjà corrigés au chantier 0**. **78 tests verts.**
3. **Chantier 2 — fiabilité** — ✅ **terminé le 18/11/2026** : 2.1/2.2 conflits et planning lus au
   moment de réserver → 2.3 cycle de vie complet de la commande → 2.4 annulation et
   reprogrammation par le client → 2.5 commission figée → 2.6 prestation et durée rattachées →
   2.8 pagination → 2.9 expiration automatique des abonnements → 2.10 quotas par offre →
   2.11 un seul paiement par commande → 2.12/2.13 index et contraintes → 2.14 compteurs exacts.
   **94 tests verts.**
4. **Chantier 3 — frontend** — ✅ **terminé le 18/11/2026** : **15 items sur 15 corrigés**
   (3.1 formulaires 419, 3.2 notifications, 3.3/3.4 messages d'erreur, 3.5 traductions,
   3.6 pages Breeze traduites, 3.7 pages mortes supprimées, 3.8 entrée Vite unique,
   3.9 devise, 3.10 polling, 3.11 `createObjectURL`, 3.12 navigation, 3.13 accessibilité,
   3.14 données de maquette, 3.15 `@tailwindcss/vite` retiré).
5. **Chantier 4 — complétion métier** — 🔄 **en cours** (autorisé par le responsable le 18/11/2026) :
   ✅ **favoris (MVP 2) livré le 19/11/2026** → 🔄 employés du salon (MVP 1) → catégories et
   variantes → promotions → portefeuille et retraits → multi-salons → fidélité → géolocalisation →
   WhatsApp → analytics.
6. **Chantier 5 — outillage** (5.1 `git init` ✅ fait · 5.2 dossier `lang/fr` ✅ fait ·
   5.3 désinstallation de `@tailwindcss/vite` ✅ fait · 5.4 nettoyage des dépendances ✅ fait
   (Pint appliqué ; Pest conservé, sans réseau) · 5.6 seeders · 5.7 tests manquants · 5.8 CI)

---

## Fichiers modifiés lors de cette intervention

### Sécurité — déconnexion et retour arrière du navigateur (26/11/2026)

| Fichier | Action |
| --- | --- |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | modifié — la déconnexion renvoie une réponse Inertia « location visit » (`409` + `X-Inertia-Location`) : rechargement complet de la page, l'historique du navigateur ne peut plus réafficher le compte |
| `app/Http/Middleware/SecurityHeaders.php` | modifié — `Cache-Control: no-store, no-cache, must-revalidate, private` (+ `Pragma`, `Expires`) sur les réponses authentifiées ; les pages publiques restent admissibles au cache |
| `app/Http/Controllers/ProfileController.php` | modifié — suppression du compte : même réponse « location visit » pour les requêtes Inertia |
| `app/Http/Middleware/EnsureAccountIsActive.php` | modifié — compte suspendu : même réponse « location visit » pour les requêtes Inertia (l'erreur reste affichée sur la page de connexion) |
| `resources/js/app.js` | modifié — rechargement imposé si un document authentifié est restauré depuis le « bfcache » (`pageshow` + `event.persisted`) |
| `tests/Feature/Auth/AuthenticationTest.php` | modifié — 2 tests (rechargement imposé à la déconnexion, redirection vers `/login` après déconnexion) |
| `tests/Feature/SecurityHardeningTest.php` | modifié — 2 tests (`no-store` sur une réponse authentifiée, absence de `no-store` sur une réponse publique) |
| `docs/{CHANGELOG,PROGRESS,SECURITY}.md` | modifiés |

### Espace Super Admin — fiche, paiements, réglages, notifications (23/11/2026)

| Fichier | Action |
| --- | --- |
| `app/Support/ReglagesPlateforme.php` | **créé** — source unique des réglages de la plateforme (commission, numéros Orange Money / MTN MoMo, e-mail d'administration) ; stockage dans `settings`, **aucune migration** |
| `app/Support/Notificateur.php` | **créé** — envoi de notification tolérant aux pannes SMTP (journalisé, non bloquant) |
| `app/Http/Controllers/SuperAdminProfessionnelController.php` | **créé** — liste des professionnels + fiche complète (points à compléter) |
| `app/Http/Controllers/SuperAdminPaiementController.php` | **créé** — suivi des paiements, des commissions et du net reversé |
| `app/Http/Controllers/SuperAdminReglageController.php` | **créé** — coordonnées de collecte et e-mail d'administration |
| `app/Listeners/NotifierSuperAdmins.php` | **créé** — notification au Super Admin à l'inscription d'un professionnel (écouteur découvert automatiquement par Laravel) |
| `app/Notifications/NouveauProfessionnelNotification.php` | **créé** — notification interne + e-mail au Super Admin |
| `app/Notifications/KcNotification.php` | modifié — canal `mail` optionnel, charge utile e-mail |
| `app/Notifications/PrestataireValidationNotification.php` | modifié — canal `mail` activé, lien vers le dashboard professionnel |
| `app/Http/Controllers/SuperAdminDashboardController.php` | modifié — commission et coordonnées via `ReglagesPlateforme`, notification de validation tolérante |
| `app/Models/User.php` | modifié — `sendEmailVerificationNotification()` tolérant aux pannes SMTP |
| `app/Providers/AppServiceProvider.php` | modifié — retrait de l'enregistrement explicite de l'écouteur (doublon) |
| `routes/web.php` | modifié — 5 routes `super-admin` (professionnels, fiche, paiements, réglages, mise à jour des réglages) |
| `resources/js/Pages/SuperAdmin/Dashboard.vue` | modifié — charte graphique v2 réorganisée, validation déplacée vers la fiche |
| `resources/js/Pages/SuperAdmin/Professionnels.vue` | **créé** — liste des professionnels |
| `resources/js/Pages/SuperAdmin/Professionnel.vue` | **créé** — fiche du professionnel (validation / refus) |
| `resources/js/Pages/SuperAdmin/Paiements.vue` | **créé** — suivi des paiements et des commissions |
| `resources/js/Pages/SuperAdmin/Reglages.vue` | **créé** — réglages de la plateforme |
| `resources/js/Layouts/AuthenticatedLayout.vue` | modifié — navigation Super Admin enrichie |
| `tests/Feature/SuperAdminProfessionnelTest.php` | **créé** — 6 tests |
| `tests/Feature/SuperAdminReglageTest.php` | **créé** — 4 tests |
| `tests/Feature/SuperAdminPaiementTest.php` | **créé** — 3 tests |
| `tests/Feature/NotificationInscriptionProfessionnelTest.php` | **créé** — 5 tests |
| `docs/{ARCHITECTURE,CHANGELOG,DATABASE,FEATURES,PROGRESS}.md` | modifiés |

### Illustrations des prestations (22/11/2026)

| Fichier | Action |
| --- | --- |
| `database/migrations/2026_11_21_160000_add_image_to_services_table.php` | **créé** — colonne `services.image` nullable (additive) |
| `app/Support/ImageFichier.php` | **créé** — types MIME autorisés, vérification réelle du fichier, URL publique, suppression |
| `app/Models/Service.php` | modifié — `image` dans `$fillable` |
| `app/Http/Controllers/PrestataireDashboardController.php` | modifié — champ `image`, remplacement, retrait (`supprimer_image`), suppression du fichier |
| `app/Support/PrestataireFiche.php` | modifié — `image` dans le catalogue public, `photoUrl()` délégué à `ImageFichier` |
| `app/Http/Controllers/HomeController.php` | modifié — `image` dans les prestations vedettes |
| `resources/js/Components/KcCartePrestation.vue` | **créé** — carte partagée (illustration, description, prix, lieu, durée) |
| `resources/js/Pages/Prestataire/Services.vue` | modifié — champ « Illustration de la prestation », aperçu, retrait, vignettes |
| `resources/js/Pages/Client/PrestataireProfil.vue` | modifié — carte partagée |
| `resources/js/Pages/Prestataire/Apercu.vue` | modifié — carte partagée |
| `resources/js/Pages/Home.vue` | modifié — carte partagée (et libellé « À domicile » corrigé) |
| `tests/Feature/IllustrationsPrestationTest.php` | **créé** — 7 tests / 45 assertions |
| `docs/{ARCHITECTURE,CHANGELOG,DATABASE,FEATURES,PROGRESS}.md` | modifiés |

### Correctif — envois des formulaires avec fichiers (21/11/2026)

| Fichier | Action |
| --- | --- |
| `resources/js/utils/formulaire.js` | **créé** — `soumettreFormulaire()` : envoi classique sans fichier, `POST` + `_method` avec fichier |
| `resources/js/Pages/Prestataire/Profile.vue` | **modifié** — envoi via le helper, vérification côté client des champs obligatoires, résumé d'erreurs |
| `resources/js/Pages/Prestataire/Employes.vue` | **modifié** — envoi via le helper |
| `app/Http/Middleware/VerifierEnvoiMultipart.php` | **créé** — refus explicite (405) du multipart transporté par `PUT`/`PATCH`/`DELETE` |
| `bootstrap/app.php` | **modifié** — enregistrement du middleware `VerifierEnvoiMultipart` |
| `app/Http/Controllers/PrestataireProfileController.php` | **modifié** — `accepte_domicile` en `sometimes\|boolean`, lecture par `$request->boolean()` |
| `tests/Feature/EnvoiMultipartTest.php` | **créé** — 5 tests / 18 assertions |
| `docs/{ARCHITECTURE,CHANGELOG,PROGRESS}.md` | modifiés |

### Chantier 4 — vague 1b : employés du salon (21/11/2026)

| Fichier | Action |
| --- | --- |
| `database/migrations/2026_11_21_090000_create_employees_table.php` | **créé** — tables `employees` et `employee_services` (additive) |
| `database/migrations/2026_11_21_090100_add_employe_role_to_users_table.php` | **créé** — rôle `employe` dans `chk_users_role` |
| `app/Models/Employee.php` | **créé** — modèle Eloquent |
| `app/Models/User.php` | modifié — relations `employes()` et `ficheEmploye()`, rôle `employe` |
| `app/Models/Commande.php` | modifié — `employee_id` (remplissable) et relation `employee()` |
| `app/Policies/EmployeePolicy.php` | **créé** — isolation des fiches par salon |
| `app/Policies/CommandePolicy.php` | modifié — `view` et `updateStatut` pour l'employé assigné |
| `app/Http/Controllers/EmployeController.php` | **créé** — espace professionnel « Mes employés » |
| `app/Http/Controllers/EmployeDashboardController.php` | **créé** — espace de connexion employé |
| `app/Http/Controllers/ClientDashboardController.php` | modifié — employés proposés et validés à la réservation |
| `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | modifié — redirection `employe.dashboard` |
| `app/Support/ReservationPlanning.php` | modifié — capacité salon / capacité employé |
| `app/Support/ReservationBooking.php` | modifié — option `employee_id` |
| `routes/web.php` | modifié — 4 routes prestataire + groupe `employe` (3 routes) |
| `bootstrap/app.php` | modifié — rôle `employe` autorisé |
| `database/factories/EmployeeFactory.php` | **créé** |
| `resources/js/Pages/Prestataire/Employes.vue` | **créé** — page « Mes employés » |
| `resources/js/Pages/Employe/Dashboard.vue` | **créé** — agenda de l'employé |
| `resources/js/Pages/Employe/Commandes.vue` | **créé** — réservations de l'employé |
| `resources/js/Pages/Client/Reservation.vue` | modifié — étape « Employé » adaptative |
| `resources/js/Layouts/AuthenticatedLayout.vue` | modifié — navigation « Employés » et espace employé |
| `resources/js/utils/role.js` | modifié — libellé, badge et route du rôle `employe` |
| `tests/Feature/EmployesTest.php` | **créé** — 23 cas / 111 assertions |
| `docs/{ARCHITECTURE,DATABASE,FEATURES,SECURITY,CHANGELOG,PROGRESS}.md` | modifiés |

### Chantier 4 — vague 1a : favoris du client (19/11/2026)

| Fichier | Action |
| --- | --- |
| `database/migrations/2026_11_18_120000_create_favorites_table.php` | **créé** — table `favorites` (additive) |
| `app/Models/Favorite.php` | **créé** — modèle Eloquent |
| `app/Models/User.php` | modifié — relations `favoris()` et `favorisRecus()` |
| `database/factories/FavoriteFactory.php` | **créé** — fabrique de test |
| `app/Http/Controllers/FavorisController.php` | **créé** — `index`, `store`, `destroy` |
| `routes/web.php` | modifié — 3 routes `client.favoris*` |
| `app/Http/Controllers/ClientDashboardController.php` | modifié — indicateur `est_favori` |
| `resources/js/Pages/Client/PrestataireProfil.vue` | modifié — bouton cœur (`aria-pressed`) |
| `resources/js/Pages/Client/Favoris.vue` | **créé** — page « Mes favoris » |
| `resources/js/Layouts/AuthenticatedLayout.vue` | modifié — entrée « Mes favoris » |
| `tests/Feature/FavorisTest.php` | **créé** — 10 tests |
| `bootstrap/app.php` | modifié — `Env::disablePutenv()` (correctif d'environnement Apache/XAMPP) |
| `docs/{PROGRESS,CHANGELOG,FEATURES,DATABASE,ARCHITECTURE}.md` | mis à jour |

### Ménage, formatage et corrections front (18/11/2026)

| Fichier | Action |
| --- | --- |
| `resources/js/Components/{ApplicationLogo,Checkbox,DangerButton,Dropdown,DropdownLink,InputError,InputLabel,NavLink,PrimaryButton,ResponsiveNavLink,SecondaryButton,TextInput}.vue` | **supprimé** (code mort Breeze, aucun import) |
| `resources/js/Pages/Welcome.vue`, `resources/js/Pages/Dashboard.vue` | **supprimé** (pages mortes, aucune route) |
| `resources/views/app.blade.php` | modifié — `@vite(['resources/js/app.js'])` seul (3.8) |
| `package.json`, `package-lock.json` | modifié — `@tailwindcss/vite` retiré (3.15 / 5.3) |
| `app/Http/Middleware/SecurityHeaders.php` | modifié — origines CSP déduites de `public/hot`, origine IPv6 écartée |
| `vite.config.js` | modifié — `server.host = '127.0.0.1'` |
| `resources/js/Pages/Home.vue` | modifié — apostrophe de « Ce qu'en disent » (doublement encodée) |
| `tests/Feature/SecurityHardeningTest.php` | modifié — test de non-régression CSP |
| 70 fichiers PHP (`app/`, `bootstrap/`, `config/`, `database/`, `lang/`, `routes/`, `tests/`) | formatés (Pint 5.4) — **cosmetique uniquement** |
| `docs/{PROGRESS,CHANGELOG,ARCHITECTURE,DEVELOPMENT_PLAN}.md` | mis à jour |

> ⚠️ **Suppression annulée** : `resources/js/Components/Modal.vue` et les 3 partials de
> `resources/js/Pages/Profile/Partials/` ont été **supprimés puis restaurés** depuis HEAD — ils
> sont importés par `Profile/Edit.vue` et `DeleteUserForm.vue`, et leur suppression cassait
> `npm run build`. **Ils sont conservés.**

### Chantier 2 — fiabilité fonctionnelle (18/11/2026)

| Fichier | Action |
| --- | --- |
| `app/Support/ReservationBooking.php` | **créé** — création et reprogrammation d'une réservation (planning, capacité, montant, commission figée), transaction + verrou |
| `app/Support/ReservationPlanning.php` | **créé** — lecture du planning (jour ouvert, fenêtre, durée occupée) |
| `app/Support/PlanLimites.php` | **créé** — quotas par offre en cours |
| `app/Console/Commands/ExpireAbonnements.php` | **créé** — `karimcut:expire-abonnements` |
| `routes/console.php` | **modifié** — planification quotidienne à 00 h 15 |
| `app/Models/Commande.php` | **modifié** — `STATUTS`, `TRANSITIONS` completées, `statutsAutorises()`, `service_id`, `duree_minutes`, `taux_commission` |
| `app/Models/Paiement.php` | **modifié** — `STATUTS`, `STATUTS_PAYES`, `estEncaisse()` |
| `app/Models/Abonnement.php` | **modifié** — `STATUTS`, `estExpire()` |
| `app/Models/Setting.php` | **modifié** — `numericFor()` (lecture numérique d'un réglage texte) |
| `app/Policies/CommandePolicy.php` | **modifié** — `cancel()` et `reschedule()` |
| `app/Http/Controllers/ClientDashboardController.php` | **modifié** — réservation déléguée à `ReservationBooking`, annulation, reprogrammation, pagination des commandes |
| `app/Http/Controllers/PrestataireDashboardController.php` | **modifié** — cycle de vie complet (409 hors transition), quota des prestations, compteurs exacts |
| `app/Http/Controllers/PaiementController.php` | **modifié** — commission sur le taux figé, pagination, statistiques sur l'ensemble des paiements |
| `app/Http/Controllers/ReviewController.php` | **modifié** — pagination des avis et des commandes évaluables |
| `app/Http/Controllers/SuperAdminDashboardController.php` | **modifié** — taux de commission stocké sous forme numérique canonique |
| `app/Http/Controllers/SuperAdminAbonnementController.php` | **modifié** — compteurs « actifs » hors abonnements échus |
| `app/Http/Controllers/AbonnementController.php` | **modifié** — libellé « Expiré » |
| `app/Notifications/ReservationStatusNotification.php` | **modifié** — titres selon le statut (`refusee`, `annulee`, `terminee`, `no_show`) |
| `app/Support/Libelle.php` | **modifié** — « Refusée », « Client absent » |
| `config/abonnements.php` | **modifié** — quotas par offre |
| `routes/web.php` | **modifié** — routes `commandes.annuler` et `commandes.reprogrammer` |
| `database/migrations/2026_11_18_090000_add_reservation_details_to_commandes_table.php` | **créé** — `service_id`, `duree_minutes`, `taux_commission` |
| `database/migrations/2026_11_18_100000_add_performance_indexes.php` | **créé** — 20 index, dont l'index unique `paiements.commande_id` |
| `database/migrations/2026_11_18_110000_add_check_constraints.php` | **créé** — 4 contraintes `CHECK` (MySQL/MariaDB) |
| `database/factories/CommandeFactory.php` | **modifié** — durée, taux figé, commission calculée |
| `database/factories/PaiementFactory.php` | **modifié** — commission entière, statut aligné |
| `resources/js/Pages/Client/Commandes.vue` | **modifié** — annulation (confirmation en page), reprogrammation, pagination |
| `resources/js/Pages/Prestataire/Commandes.vue` | **modifié** — actions pilotées par le serveur |
| `resources/js/Pages/{Client,Prestataire}/Paiements.vue` | **modifié** — pagination |
| `resources/js/Pages/Client/Avis.vue` | **modifié** — deux paginateurs (`avis_page`) |
| `tests/Feature/ReservationReliabilityTest.php` | **créé** — 16 tests (conflits, commission figée, cycle de vie, pagination, expiration, quotas, paiement unique) |
| `tests/Feature/BidirectionalNotificationsTest.php` | **modifié** — le refus utilise désormais le statut `refusee` |
| `tests/Feature/SuperAdminFinanceTest.php` | **modifié** — taux de commission numérique |
| `docs/{DEVELOPMENT_PLAN,CHANGELOG,PROGRESS,DATABASE,FEATURES,SECURITY,ARCHITECTURE}.md` | mis à jour |

### Chantier 1 — sécurité et corrections de fond (18/11/2026)

| Fichier | Action |
| --- | --- |
| `app/Policies/CommandePolicy.php` | **créé** — `view` (participant), `update` (professionnel concerné) |
| `app/Policies/PaiementPolicy.php` | **créé** — `view`, `create` (participant + commande payable) |
| `app/Policies/MessagePolicy.php` | **créé** — `view` / `create` (participant à la commande) |
| `app/Policies/ReviewPolicy.php` | **créé** — `view`, `create` (client de la commande) |
| `app/Http/Middleware/SecurityHeaders.php` | **créé** — en-têtes de sécurité + CSP construite conditionnellement |
| `config/inertia.php` | **créé** — config Inertia complète, `ssr.enabled => false` |
| `resources/views/errors/generic.blade.php` | **créé** — page d'erreur 500 sans trace d'exécution |
| `app/Http/Controllers/PaiementController.php` | **modifié** — paiement dicté par le serveur, transaction + verrou, refus de réécriture, whitelist du moyen de paiement |
| `app/Http/Controllers/Controller.php` | **modifié** — utilise `AuthorizesRequests` |
| `app/Http/Controllers/ClientDashboardController.php` | **modifié** — plafond des frais de déplacement, `montant_total` recalculé côté serveur |
| `app/Http/Controllers/MessagerieController.php` | **modifié** — autorisations déléguées à `MessagePolicy` |
| `app/Http/Controllers/ReviewController.php` | **modifié** — autorisations déléguées à `ReviewPolicy` |
| `app/Http/Controllers/PrestataireDashboardController.php` | **modifié** — `CommandePolicy`, contrôle des transitions de statut (409) |
| `app/Http/Controllers/PrestataireProfileController.php` | **modifié** — vérification du type MIME réel des images |
| `app/Http/Middleware/RoleMiddleware.php` | **modifié** — fail-closed (rôle absent ou inconnu ⇒ 403) |
| `app/Http/Middleware/EnsureAccountIsActive.php` | **modifié** — suppression de l'introspection du schéma |
| `app/Models/Paiement.php` | **modifié** — constantes `MOYENS_PAIEMENT`, `STATUT_PAYE`, `STATUT_EN_ATTENTE` |
| `app/Models/Commande.php` | **modifié** — `TRANSITIONS`, `peutEtrePayee()`, `transitionAutorisee()` |
| `bootstrap/app.php` | **modifié** — `SecurityHeaders` dans le groupe `web`, gestionnaire d'exceptions personnalisé |
| `config/database.php` | **modifié** — moteur `InnoDB` forcé, `DB_DATABASE` aligné |
| `config/session.php` | **modifié** — `encrypt` et `secure` conditionnés à la production |
| `routes/web.php` | **modifié** — throttles réservation, avis, paiement, messagerie, abonnements |
| `routes/auth.php` | **modifié** — throttles inscription et connexion |
| `.env.example` | **modifié** — `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `TELESCOPE_ENABLED`, réglages de production |
| `tests/Feature/SecurityHardeningTest.php` | **créé** — 13 tests (paiement serveur, commande annulée, rôle inconnu, plafond des frais, en-têtes, throttle) |
| `tests/Feature/MarketplaceUserFlowsTest.php` | **modifié** — image PNG réelle pour le test de galerie (GD absent, les fichiers « fake » sont vides) |
| `docs/{DEVELOPMENT_PLAN,CHANGELOG,PROGRESS}.md` | mis à jour |

### Notifications croisées client ↔ professionnel (17-18/11/2026)

| Fichier | Action |
| --- | --- |
| `app/Notifications/KcNotification.php` | **créé** — classe de base (canal `database`, charge utile normalisée `title` / `message` / `type` / `url` / `sent_at`) |
| `app/Notifications/ReservationRequestedNotification.php` | **créé** — nouvelle demande de réservation → professionnel |
| `app/Notifications/ReservationStatusNotification.php` | **créé** — réservation confirmée / refusée → client |
| `app/Notifications/NewMessageNotification.php` | **créé** — nouveau message → interlocuteur (les deux sens) |
| `app/Notifications/PaymentRecordedNotification.php` | **créé** — paiement enregistré → professionnel |
| `app/Notifications/NewReviewNotification.php` | **modifié** — étend `KcNotification` |
| `app/Notifications/PrestataireValidationNotification.php` | **modifié** — étend `KcNotification` |
| `app/Support/NotificationFeed.php` | **créé** — mise en forme + tri déterministe des notifications (source unique) |
| `app/Http/Controllers/ClientDashboardController.php` | **modifié** — notifie le professionnel à la réservation |
| `app/Http/Controllers/PrestataireDashboardController.php` | **modifié** — notifie le client de la décision |
| `app/Http/Controllers/MessagerieController.php` | **modifié** — notifie l'interlocuteur du message |
| `app/Http/Controllers/PaiementController.php` | **modifié** — notifie le professionnel du paiement (une seule fois) |
| `app/Http/Middleware/HandleInertiaRequests.php` | **modifié** — `notificationsSummary` délégué à `NotificationFeed` |
| `app/Http/Controllers/NotificationController.php` | **modifié** — idem pour la page du centre de notifications |
| `resources/js/Components/KcNotificationBell.vue` | **modifié** — titre de notification cliquable (`url`) |
| `resources/js/Pages/Notifications/Index.vue` | **modifié** — bouton « Voir » vers l'URL de la notification |
| `tests/Feature/BidirectionalNotificationsTest.php` | **créé** — 8 tests (réservation, décision, messages bidirectionnels, paiement, cloche, page) |
| `docs/{ARCHITECTURE,CHANGELOG,FEATURES,PROGRESS}.md` | mis à jour |

### Barre supérieure + compte Super Admin (17/11/2026)

| Fichier | Action |
| --- | --- |
| `resources/js/Components/KcNotificationBell.vue` | **créé** — cloche, compteur de non-lus, panneau déroulant, marquage « lu » en un clic |
| `resources/js/Components/KcUserMenu.vue` | **créé** — avatar, identité, badge de rôle, « Mon espace », « Mon profil », « Déconnexion » |
| `resources/js/utils/role.js` | **créé** — libellés, badges et routes de départ par rôle |
| `resources/js/Layouts/AuthenticatedLayout.vue` | **refondu** — barre latérale supprimée, barre supérieure (navigation horizontale ≥ `xl`, tiroir en dessous), cloche + profil en haut à droite |
| `resources/js/Layouts/PublicLayout.vue` | **modifié** — cloche et menu profil dans l'en-tête public pour les visiteurs connectés |
| `resources/js/Components/KcDrawer.vue` | **modifié** — nouvelle prop `hide-from` (`lg` par défaut, `xl`, `none`) |
| `resources/js/Pages/Client/Notifications.vue` → `resources/js/Pages/Notifications/Index.vue` | **déplacé** — page rendue sensible au rôle (libellé d'espace, bouton « Retour », état vide) |
| `resources/js/Pages/Client/Dashboard.vue` | **modifié** — liens vers `notifications.index` |
| `app/Http/Middleware/HandleInertiaRequests.php` | **modifié** — prop partagée `notificationsSummary` (non-lus + 5 dernières notifications) |
| `app/Http/Controllers/NotificationController.php` | **modifié** — rend `Notifications/Index` |
| `routes/web.php` | **modifié** — routes `notifications.index` et `notifications.read` (tous rôles connectés). **Aucune route supprimée.** |
| `tests/Feature/TopBarNotificationsTest.php` | **créé** — 5 tests (prop partagée, compteur, marquage « lu », accès par rôle, refus visiteur) |
| `docs/{ARCHITECTURE,CHANGELOG,FEATURES,PROGRESS}.md` | mis à jour |

### Refonte UI/UX — Design System v2 (17/11/2026)

| Fichier | Action |
| --- | --- |
| `resources/js/Components/Kc*.vue` (27 fichiers) | **créés** — boutons, champs, selects, textareas, cartes, tableaux, badges, pagination, tiroirs, onglets, toasts, squelettes, états vides, statistiques, en-têtes de page, fil d'Ariane, logos, alertes, note sur 5, avatar, progression, stepper, switch, checkbox, validation d'erreurs |
| `resources/js/utils/toaster.js` | **créé** — file d'attente de notifications partagée (`pushToast` / `dismissToast`) |
| `resources/js/utils/note.js` | **créé** — normalisation des notes serveur (« 4,9 » → `4.9`) + affichage français |
| `resources/js/utils/currency.js` | **corrigé** — séparateur de milliers aligné sur `CurrencyFormatter.php` (espace ordinaire) |
| `app/Support/NoteAvis.php` | **créé** — moyennes réelles et formatage français des notes |
| `app/Support/Libelle.php` | **créé** — libellés et badges français (statuts, types, paiements, dates) |
| `app/Support/PrestataireFiche.php` | **créé** — note moyenne + 10 derniers avis d'une fiche publique |
| `app/Http/Controllers/HomeController.php` | **créé** — page d'accueil alimentée par la base (stats, catégories, villes, prestataires, prestations, témoignages) |
| `resources/js/Layouts/{Authenticated,Guest,Public}Layout.vue` | refondus (navigation par rôle, tiroir mobile, toaster, bandeau d'erreurs, logo) |
| `resources/js/Pages/**` (34 pages) | refondues — Design System, responsive mobile-first, états vides/chargement, confirmations, accessibilité |
| `resources/js/app.js` | corrigé — barre de progression Inertia à la couleur de la marque |
| `tailwind.config.js` | tokens `kc.*`, ombres, rayons, typographie, transitions, animations, `zIndex` |
| `resources/css/app.css` | utilitaires `.kc-link`, `.kc-eyebrow`, `.kc-label`, `.kc-skeleton`, `.kc-skip-link`, respect de `prefers-reduced-motion` |
| `lang/fr/{auth,pagination,passwords,validation}.php` | **créés** — messages serveur en français |
| `app/Http/Controllers/{AdminDashboard,ClientDashboard,Paiement,PrestataireProfile,SuperAdminDashboard}Controller.php` | corrigés — données réelles au lieu de valeurs codées en dur |
| `docs/{ARCHITECTURE,CHANGELOG,FEATURES,PROGRESS,DEVELOPMENT_PLAN,SECURITY}.md` | mis à jour |

### Chantier 0 — code applicatif

| Fichier | Action |
| --- | --- |
| `database/migrations/2026_10_07_160000_add_role_and_contact_fields_to_users_table.php` | écrit (vide → `phone`, `adresse`, `role`) |
| `database/migrations/2026_10_07_160100_create_prestataires_profiles_table.php` | écrit (vide → table `prestataires_profiles`) |
| `database/migrations/2026_10_07_160200_create_services_table.php` | écrit (vide → table `services`) |
| `database/migrations/2026_10_07_160300_create_commandes_table.php` | écrit (vide → table `commandes`) |
| `database/migrations/2026_10_07_160400_create_settings_table.php` | écrit (vide → table `settings`) |
| `app/Models/Commande.php` | écrit (vide →fillable, casts, 6 relations) |
| `app/Models/Service.php` | écrit (vide →fillable, casts, relation `prestataire`) |
| `app/Models/PrestataireProfile.php` | écrit (vide →fillable, casts `photos`/`accepte_domicile`, relations `user`/`services`) |
| `app/Models/Setting.php` | écrit (vide →`fillable` + `Setting::valueFor()`) |
| `app/Models/User.php` | complété : `$fillable` (`role`, `phone`, `adresse`), cast `actif`, 7 relations, `MustVerifyEmail` rétabli, attributs par défaut alignés sur la base |
| `tests/Feature/Auth/AuthenticationTest.php` | adapté : la connexion redirige vers le dashboard du rôle (`client.dashboard`), pas vers `/dashboard` |
| `tests/Feature/Auth/RegistrationTest.php` | adapté : KARIM-CUT n'authentifie pas à l'inscription (redirection vers `/login`) |
| `README.md` | bannière d'état remplacée (« application restaurée ») |

> Les 5 migrations reconstituées ne rejouent **rien** sur `karim_cut_db` : les 19 migrations y sont
> déjà enregistrées comme appliquées (`migrate:status` → 19 « Ran »). La base de développement
> n'a pas été modifiée.

---

## Problèmes rencontrés

**Ajouts du 19/11/2026 (chantier 4, vague 1a — favoris) :**

- **Serveur de développement mono-thread** — `php artisan serve` (et le serveur intégré de PHP)
  n'exploitent qu'**une** connexion à la fois : il se bloque sur une connexion « keep-alive »
  inactive du navigateur et les requêtes suivantes expirent au bout de 60 s
  (« Maximum execution time of 60 seconds exceeded » → **erreur 500** dans le navigateur).
  **Ce n'est pas un défaut de l'application** : `POST /login` répond **302** correctement en
  HTTP direct, et la page s'affiche. Contournement pour la vérification : serveur dédié sur le
  port 8100 lancé depuis `public/` avec `-d default_socket_timeout=3` (les connexions inactives
  sont refermées) et **assets compilés** au lieu du serveur Vite.
- **Le serveur Vite de développement a ré-optimisé ses dépendances** pendant la vérification
  (« Re-optimizing dependencies because lockfile has changed ») : les modules n'étaient plus
  servis et la page restait vide (`#app` sans contenu) sans erreur visible. Le build compilé
  (`npm run build`) ne pose pas ce problème et a servi de référence pour la vérification.
- **Plusieurs instances de `artisan serve` coexistaient** (une par `npm run dev`, le script
  `dev` lance `concurrently "php artisan serve" "vite"`). Elles ont été laissées en place : les
  arrêter aurait touché à des processus lancés par le responsable, hors du périmètre de cette
  intervention.
- **Aucun mot de passe de test n'a transcrit** dans une commande ou un document : le compte
  temporaire est créé par un script qui tire un mot de passe au hasard et l'écrit dans
  `storage/app/cdp-credentials.json` (dossier ignoré par Git).
- **HTTP 500 intermittents sous Apache — cause réelle identifiée et corrigée** : `APP_KEY`
  disparaissait aléatoirement du bloc d'environnement partagé par les threads `mpm_winnt`
  (`putenv` + `ImmutableWriter`). Corrigé par `Env::disablePutenv()` dans `bootstrap/app.php`.
  Ce symptôme est **distinct** du ralentissement dû à l'OPcache désactivé.
- **OPcache désactivé dans XAMPP** (`;zend_extension=opcache` commenté dans
  `C:\xampp\php\php.ini`) : chaque requête re-analyse le framework. Le serveur de vérification
  a été lancé avec `-d zend_extension=opcache -d opcache.enable=1` pour retrouver des temps de
  réponse normaux (16–83 ms au lieu de ~5 s). **La modification du `php.ini` de XAMPP, hors
  dépôt, n'a pas été réalisée** : elle requiert une autorisation explicite nommant le fichier
  et la modification.
- **Faux positif de « bug produit » sur la redirection Inertia** : la sonde mesurait 8 s après
  le clic puis tuait Chrome, alors que le serveur mettait 11–16 s à répondre — le 302 et la
  requête de suivi n'avaient simplement pas encore eu lieu. Après réécriture de la sonde
  (attente jusqu'à 120 s), le flux est correct : **302 → GET 200 `application/json`**.

**Ajouts du 18/11/2026 (ménage, formatage, page d'accueil blanche) :**

- **Page d'accueil blanche** — le serveur Vite écoutait sur `[::1]` et les navigateurs **rejettent**
  une adresse IPv6 littérale comme source de CSP : les scripts étaient bloqués. Diagnostiqué en
  capturant la console de Chrome headless, corrigé par `server.host = '127.0.0.1'` + CSP déduite de
  `public/hot`. **Piège à retenir** : une CSP « correcte » sur le papier peut être rejetée par le
  navigateur.
- **Détection de code mort trop permissive** — le filtre de recherche utilisé pour lister les
  imports orphelins **excluait aussi les lignes d'import** elles-mêmes : `Profile/Edit.vue` et
  `DeleteUserForm.vue` semblaient donc orphelins. `npm run build` a échoué ; les fichiers ont été
  **restaurés** depuis HEAD. → vérifier par un **build** réel, pas seulement par une recherche de
  références.
- **Suppression des 12 composants Breeze** — le premier essai a supprimé au passage les 3 partials
  de `Profile/` et `Modal.vue`, qui sont **importés** : restaurés depuis HEAD.
- **Retrait de `pestphp/pest` impossible** — `composer remove` échoue sur des downloads
  ("Permission denied" puis blocage réseau) : Packagist et GitHub sont injoignables depuis cet
  environnement. Le dépôt a été **restauré** (`composer.lock` via `git checkout HEAD --`) et la
  décision « PHPUnit » est documentée à la place.

1. **9 fichiers source vides** (5 migrations + 4 modèles) → cause racine de la non-fonctionnalité.
   Cause de la troncation inconnue (dates 15/10 et 09/11). Aucune sauvegarde disponible.
2. **La suite de tests durait ~280 s** : la quasi-totalité des tests meurent sur l'erreur de
   migration après avoir construit le schéma SQLite. → **Re-mesurée : 12 s** après le chantier 0
   (les tests qui échouaient étaient aussi les plus lents).
3. **La lecture de `.env` a été bloquée** par la protection du harness (protection des secrets) :
   seules les clés non sensibles ont été relues. Les valeurs sensibles (`APP_KEY`, `DB_PASSWORD`)
   n'ont pas été consultées ni reproduites.
4. `npm run build` prend ~2 min sur cette machine (build Vite complet).
5. **MySQL (XAMPP) n'était pas démarré** en début de session : `php artisan tinker` restait bloqué
   en attente de connexion. Le serveur a été démarré avec
   `mysqld --defaults-file=C:\xampp\mysql\bin\my.ini` (le `my.ini` se trouve dans `bin\`, pas à la
   racine de `C:\xampp\mysql`).
6. **Deux tests Breeze obsolètes** (`AuthenticationTest`, `RegistrationTest`) contredisaient le
   comportement réel de l'application : ils attendaient le stock Breeze (connexion → `/dashboard`,
   inscription avec auto-connexion) alors que KARIM-CUT redirige vers le dashboard du rôle et
   renvoie vers `/login` après inscription. **Ces deux tests étaient déjà en échec avant la
   troncature** (le formulaire d'inscription exige `account_type`, absent de leurs données).
   Ils ont été adaptés au comportement réel, lui-même vérifié par
   `tests/Feature/MarketplaceUserFlowsTest.php`.

---

## Tests exécutés et résultats

| Commande | Résultat |
| --- | --- |
| `php artisan test --filter="SuperAdminProfessionnelTest\|SuperAdminReglageTest\|SuperAdminPaiementTest\|NotificationInscriptionProfessionnelTest"` (23/11/2026) | ✅ **18 tests / 159 assertions — tous verts** (8,8 s) |
| `php artisan test` (23/11/2026, espace Super Admin) | ✅ **158 tests / 919 assertions — tous verts** (2 min 54 s) |
| `vendor/bin/pint --test` (23/11/2026) | ✅ **propre** (1 fichier remis aux normes : `tests/Feature/NotificationInscriptionProfessionnelTest.php`) |
| `npm run build` (23/11/2026, espace Super Admin) | ✅ succès — chunks `Professionnels`, `Professionnel`, `Paiements`, `Reglages` |
| `php artisan test` (17/11/2026, après refonte) | ✅ **52 tests / 257 assertions — tous verts** (50,67 s sur machine peu chargée ; 404 s sur machine saturée) |
| `npm run build` (17/11/2026) | ✅ succès — 4 min 51 s, manifeste complet (une entrée par page) |
| Compilation des 80 SFC (`check-sfc`) | ✅ **80/80 OK**, 0 erreur |
| Comparaison du rendu de devise JS ↔ PHP | ✅ identique sur 5 montants (`0`, `1 234`, `1 234 567`, `999 999 999`, `501`) |
| Recherche `props.csrf` / `v-html` / `window.confirm` | ✅ **0 occurrence** dans `resources/js` |
| Recherche `role="log"` / `aria-live` | ✅ présents sur la messagerie (`Messagerie/Show.vue`) et les toasts |
| `php artisan route:list` | ✅ 58 routes, aucune route ne cible une page inexistante |
| `php artisan route:list --name=notifications` (17/11/2026) | ✅ 4 routes : `client.notifications`, `client.notifications.read`, `notifications.index`, `notifications.read` |
| `npm run build` (17/11/2026, barre supérieure) | ✅ 1 min 27 s — manifeste complet, **37/37 pages** |
| `php artisan test` (17/11/2026, barre supérieure) | ✅ **57 tests / 317 assertions** (52 + 5 nouveaux) |
| `php artisan test` (17-18/11/2026, notifications croisées) | ✅ **65 tests / 413 assertions — tous verts** (57 + 8 nouveaux) |
| `php artisan test --filter=SecurityHardeningTest` (18/11/2026) | ✅ 13 tests / 48 assertions — tous verts |
| `php artisan test` (18/11/2026, chantier 1) | ✅ **78 tests / 463 assertions — tous verts** (65 + 13 nouveaux) |
| `php artisan test --filter=ReservationReliabilityTest` (18/11/2026) | ✅ 16 tests / 60 assertions — tous verts |
| `php artisan test` (18/11/2026, chantier 2) | ✅ **94 tests / 524 assertions — tous verts** (78 + 16 nouveaux, 57 s) |
| `npm run build` (18/11/2026, après suppression des 12 composants Breeze) | ✅ succès — 2 min 10 s (le premier essai avait échoué sur `Profile/Partials/DeleteUserForm.vue` : les 3 partials et `Modal.vue` ont été **restaurés**) |
| `vendor/bin/pint --test` (18/11/2026, avant) | ⚠️ 70 fichiers signalés |
| `vendor/bin/pint` puis `vendor/bin/pint --test` (18/11/2026) | ✅ **propre** — plus aucun fichier signalé |
| `php artisan test` (18/11/2026, après Pint) | ✅ **95 tests / 528 assertions — tous verts** (155 s) |
| Rendu headless Chrome (18/11/2026) | ✅ page d'accueil et 3 autres pages rendues, **0 violation de CSP** dans la console |
| `composer remove pestphp/pest` (18/11/2026) | ⚠️ **échec** — Packagist et GitHub injoignables depuis cet environnement ; `composer.json` / `composer.lock` / `vendor/` **restés intacts** (le `composer.lock` modifié par la tentative a été restauré par `git checkout HEAD -- composer.lock`) |
| `npm run build` (18/11/2026, chantier 2) | ✅ succès — manifeste complet |
| `php artisan migrate` (18/11/2026, chantier 2) | ✅ 3 migrations **additives** appliquées sur `karim_cut_db` — aucune donnée supprimée ni modifiée |
| Vérification du schéma après migration (`information_schema`) | ✅ 20 index présents + 4 contraintes `CHECK` + 3 nouvelles colonnes |
| `DB::pretend()` sur la migration d'index | ✅ DDL correct (`alter table ... add index ...`) — contrôlé séparément car `Schema::hasColumn()` renvoie `false` en mode `pretend` |
| `vendor/bin/pint --test` (18/11/2026) | ⚠️ signale le code **existant** sur ~90 fichiers (le dépôt n'a jamais été Pint-clean) — mise en forme conservée, non appliquée |
| `php artisan test --filter=BidirectionalNotificationsTest` (18/11/2026) | ✅ 8 tests / 96 assertions — tous verts |
| Lecture seule du flux de notifications sur la base de dev (MySQL) | ✅ 2 notifications existantes lues et ordonnées correctement — aucune écriture, aucune suppression |
| `php artisan test` (16/11/2026, après chantier 0) | ✅ 47 tests / 230 assertions |
| `php artisan test` (avant chantier 0) | ❌ 45 échecs / 2 succès — `Class "AddRoleAndContactFieldsToUsersTable" not found` |
| `php artisan migrate:status` | ✅ 19 migrations « Ran » sur `karim_cut_db` — aucune en attente, base inchangée |
| `php -l` sur les 10 fichiers reconstitués | ✅ aucune erreur de syntaxe |
| Vérification des modèles sur la base réelle (agrégats) | ✅ relations et casts opérationnels ; données intactes |
| `php artisan about` | ✅ Laravel 12.69.3, PHP 8.2.12, DB `mysql` |
| `composer outdated` / `npm outdated` | ✅ exécutés (résultats dans `docs/DEVELOPMENT_PLAN.md` §5.5) |
| Test de connectivité MySQL (`karim_cut_db`) | ✅ MariaDB 10.4.32 joignable |
| `composer.json` / `package.json` | ⚠️ `@tailwindcss/vite` installé mais inutilisé (copie Tailwind v4 imbriquée) |
| `karimcut:verifier-email` | ⚠️ **commande existante mais jamais exécutée** : la délivrabilité réelle des e-mails n'est pas vérifiée |
| `php artisan test --filter=FavorisTest` (19/11/2026) | ✅ **10 tests / 55 assertions — tous verts** |
| `php artisan test` (19/11/2026, chantier 4 vague 1a) | ✅ **105 tests / 586 assertions — tous verts** (95 + 10 nouveaux) |
| `npm run build` (19/11/2026) | ✅ succès — manifeste complet, chunk `Favoris-5OmUaVBK.js` présent |
| `vendor/bin/pint --test` (19/11/2026) | ✅ **propre** |
| `php artisan migrate --force` (19/11/2026) | ✅ `2026_11_18_120000_create_favorites_table … DONE` — migration **additive**, aucune donnée supprimée ni modifiée |
| Parcours navigateur (19/11/2026, Chrome headless via CDP) | ✅ connexion → fiche publique → ajout en favori → page « Mes favoris » rendue (`h1` = « Mes favoris ») |
| `POST /login` mesuré en HTTP direct (19/11/2026) | ✅ **302** vers `/client/dashboard` — le back-end répond correctement |
| `php artisan test --filter=EmployesTest` (21/11/2026) | ✅ **23 tests / 111 assertions — tous verts** |
| `php artisan test` (21/11/2026, chantier 4 vague 1b) | ✅ **128 tests / 697 assertions — tous verts** (105 + 23 nouveaux, 119 s, code de sortie 0) |
| `npm run build` (21/11/2026) | ✅ succès — manifeste complet, chunk `Employes-D47Z60Ny.js` présent |
| `vendor/bin/pint --test` (21/11/2026) | ✅ **propre** (après application de Pint sur `ReservationPlanning.php` et `EmployesTest.php`) |
| `php artisan migrate --force` (21/11/2026) | ✅ `2026_11_21_090000_create_employees_table` et `2026_11_21_090100_add_employe_role_to_users_table` **DONE** — migrations **additives**, aucune donnée supprimée ni modifiée |
| Vérification du schéma après migration (`information_schema`) | ✅ tables `employees` et `employee_services`, colonne `commandes.employee_id`, `chk_users_role` = `('client','prestataire','employe','admin','super_admin')` |
| Parcours navigateur complet (20/11/2026, Chrome headless via CDP, serveur dédié avec OPcache) | ✅ connexion → `/client/dashboard` ; fiche `/professionnels/4` → bouton cœur `false` → clic → `true` (« Retirer des favoris ») ; rechargement → état serveur conservé ; `/client/favoris` → 1 carte (Herman junior, Douala, 5,0, 1 avis, « Ajouté le 2026-11-20 ») ; **0 erreur JavaScript** |
| Chaîne HTTP du favori relevée (20/11/2026) | ✅ `POST /client/favoris/4` → **302** `Location: /professionnels/4` → `GET /professionnels/4` → **200** `application/json` (page Inertia) — flux de redirection Inertia normal |
| Captures d'écran (20/11/2026) | ✅ `storage/app/favoris-fiche.png` (187 643 o) et `storage/app/favoris-liste.png` (46 022 o) — PNG valides |
| 100 requêtes concurrentes (20/11/2026) | ✅ **100 × HTTP 200** avec `Env::disablePutenv()` — avant correction : 97 × 200 / 3 × 500 |
| Temps de réponse après activation de l'OPcache (20/11/2026) | ✅ **16–83 ms** (au lieu de ~5 s sans OPcache) |
| `php artisan test --filter=EnvoiMultipartTest` (21/11/2026) | ✅ **5 tests / 18 assertions — tous verts** |
| `php artisan test` (21/11/2026, correctif multipart) | ✅ **133 tests / 715 assertions — tous verts** (128 + 5 nouveaux, 61 s) |
| `npm run build` (21/11/2026, correctif multipart) | ✅ succès — chunks `Profile-DX7wJTEU.js`, `Employes-DExPdmxi.js`, `app-CMp9Hqny.js` |
| `vendor/bin/pint --test` (21/11/2026, correctif multipart) | ✅ **propre** |
| Reproduction HTTP du défaut (21/11/2026, `curl`) | ✅ `PATCH` multipart → **405** + message nommant `_method` ; `POST` + `_method=PATCH` → **302** ; `PATCH` urlencoded → **302** |
| Parcours navigateur (21/11/2026, Chrome headless via CDP, serveur Apache `localhost:8080`) | ✅ sans fichier → `PATCH` `application/json` → **200** ; avec photo → `POST` `multipart/form-data` → **200**, photo enregistrée sur le disque et en base ; **aucune** erreur de validation |
| `php artisan test --filter=IllustrationsPrestationTest` (22/11/2026) | ✅ **7 tests / 45 assertions — tous verts** |
| `php artisan test` (22/11/2026, illustrations des prestations) | ✅ **140 tests / 760 assertions — tous verts** (133 + 7 nouveaux, 43,84 s) |
| `php artisan migrate --force` (22/11/2026) | ✅ `2026_11_21_160000_add_image_to_services_table` → **DONE** (migration additive) |
| `npm run build` (22/11/2026, illustrations des prestations) | ✅ succès — chunk `Services-D_59IK4M.js` |
| `vendor/bin/pint --test` (22/11/2026, illustrations des prestations) | ✅ **propre** |

---

## Décisions techniques prises

| Décision | Justification |
| --- | --- |
| Ne rien modifier au code avant validation | Consigne du responsable (étape 8 du prompt maître) |
| Reconstituer les migrations depuis le **schéma MySQL réel** | Garantir que `migrate` régénère exactement le schéma en place, sans perte de données |
| Ne jamais exécuter `migrate:fresh` / `db:wipe` | Interdit explicitement ; le schéma en place ne serait pas reproductible tant que le chantier 0 n'est pas fait |
| Tests conservés sur SQLite `:memory:` | Isole les tests de la base de développement |
| Garder Tailwind v3, retirer `@tailwindcss/vite` | Le build fonctionne en v3 ; la v4 est une migration à part entière |
| Ne pas toucher aux versions majeures (Inertia 3, Vite 8, Tailwind 4) | Risque de régression élevé sans bénéfice immédiat |
| Rétablir `MustVerifyEmail` sur `User` | Le contrat était commenté : le middleware `verified` laissait passer tout le monde. `ProfileController` teste déjà `instanceof MustVerifyEmail` → le code attendait ce contrat. |
| Ajouter `protected $attributes = ['role' => 'client', 'actif' => true]` sur `User` | Aligne l'instance en mémoire sur les valeurs par défaut des colonnes (`role` défaut `client`, `actif` défaut 1). Sans cela, `EnsureAccountIsActive` bloquait les comptes créés puis utilisés en mémoire (`actingAs`). |
| Conserver la redirection de connexion vers le dashboard du rôle | Comportement réel de l'application, vérifié par `MarketplaceUserFlowsTest` ; la redirection vers `/dashboard` (test Breeze) a été abandonnée. |
| Adapter les 2 tests Breeze obsolètes plutôt que l'inverse | Ces tests n'ont jamais pu passer (formulaire d'inscription sans `account_type`) et contredisaient un comportement applicatif explicite. |
| Ne pas créer de relation `commandes` sur `Service` | `commandes` ne référence pas la prestation (seul `nom_service` est recopié en texte) : une relation par clé étrangère serait fausse. Relation à créer au chantier 2 avec `service_id`. |
| Ne pas supprimer `Pages/Welcome.vue` ni `Pages/Dashboard.vue` | Règle 2 du prompt maître : aucune suppression sans justification **et** accord. Ces deux pages ne sont ciblées par aucune route ; leur suppression est **proposée**, pas effectuée. |
| Ne pas remplacer une fonctionnalité métier par un élément fictif | Les fonctions du cahier des charges sans backend (favoris, employés, catégories, réclamations, rapports, portefeuille, paiement Mobile Money) **n'ont pas été maquettées** : elles appartiennent au chantier 4. |
| Un seul point d'affichage pour les messages serveur | `KcToaster` (flash) + `KcValidationErrors` (422) dans les layouts : les blocs dupliqués page par page ont été supprimés. |
| Un seul rendu de devise | `resources/js/utils/currency.js` calcule le même rendu que `App\Support\CurrencyFormatter` (vérifié sur 5 montants). |
| Un seul utilitaire de note | `resources/js/utils/note.js` remplace 7 implémentations locales divergentes (l'une d'elles renvoyait `0` au lieu de `null` sur une note vide). |
| Confirmations en page, jamais `window.confirm` | Un dialogue natif bloque le thread, n'est pas stylable et n'est pas announced par les lecteurs d'écran. Remplacé par un `KcAlert` de confirmation dans la page. |
| Barre supérieure unique (navigation + cloche + profil) | Demande explicite du responsable : la navigation passe en haut et le profil en haut à droite. La barre latérale a été supprimée (elle dupliquait profil et déconnexion). |
| Ne pas supprimer les routes `client.notifications*` | Règle « ne casse aucune route » : les routes client sont conservées et fonctionnelles, la route canonique devient `notifications.index`. |
| Déplacer `Client/Notifications.vue` → `Notifications/Index.vue` | La page n'est plus propre à l'espace client (elle sert désormais tous les rôles). Déplacement de fichier (contenu conservé), pas de suppression. |
| Notifications partagées via `HandleInertiaRequests` | La cloche a besoin du compteur et des dernières notifications sur **toutes** les pages : une prop partagée évite de dupliquer la logique dans chaque contrôleur. Données réelles issues de la table `notifications`. |
| Notifier l'interlocuteur, jamais l'auteur | Un message envoyé par le client notifie le professionnel et inversement ; l'auteur n'est pas notifié de son propre message (une notification de soi-même est du bruit). |
| Notifier le paiement une seule fois | `PaiementController` réécrit la commande et son paiement à chaque appel : la notification n'est envoyée que si `$paiement->wasRecentlyCreated`, pour éviter les doublons. |
| Tri des notifications fait en PHP | La colonne `created_at` de la table `notifications` est à la seconde : deux notifications créées dans la même seconde étaient ordonnées arbitrairement par MySQL. Un marqueur `sent_at` à la micro-seconde dans la charge utile départage les ex æquo, et le tri est fait en PHP (`NotificationFeed`). |
| `NotificationFeed` comme source unique | La mise en forme des notifications existait en double (middleware + contrôleur) : une classe de support unique garantit le même rendu dans la cloche et dans le centre de notifications. |
| Classe de base `KcNotification` | Les 6 notifications de l'application partagent désormais le même contrat de charge utile ; le format `url` permet un lien direct vers l'écran concerné sans information supplémentaire côté front. |
| Le statut d'un paiement est fixé par le serveur | Le navigateur ne transmet plus que le moyen de paiement ; statut, référence et montants sont calculés côté serveur. Le paiement déclaratif par le client était un défaut critique. |
| Refuser de réécrire un paiement (message d'erreur) plutôt que le mettre à jour | Un second enregistrement écrasait le paiement et renvoyait une notification au professionnel. Le refus explicite est un conflit d'état, pas une interdiction d'accès — il est donc traité dans le contrôleur, pas dans la Policy. |
| Transaction + `lockForUpdate()` sur la commande avant l'écriture du paiement | Deux enregistrements concurrents ne peuvent pas créer deux paiements pour la même commande. |
| `Commande::TRANSITIONS` explicite | Le cycle de vie de la commande est décrit dans le modèle au lieu d'être réparti dans les contrôleurs ; les transitions non autorisées répondent 409. |
| Middleware `role` fail-closed | Un rôle absent ou inconnu est refusé (403) au lieu de retomber silencieusement sur `client` : un silence serait une faille d'autorisation. |
| `frais_deplacement` plafonné et `montant_total` recalculé côté serveur | Le client ne peut plus imposer un montant de frais aberrant ni un total incohérent. |
| Policies plutôt que vérifications ad hoc | Les règles d'accès sont regroupées par modèle, discoverables et testables ; `Controller` utilise `AuthorizesRequests`. |
| Un état « conflit » répond 409, pas 403 | Une commande déjà traitée n'est pas un problème d'autorisation mais d'état : le professionnel doit le voir comme tel. |
| Throttles sur les endpoints sensibles | Inscription et connexion `5,1` ; réservation, avis et paiement `10,1` ; messagerie `20,1` ; abonnements `5,1`. |
| MIME réel **et** signature du fichier vérifiés | `getMimeType()` renvoie le type déclaré : un fichier non-image déclaré comme image passait. `getimagesize()` valide la signature réelle. |
| Moteur `InnoDB` explicite en config | Les verrous de ligne (`lockForUpdate()`) et les transactions n'ont de sens qu'avec un moteur transactionnel. |
| Suppression de `Schema::hasColumn()` en requête | Une introspection MySQL par requête HTTP est un coût inutile sur chaque page. |
| `config/inertia.php` publié en complet | Le fichier de l'application **remplace** la config du paquet : une config partielle casserait silencieusement le paquet. |
| CSP construite conditionnellement | Les navigateurs ignorent une directive en double (la première gagne) : concaténer `script-src` deux fois aurait laissé la CSP de production ineffective. |
| HSTS uniquement sur connexion TLS | Posé en HTTP local, l'en-tête force le navigateur en HTTPS et bloque le développement. |
| `SESSION_SECURE_COOKIE` désactivée hors production | Le cookie `secure` est ignoré en HTTP par les navigateurs : l'activer en local empêcherait toute connexion et casserait tous les tests. |
| Gestionnaire d'exceptions qui laisse passer les exceptions HTTP | Une 403 ou une erreur de validation ne doit pas devenir une 500 : le gestionnaire ne traite que les exceptions non gérées, et en environnement `local` le rendu par défaut de Laravel est conservé. |
| Une classe de support pour chaque règle métier | `ReservationBooking` (réservation et reprogrammation), `ReservationPlanning` (lecture du planning), `PlanLimites` (quotas) : les règles vivent dans le domaine, pas dispersées dans les contrôleurs. |
| Règles de réservation **identiques** en création et en reprogrammation | Une reprogrammation qui ignore le planning ouvrirait un créneau déjà plein : le même service est appelé par les deux chemins. |
| Verrou sur la fiche `users` du professionnel, pas sur la commande | La commande à créer n'existe pas encore : verrouiller une ligne inexistante ne sérialise rien. La fiche du professionnel existe toujours et sert de point de contention. |
| Modèle de **capacité** plutôt que créneaux horodatés | En l'absence de sélecteur d'heure dans l'interface, la règle retenue est « minutes déjà occupées + durée demandée ≤ fenêtre d'ouverture ». Un sélecteur d'horaire reste un chantier distinct. |
| Taux de commission **figé** sur la commande | Le taux global est un réglage : le faire varier ne doit pas réécrire l'historique financier ni les paiements déjà encaissés. |
| Index unique sur `paiements.commande_id` | La règle « une commande, un paiement » est une contrainte de base de données, pas seulement une vérification applicative. |
| Contraintes `CHECK` appliquées seulement si les données existantes sont valides | Une contrainte qui violerait des lignes déjà enregistrées ferait échouer la migration : les lignes fautives sont signalées, jamais modifiées ni supprimées. |
| Favoris : cible **404** si le professionnel n'est pas validé | Un 403 confirmerait l'existence d'un compte « prestataire non validé ». Le 404 ne laisse rien deviner. |
| Favoris : ajout **idempotent** (`firstOrCreate` + index unique) | Un double-clic ou un double envoi ne doit pas créer de doublon ; la garantie est double (application **et** base). |
| Favoris : retrait limité aux favoris du client connecté | `destroy()` est borné à `$user->favoris()` : un client ne peut pas supprimer le favori d'un autre. |
| Favoris : `throttle:20,1` sur l'ajout | Le nombre de favoris est borné pour éviter qu'un script ne remplisse la table. |
| `Env::disablePutenv()` dans `bootstrap/app.php` | Apache XAMPP (`mpm_winnt`) partage un seul bloc d'environnement entre ses threads ; `putenv` + `ImmutableWriter` faisaient disparaître `APP_KEY` de façon aléatoire (500 intermittents). Les variables de `.env` restent dans `$_ENV` / `$_SERVER`, où Laravel les lit de toute façon. |
| Favoris : suppression **physique** (pas de soft delete) | Un favori est un lien binaire « je le veux / je ne le veux pas » : un historique n'a pas de sens métier et alourdirait la table. |
| Vérification navigateur avec **assets compilés** plutôt qu'avec le serveur Vite | Le serveur Vite de développement a ré-optimisé ses dépendances pendant la vérification et la page restait vide ; le build compilé est la configuration de référence et s'est rendu correctement. |
| Serveur de développement dédié (port 8100) lancé depuis `public/` avec `default_socket_timeout=3` | Le serveur intégré de PHP est mono-thread : il se bloque sur une connexion « keep-alive » inactive et les requêtes suivantes expirent (erreur 500 après 60 s). Le timeout court referme ces connexions. |
| Compte de test temporaire créé par **script** (mot de passe tiré au hasard, jamais écrit dans le dépôt) | Aucun identifiant ne transcrit dans une commande, un journal ou la documentation ; le dossier `storage/app/` est ignoré par Git. |
| SQLite exclu des contraintes `CHECK` | SQLite ne permet pas d'ajouter une contrainte CHECK à une table existante : la migration ne s'exécute que sur MySQL/MariaDB, la base de test reste compatible. |
| Expiration des abonnements par tâche planifiée **et** par filtre à la lecture | La tâche passe les abonnements en « expiré » ; en plus, les compteurs excluent les abonnements échus même si la tâche n'a pas encore tourné (pas de fenêtre d'erreur visible). |
| Quotas dans `config/abonnements.php` | Les limites des offres sont une donnée de configuration, pas une constante : elles sont modifiables sans toucher au code. |
| Statistiques calculées par requête, pas sur la page affichée | Les statistiques du professionnel portaient sur une collection tronquée à 5 éléments : elles doivent porter sur l'ensemble des paiements. |
| Serveur Vite forcé sur `127.0.0.1` (IPv4) | Les navigateurs **rejettent** une adresse IPv6 littérale (`http://[::1]:5173`) comme source de CSP : les scripts étaient bloqués et la page d'accueil s'affichait en blanc. La CSP déduit désormais les origines de `public/hot` et écarte toute origine non conforme. |
| Colonne `services.image` **nullable et additive** | Les prestations existantes n'ont pas d'illustration : la migration ne touche aucune ligne et l'illustration reste facultative. |
| Vérification du type MIME **réel** (signature du fichier) et pas seulement de l'extension | La règle `image` de Laravel s'appuie sur le type déclaré par le client ; `ImageFichier::verifier()` contrôle en plus la signature réelle du fichier. |
| Suppression du fichier remplacé, retiré ou supprimé avec la prestation | Le disque public ne doit pas accumuler de fichiers orphelins : l'ancien fichier est effacé dès que l'illustration change. |
| Un **composant partagé** `KcCartePrestation` pour les trois écrans | La fiche publique, l'aperçu privé et la page d'accueil dupliquaient le même bloc : une seule présentation garantit la cohérence (illustration, description, prix, lieu, durée). |
| Le lieu est déduit du type de prestation (`salon` / `domicile`) | La prestation ne porte qu'un seul lieu d'exécution ; « À domicile » ou « Au salon » en découle, sans champ supplémentaire. |
| Entrée Vite unique (`@vite(['resources/js/app.js'])`) | La page courante n'a pas à être déclarée comme entrée : le glob `import.meta.glob()` de `app.js` suffit à résoudre les pages Inertia. Un chunk redondant par page en moins. |
| Suppression des 14 fichiers Vue morts, **après** vérification des imports | Le code mort gêne la maintenance ; mais un composant apparemment inutilisé peut être importé par un autre (`Modal.vue` ← `DeleteUserForm.vue` ← `Profile/Edit.vue`). La suppression n'a été validée qu'**après** `npm run build` vert. |
| `KcSkeleton` et `KcTabs` conservés malgré leur absence d'usage | Ce sont des composants du **Design System** documenté (`docs/ARCHITECTURE.md` §4.1) : le design system est une bibliothèque, pas seulement un ensemble de composants utilisés. |
| Formatage Pint appliqué à **tout** le dépôt (70 fichiers) | Le code n'avait jamais été formaté ; Pint est la norme Laravel. Les modifications sont purement cosmétiques et le build et les tests ont été rejoués après. |
| Pest conservé (inerte) faute d'accès réseau | La décision « PHPUnit » est prise et documentée ; `pestphp/pest` reste installé tant que Packagist est injoignable. Il ne charge aucun test (`tests/Pest.php` absent, aucune extension Pest dans `phpunit.xml`). |
| Employés : la fiche est **liée au salon**, pas au compte de connexion | `user_id` est nullable et unique : un collaborateur peut être proposé aux clients sans disposer d'accès personnel, et un compte ne peut être lié qu'à une seule fiche. |
| Employés : le pivot `employee_services` est un **filtre**, pas une liste blanche obligatoire | Un employé **sans** ligne dans le pivot est autorisé à toutes les prestations du salon ; le vide est un choix explicite du professionnel, pas un oubli. |
| Employés : suppression **refusée** s'il existe des réservations | L'historique prime : le professionnel passe le collaborateur en `inactif`. Supprimer une fiche liée à des commandes aurait effacé la trace des prestations réalisées. |
| Employés : aucun mot de passe **généré** pour le compte du collaborateur | Le professionnel fixe lui-même le mot de passe initial : aucun secret n'est produit par le serveur, journalisé ni transmis. |
| Employés : capacité du salon = capacité d'un employé × nombre d'employés actifs, capacité **par employé** inchangée | Un salon de N collaborateurs sert N clients en parallèle, mais l'agenda de chaque collaborateur reste plafonné à une personne : la règle historique est conservée au niveau le plus fin, et un salon sans employé se comporte exactement comme avant. |
| Employés : le choix du collaborateur est **validé côté serveur** | `Rule::exists` sur `employees.id` **et** contrôle d'appartenance au salon, de statut actif et d'autorisation sur la prestation : le client ne peut pas désigner un employé d'un autre salon, inactif ou non habilité. |
| Employés : l'employé ne gère que `confirmee`, `terminee`, `no_show` | Le refus et l'annulation restent des décisions du professionnel ou du client : l'employé constate et clôture, il ne décide pas de la relation commerciale. |
| Employés : cible **404** sur une fiche d'un autre salon | Un 403 confirmerait l'existence d'une fiche étrangère ; le 404 ne laisse rien deviner (même règle que les favoris). |
| Envoi avec fichier : **`POST` + `_method`**, jamais `PATCH` multipart | PHP n'analyse un corps `multipart/form-data` que pour les requêtes `POST` : un `PATCH` multipart arrive **vide** au serveur. Le method spoofing de Laravel permet de conserver la méthode réelle côté serveur. |
| Multipart envoyé **seulement** quand un fichier est présent | Le multipart alourdit chaque requête ; sans fichier, un corps simple est plus léger et suffit. Le comportement du serveur ne change pas. |
| Le `_method` transite par `transform()` d'Inertia | `useForm().data()` ne renvoie que les champs déclarés dans `defaults` : une propriété affectée sur l'objet n'est pas envoyée. `transform()` est le point d'accroche prévu pour modifier la charge utile. |
| `VerifierEnvoiMultipart` : refus **explicite** (405) du multipart non-POST | Un envoi mal formé qui arriverait vide se manifestait par une erreur de validation trompeuse (« champ obligatoire »). Un 405 nommé est diagnosticable. |
| `accepte_domicile` en `sometimes\|boolean` | Une case à cocher non cochée est **absente** de la charge utile, pas « fausse » : `required` produisait une erreur pour une saisie valide. Lecture par `$request->boolean()`. |
| Validation côté client **en plus** de la validation serveur | Le client évite l'aller-retour inutile et affiche un résumé exploitable ; le serveur reste la seule autorité et revalide tout. |

---

## Prochaines actions prioritaires

**Chantiers 0, 1, 2 et 3 traités. Chantier 4 (complétion métier) autorisé par le responsable — en
cours :**

1. **Chantier 4 — complétion métier**, dans l'ordre du « Priorité de développement » de la spec :
   1) ✅ **favoris** (§33 — *MVP 2*) — **livré le 19/11/2026** (vague 1a) ;
   2) ✅ **employés du salon** (§8 — *MVP 1*) — **livré le 21/11/2026** (vague 1b) : table
      `employees`, pivot `employee_services` (« prestations autorisées »), choix de l'employé dans
      le parcours de réservation (§13), espace de connexion employé (agenda, réservations
      confiées, statuts) ;
   3) 🔄 **catégories et variantes de prestations** (§6, §7) — **prochaine vague (1c)** ;
   4) promotions et codes promo (§26) ;
   5) portefeuille, retraits et journal des transactions (§29, §30, §31) ;
   6) multi-salons (§27) ;
   7) fidélité (§25) ;
   8) géolocalisation et recherche par distance (§40) ;
   9) notifications WhatsApp (§39) ;
   10) analytics avancés (§42).
2. **Chantier 5 — outillage** : dépôt distant (GitHub/GitLab), CI (5.8), seeders réalistes (5.6),
   couverture de tests manquante (5.7), retrait de `pestphp/pest` (bloqué par l'absence de réseau),
   mises à jour de patch sans risque (5.5).
3. **Points restant à valider avec le responsable** :
   - exécution de `php artisan config:clear` puis de `karimcut:verifier-email` pour vérifier la
     délivrabilité réelle des e-mails (les clés SMTP sont présentes dans `.env`, elles n'ont pas
     été lues ni reproduites ici) ;
   - bascule des e-mails en production (déploiement) — **interdit sans autorisation explicite**.

> ✅ **Les commits sont sur `main`** (aucun dépôt distant configuré : rien n'a été poussé).

---

## Complément du 17/11/2026 — compte Super Admin de développement

Un compte **Super Admin** a été créé à la demande du responsable, sur la base de développement
`karim_cut_db` (MySQL / XAMPP) :

- `id` = 5, `email` = `karimcut@gmail.com`, `role` = `super_admin`, `actif` = `true`,
  `email_verified_at` renseigné (indispensable : le middleware `verified` s'applique désormais
  réellement depuis le chantier 0).
- Mot de passe défini par le responsable. **Aucune donnée n'a été supprimée** : le compte
  n'existait pas auparavant, il a été créé (vérifié : aucun `super_admin` et aucun compte portant
  cette adresse sur la base avant l'opération).
- Vérification après écriture : `password_verify()` renvoie **valide** sur le hash stocké.

> ⚠️ **Mot de passe faible** (mot court, tout en minuscules, facilement devinable) sur un compte à
> privilèges maximaux. Il est conseillé de le changer dès la première connexion et de ne pas
> l'utiliser ailleurs. Aucun mot de passe n'est consigné dans la documentation ni dans le dépôt
> Git.

Outillage réutilisable : `storage/app/kc_superadmin_creation.php` (hors dépôt Git, dans
`storage/app/`) crée ou réinitialise un compte Super Admin. Le mot de passe est lu dans un
**fichier temporaire supprimé immédiatement après lecture** — il n'est jamais écrit dans le code,
ni dans l'historique du shell.

---

## Notes de session

- L'audit a été conduit avec 3 agents d'exploration parallèles (backend, base de données, frontend)
  et des vérifications directes en lecture seule.
- Le schéma MySQL relevé correspond **exactement** aux colonnes attendues par le code applicatif
  (`user->phone`, `user->adresse`, `profile->photos`, `commande->lieu_prestation`, …) : la
  reconstitution des migrations ne comporte donc pas de risque de divergence fonctionnelle.
- Une partie des discrepancies constatées entre le code et la base (paiements, avis, messagerie) a été
  vérifiée modèle par modèle.
