# Changelog — KARIM-CUT

Format inspiré de Keep a Changelog. Les versions sont datées.

## [Non publié] — Messagerie en temps réel, médias et appels audio (02/01/2027)

**Demande :** « mise à jour complète de la messagerie du site web, expérience proche de
WhatsApp Web », partagée avec l'application Android : interface à deux colonnes, coches
d'envoi et de lecture, modification, photos, vidéos, vocaux, appels audio réels, temps réel,
notifications, sécurité des fichiers, API.
**Décisions du responsable :** Laravel Reverb pour le temps réel ; API REST Sanctum pour
Android ; STUN public et TURN configurable pour les appels.

### Ajouté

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

### Corrigé

- Vulnérabilités des dépendances : 91 avis PHP et 7 vulnérabilités JavaScript, toutes corrigées
  par des mises à jour compatibles.
- `Permissions-Policy` interdisait le micro sur tout le site.

### Modifié

- `config/database.php` : `busy_timeout` et `journal_mode` de SQLite réglables par
  `DB_BUSY_TIMEOUT` et `DB_JOURNAL_MODE` (valeur par défaut inchangée : `null`).
- La page `Messagerie/Show.vue` est remplacée par l'interface à deux colonnes de
  `Messagerie/Index.vue` (mêmes adresses).

## [Non publié] — Notifications en haut à droite et envoi par Gmail (30/12/2026)

### Modifié

- **Notifications d'action en haut à droite** (`KcToaster`, `KcToast`, `utils/toaster.js`) :
  sous la barre supérieure au lieu du coin inférieur droit ; carte pleine avec liseré de
  couleur, icône et titre ; 6 s, 8 s pour une alerte, 10 s pour une erreur ; pause au survol et au
  focus ; quatre messages au plus, sans doublon.
- **Envoi par Gmail préparé** dans `.env` (`MAIL_MAILER=smtp`, `smtp.gmail.com`, port 587) ;
  ancienne configuration sauvegardée dans `.env.backup` (ignoré par Git). L'adresse Gmail et le
  mot de passe d'application restent à saisir par le responsable ; sans eux, Gmail ferme la
  connexion (constaté avec `karimcut:tester-email`).

### Vérifié

- Navigateur : notification affichée à 80 px du haut et 20 px du bord droit à 1 440 px, et sous
  la barre supérieure à 390 px (thème sombre).
- `karimcut:tester-email` : `smtp.gmail.com:587` joignable ; connexion fermée faute d'identifiants.

## [Non publié] — Vérification de l'adresse e-mail (29/12/2026)

**Demande :** « faites une bonne mise à jour de l'implémentation de la vérification de l'adresse
e-mail ; je ne reçois pas d'e-mail de vérification, ni de lien ».
**Cause :** `MAIL_MAILER=log` dans `.env` : les e-mails sont écrits dans
`storage/logs/laravel.log` (24 liens de vérification y figuraient), jamais envoyés. Aucun
serveur SMTP n'est configuré.

### Corrigé

- Le renvoi du lien annonçait « lien envoyé » même quand l'envoi échouait.
- Un changement d'adresse dans le profil ne renvoyait pas de lien de vérification.
- L'e-mail de vérification était le modèle anglais de Laravel.

### Ajouté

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

## [Non publié] — Abonnements, paiement Mobile Money préparé, aperçu de la fiche et tableaux de bord (29/12/2026)

**Demande :** (1) paiement de l'abonnement par MTN ou Orange Money avec activation automatique
à la réception ; (2) aperçu de la fiche du professionnel réorganisé ; (3) fonctionnement des
abonnements côté Super Admin, échéances, prix 3 000 / 5 000 / 10 000 FCFA ; réorganisation de
tous les tableaux de bord.
**Décisions du responsable (22/12/2026) :** paiement automatique **préparé mais désactivé**
tant qu'aucun compte marchand n'est fourni ; prix Essentiel 3 000, Pro 5 000, Premium
10 000 FCFA.

### Ajouté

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

### Corrigé

- Les effectifs des formules de l'écran Abonnements du Super Admin ne comptaient que la page
  affichée du tableau.
- `PromotionTest` : test de l'offre anniversaire dépendant de la date d'exécution.

### Vérifié

- `php artisan test` → **295 tests verts** ; Pint `passed`.
- Migration `paiements_abonnement` vérifiée par `migrate --pretend` (un `CREATE TABLE`, aucun
  `DROP`), puis **appliquée** sur `karim_cut_db` le 29/12/2026 : effectifs identiques avant et
  après.

## [Non publié] — Refonte UI/UX « KARIM-CUT Signature Experience » (14/12/2026)

**Demande :** « PROMPT MASTER 3.0 — KARIM-CUT WORLD CLASS UI/UX DESIGN » : refonte visuelle et
ergonomique de l'application existante, sans rien casser. Détail complet :
`KARIM_CUT_CHANGELOG.md`, `KARIM_CUT_UI_UX_AUDIT.md` et `KARIM_CUT_TEST_REPORT.md` à la racine.

### Corrigé

- Erreur 500 du tableau de bord et de la liste des prestataires de l'administration quand un
  professionnel n'a aucun avis.
- Récapitulatif de réservation à 0 FCFA pour une prestation sans variante (le montant
  enregistré était correct).
- Retraits de favoris bloqués après le premier ; libellé « salon_beaute » affiché ; mention
  « vérifié » sur un salon non validé ; mois en anglais dans « Mes avis ».
- En anglais : notifications du tableau de bord client, page 404, avantages des abonnements.
- Montants écrits `7,200 FCFA` ou `7 200 FCFA` selon l'écran : une seule écriture.
- Débordements horizontaux de 320 à 1 024 px.
- Erreur « Fatal Error VirtualProtect() failed » au lancement de `npm run dev` : provoquée par
  les serveurs de recette (cache OPcache partagé), qui ont désormais leur propre cache.

### Ajouté

- Design system v3 : palettes Ivory Luxury et Obsidian Luxury, polices servies localement,
  sept composants (`KcMonogram`, `KcMedia`, `KcSalonCard`, `KcFicheSalon`, `KcNavList`,
  `KcBottomNav`, `KcTooltip`), barre du bas sur mobile, pages d'erreur 403, 404, 419, 429, 500
  et 503.
- Tests : `AdminEspaceTest`, deux tests dans `LocaleTest`.

### Modifié

- Les 48 pages, les trois layouts et la plupart des composants `Kc*`.
- **Corrections côté serveur, limitées et justifiées** :
  - `AdminDashboardController` : `['note'] ?? null` (erreur 500 sans avis) ;
  - `ReviewController` : dates par `Libelle::dateHeure()` (mois en anglais) ;
  - `ClientDashboardController` : notifications retraduites dans la langue du lecteur ;
  - `AbonnementController` : avantages et période des offres traduits ;
  - `routes/web.php` : `Route::fallback(fn () => abort(404))`, pour que la 404 suive la langue ;
  - `AppServiceProvider` : `Vite::prefetch()` retiré (136 requêtes à l'accueil, 31 ensuite) ;
  - modèles de rappel et de promotion : émoji retirés (les messages déjà envoyés sont inchangés).

### Vérifié

- `php artisan test` → **285 tests / 1876 assertions verts** ; Pint `passed` ; build réussi.
- Parcours dans le navigateur 22/22, balayage de 405 états, axe-core sans violation,
  Lighthouse mesuré : voir `KARIM_CUT_TEST_REPORT.md`.
- Aucune migration, aucune donnée modifiée, aucune dépendance ajoutée.

## [Non publié] — Revenus du professionnel, commission Modèle A, actions d'abonnement, relances et promotions (12/12/2026)

**Demande (ordre du responsable) :** « corriger d'abord le revenu affiché au professionnel et lui
donner le bouton d'encaissement cash ; puis trancher le sort de la commission sur canal direct ;
ensuite les actions d'abonnement manquantes (prolonger, changer de formule) ; enfin les relances
et les promotions, qui sont des pans entiers à construire ».

### Corrigé

- **Le revenu affiché au professionnel était sous-estimé** — il était calculé par
  `SUM(montant_net)` sur **tous** ses paiements. Or `montant_net` est le montant **après
  commission** : sur un règlement au salon (canal `direct`), l'argent n'a jamais transité par la
  plateforme et le professionnel a reçu la **totalité** du montant. La classe
  `App\Support\RevenusProfessionnel` centralise désormais la mesure (revenus totaux, part
  `direct`, part `collecteur`, commission réellement prélevée, nombre d'encaissements) ; les
  écrans du professionnel et de l'administration s'appuient sur elle. Aucune statistique inventée :
  chaque valeur est une somme réelle de lignes de `paiements`.
- **Aucun bouton d'encaissement cash pour le professionnel** — la route
  `POST /prestataire/commandes/{commande}/paiement` (`prestataire.commandes.paiement.store`)
  permet désormais au professionnel de déclarer le règlement encaissé au salon. Le bouton n'est
  proposé que si la commande est payable et sans paiement déjà posé. Le serveur reste maître :
  moyen de paiement validé contre la liste blanche serveur, **montant recalculé côté serveur**,
  référence générée par le serveur, statut `payé` décidé par lui, canal forcé à `direct`. La
  commande est relue **sous verrou** dans la transaction (deux encaissements simultanés ne
  peuvent pas créer deux paiements) et l'opération est protégée par la politique
  `PaiementPolicy::encaisser()`. Le client est prévenu par `CashPaymentRecordedNotification`.
- **Le sort de la commission sur canal direct est tranché** — le cahier des charges (spec §19,
  **Modèle A**) prévoit que la plateforme ne prélève **aucune commission** sur un règlement au
  salon et que son revenu provient des **abonnements** (spec §22).
  `CommissionPlateforme::repartition()` prend désormais le **canal** en compte : commission nulle
  sur `direct`, commission calculée sur `montant_total` sur `collecteur`. Le taux reste **figé sur
  la commande** : l'historique financier ne bouge pas.
- **Les agrégats d'administration n'affichent plus une commission qui n'existe plus** —
  « Commissions à recouvrer » est remplacé par **« Règlements au salon »**, qui mesure le volume
  encaissé directement par les professionnels et sur lequel la plateforme ne prélève rien. Le
  **net à reverser** ne compte toujours que le canal `collecteur`. **Aucune ligne de paiement
  existante n'a été modifiée** : les anciens règlements directs conservent leur commission
  historique, simplement **affichée et comptée** comme non encaissée.

### Ajouté

- **Les actions d'abonnement manquantes sont disponibles** — deux nouvelles routes côté Super
  Admin : `PATCH /super-admin/abonnements/{abonnement}/prolonger` (ajout de 1 à 24 mois ; un
  abonnement échu est **renouvelé** à partir du jour, un abonnement actif est **prolongé** à
  partir de sa fin ; le prix ne change pas ; l'offre gratuite n'est pas prolongeable) et
  `PATCH /super-admin/abonnements/{abonnement}/formule` (**changement de formule** ; les
  formules viennent de `config('abonnements.plans')`, le montant est **recalculé par le
  serveur**, la période repart du jour, les autres abonnements actifs du même compte sont clos).
  Le professionnel est prévenu par `AbonnementModifieNotification`.
- **Les relances de rendez-vous sont construites** — nouvelle page « Relances » et nouvelle route
  `POST /prestataire/relances/{commande}`. La **plateforme compose le message** (date,
  prestation, prix, salon) ; le professionnel peut le **compléter** (300 caractères maximum), il ne
  peut ni choisir le rendez-vous ni son montant. Chaque rappel est **archivé** en base
  (`relances`) et notifié au client (`RappelRendezVousNotification`). Garde-fous serveur : un seul
  rappel par commande et par jour, et seules les réservations **encore ouvertes et à venir** sont
  relançables.
- **Les promotions sont construites de bout en bout** (spec §26) — les sept mécanismes
  (réduction en pourcentage, réduction fixe, prestation offerte, promotion sur une période, offre
  nouveau client, offre anniversaire, offre heures creuses) sont gérés par le professionnel
  (`/prestataire/promotions`) et proposés au client sur la page de réservation. Toutes les règles
  sont évaluées **côté serveur** (`App\Support\PromotionApplicabilite`) : la remise est
  **toujours recalculée par le serveur**, plafonnée au prix de la prestation, et le navigateur
  n'envoie qu'un `promotion_id` ou un `promotion_code`. Les plafonds global et par client sont
  vérifiés contre les usages réels (`promotion_usages`). Une promotion **déjà utilisée** est
  **désactivée**, jamais supprimée ; seule une promotion inutilisée est supprimée.
- **Routes** : `GET /prestataires/{prestataire}/promotions` (liste recalculée par le serveur),
  `POST /prestataire/commandes/{commande}/paiement` (encaissement au salon par le professionnel),
  `GET` / `POST /prestataire/relances`, `GET` / `POST` / `PATCH` / `DELETE
  /prestataire/promotions`, `PATCH /super-admin/abonnements/{abonnement}/prolonger`,
  `PATCH /super-admin/abonnements/{abonnement}/formule`.
- **Tables** : `relances`, `promotions`, `promotion_usages` ; colonnes `commandes.promotion_id` et
  `commandes.remise`. Les migrations sont **strictement additives** (aucun `DROP`, aucune donnée
  existante touchée) et leur SQL a été vérifié par `php artisan migrate --pretend`.
- **Classes** : `App\Support\RevenusProfessionnel`, `App\Support\PromotionApplicabilite`,
  `App\Models\Promotion`, `App\Models\PromotionUsage`, `App\Models\Relance`,
  `App\Notifications\CashPaymentRecordedNotification`,
  `App\Notifications\AbonnementModifieNotification`, `App\Notifications\PromotionNotification`,
  `App\Notifications\RappelRendezVousNotification`.
- **Pages** : `Prestataire/Promotions.vue`, `Prestataire/Relances.vue`.
- **Tests** : `PrestatairePaiementTest`, `PromotionTest` (29 tests), `RelanceTest`,
  `SuperAdminAbonnementTest` ; `PaiementEspecesTest`, `ReservationReliabilityTest`,
  `SecurityHardeningTest` et `SuperAdminPaiementTest` mis à jour.

### Vérifié

- `php artisan test` → **281 tests / 1834 assertions verts**.
- `vendor/bin/pint --test` → `passed`.
- `npm run build` → build Vite réussi.
- `php artisan migrate --pretend` → SQL vérifié : **3 `CREATE TABLE`, 2 `ALTER TABLE ADD COLUMN`,
  aucun `DROP`**. Les trois migrations ont ensuite été **appliquées** sur `karim_cut_db`
  (`migrate:status` → *Ran*). Effectifs relevés après la migration seulement.
- Aucun appel à une API marchande, aucun envoi SMS / e-mail / WhatsApp externe, aucune donnée
  existante modifiée ou supprimée, aucun changement de framework.

## [Non publié] — Réservation, règlement au salon et suivi des commissions par canal (26/11/2026)

**Demande :** « lorsque je suis connecté en tant que client, je vois bien les fiches des
professionnelles et les services proposés mais je ne peux pas faire une réservation pourquoi ?
aucun bouton d'actions et pour le paiement ? si un professionnel finit de coiffer un client et que
le client décide de lui payer en cash comment le super admin fait pour avoir un pourcentage dans ce
cas ? ».

### Corrigé

- **Aucun bouton d'action sur les listes de professionnels** — le bouton « Réserver » n'existait que
  sur la **fiche** du professionnel. Les résultats de recherche et les « prestataires recommandés »
  du tableau de bord client affichaient les services **sans aucun bouton d'action**. Un bouton
  « Réserver » est maintenant rendu sur les **cartes de résultats**, dans le **tableau** de la
  recherche et sur les cartes du tableau de bord client.
  Le bouton n'apparaît que pour une session de rôle `client` (`auth.user.role`) : les autres rôles
  et les visiteurs non connectés ne sont pas dirigés vers une route interdite. **Aucune route, aucun
  contrôleur, aucun modèle et aucune donnée n'ont été modifiés** pour cette correction.
- **Aucun bouton de paiement pour un règlement en espèces** — la route
  `POST client/commandes.paiement.store` acceptait `cash` / `especes` et calculait la commission,
  mais **aucun code Vue ne l'appelait** : le parcours était techniquement possible et invisible.
  Un bouton **« Payé au salon »** a été ajouté dans « Mes commandes » (version tableau et version
  mobile), **précédé d'une confirmation explicite** (modale). Le serveur reste maître : statut,
  référence et montants sont produits par lui, la commission utilise le **taux figé** sur la
  commande, la commande passe en `confirmee` et une commande ne porte toujours **qu'un seul
  paiement** (index unique en base).
- **Les commissions en espèces étaient comptées comme de l'argent en banque** — les écrans du
  Super Admin additionnaient la commission de **tous** les paiements, y compris ceux réglés au
  salon, alors que l'argent n'a jamais transité par la plateforme. Les agrégats sont désormais
  **séparés par canal** :
  - *Montant encaissé par la plateforme* et *Commissions encaissées* (canal `collecteur`) ;
  - *Commissions à recouvrer* (canal `direct`, règlement au salon).
  La même distinction est appliquée au tableau de bord Super Admin (deux KPI au lieu d'un), et le
  **net à reverser** ne compte plus que le canal `collecteur` (sur un règlement direct, la
  plateforme n'a jamais détenu la somme). Aucune statistique n'est inventée : chaque valeur est la
  somme réelle des lignes de `paiements`.

### Ajouté

- **Canal de paiement affiché** dans la liste des paiements du Super Admin (« Via la plateforme » /
  « Direct ») et dans les listes de paiements du client et du professionnel.
- **Libellés FR / EN** pour les nouveaux indicateurs (`stat_amount_encaisse`, `stat_commissions_due`,
  `paiements_encaisse_ce_mois`, `commissions_encaissees_ce_mois`,
  `commissions_a_recouvrer_ce_mois`) et pour le bouton « Payé au salon » et sa confirmation.
- **Tests de non-régression** — `tests/Feature/PaiementEspecesTest.php` (4 tests) : règlement en
  espèces depuis l'espace client (canal `direct`, commission due, commande confirmée), refus d'un
  second paiement sur la même commande, séparation commissions encaissées / à recouvrer côté
  Super Admin, et accès au parcours de réservation par un client. `tests/Feature/
  SuperAdminPaiementTest.php` et `tests/Feature/SuperAdminFinanceTest.php` ont été alignés sur la
  nouvelle sémantique des agrégats.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **229 tests / 1529 assertions** (code de sortie 0).
- `npm run build` ✅ — build Vite sans erreur (code de sortie 0).
- Aucune route, aucun modèle, **aucune migration**, aucune donnée, aucun changement de framework.
- **Décision métier en attente** : la commission d'un règlement en espèces est désormais **constatée**
  (calculée et affichée comme « à recouvrer »), mais **rien n'est prélevé automatiquement** et
  **aucune ligne de reversement** n'est créée pour ce canal. Le cahier des charges (spec §19,
  Modèle A) prévoit que la plateforme ne prenne pas de commission sur le paiement au salon et que
  son revenu provienne des **abonnements** des professionnels. L'arbitrage « prélever malgré tout un
  pourcentage au salon » ou « l'abandonner au profit de l'abonnement seul » **appartient au
  responsable** ; le code se limite à rendre la distinction visible et fiable.

## [Non publié] — Audit Markdown : les 12 documents du dépôt passent le linter (26/11/2026)

**Demande :** « verifier les autres documents du markdaw du depot ».

### Corrigé

- **Les documents Markdown du dépôt ne passaient pas le linter** — l'extension VS Code
  `markdownlint` (markdownlint 0.42.2, version embarquée par l'extension 0.63.0) signalait des
  manquements dans `README.md`, `KARIM_CUT_UI_UX_DOCUMENTATION.md`, `cahier-des-charges.md` et
  les neuf documents de `docs/`. Les manquements corrigés :
  - lignes vides manquantes ou superflues autour des titres, des listes et des blocs de code ;
  - blocs de code sans langage déclaré ;
  - tableaux à style de séparateur incohérent et à nombre de colonnes irrégulier ;
  - espaces accidentels dans un code inline, et code inline à accents graves imbriqués
    (`docs/DATABASE.md`) ;
  - emphase utilisée en guise de titre (`KARIM_CUT_UI_UX_DOCUMENTATION.md`,
    `cahier-des-charges.md`) ;
  - liste imbriquée indentée sur 4 espaces au lieu de 2 (`cahier-des-charges.md`) ;
  - **ligne vide entre deux citations consécutives** — cinq sites (`docs/ARCHITECTURE.md`,
    `docs/FEATURES.md`, `docs/DEVELOPMENT_PLAN.md`, `docs/DATABASE.md` ×2). La ligne vide est
    remplacée par une ligne `>`, ce qui réunit les deux citations en un seul encadré tout en
    conservant leur séparation en paragraphes.
- **`cahier-des-charges.md` : 48 titres de niveau 1** — le document en compte 48 (les 47
  sections numérotées et le cahier des charges annexé) alors qu'un seul titre de niveau 1 est
  admis. Les sections passent au niveau 2 et leurs sous-titres aux niveaux 3 et 4 ; seul
  `# KARIM-CUT` reste au niveau 1. Le sous-titre en gras de l'annexe devient un titre.
  **Le texte, l'ordre et le contenu ne sont pas modifiés** : seules les étiquettes de niveau
  ont été descendues.

### Ajouté

- **Configuration du linter dans le dépôt** — `.markdownlint.json` (nouveau) et
  `.vscode/settings.json` (`markdownlint.config`) fixent deux réglages identiques :
  - `MD013` (longueur des lignes) désactivé — c'est le défaut de l'extension, il est
    désormais explicite ; les phrases longues en français ne constituent pas une erreur ;
  - `MD024` (titres en double) réglé sur `siblings_only` — le changelog répète volontairement
    `### Corrigé`, `### Ajouté`, `### Vérifications` sous chaque version (format *Keep a
    Changelog*) : ce sont des titres frères de sections différentes, pas des doublons. Régler
    l'option évite de renommer les titres concernés.

  **À savoir :** l'extension VS Code ne lit pas `.markdownlint.json` pour le document courant :
  elle n'utilise que le réglage `markdownlint.config` de `.vscode/settings.json`. Les deux
  fichiers portent donc les mêmes règles, et `.vscode/settings.json` est désormais
  **versionné** (`.gitignore` n'ignore plus que le reste du dossier `.vscode/`) pour que la
  configuration suive le dépôt. `.markdownlint.json` reste la référence pour les outils en
  ligne de commande (markdownlint-cli2, CI).

### Vérifications

- Analyse par le **moteur réel** (extension VS Code `markdownlint` 0.63.0) : **zéro
  avertissement** sur les 12 fichiers Markdown du dépôt.
- `C:/xampp/php/php.exe artisan test` ✅ — **224 tests / 1427 assertions** (code de sortie 0).
- Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework.

## [Non publié] — Déconnexion : le bouton « Précédent » du navigateur ne réaffiche plus le compte (26/11/2026)

**Demande :** « faite une mise a jour de securite, lorsque je me deconnecte d'un compte et que
je fais le retour sur le navigateur ca rentre dans le compte chose pas normal. lorsque je me
deconnecte et que je fais le retour sur le navigateur ca doit me demander de me reconnecter. »

### Corrigé

- **Le bouton « Précédent » du navigateur réaffichait le compte après la déconnexion** — la
  déconnexion invalide bien la session côté serveur (`Auth::guard('web')->logout()`,
  `$request->session()->invalidate()`, `$request->session()->regenerateToken()`), mais la
  réponse envoyée au navigateur était une **redirection SPA** (`302`). Le client Inertia
  conserve alors la page quittée **en mémoire** dans `window.history.state`, y compris les props
  `auth.user` : le bouton « Précédent » du navigateur réaffiche cette page **sans aucune requête
  au serveur**, donc sans revérifier la session, et le compte connecté réapparaît à l'écran.

  La déconnexion renvoie désormais une **réponse Inertia « location visit »** (`409` +
  `X-Inertia-Location`) : le client recharge la page **en entier**, ce qui détruit l'état
  d'historique de l'application. Le retour arrière suivant est une navigation classique, qui
  repasse par le serveur : celui-ci, session invalidée, redirige vers `/login` — l'utilisateur
  est invité à se reconnecter. Les requêtes **non-Inertia** (formulaire HTML classique) sont
  inchangées : redirection `302` vers `/`.

- **Pages authentifiées conservées par le cache du navigateur** —
  `app/Http/Middleware/SecurityHeaders.php` ne posait aucun en-tête `Cache-Control`. Le document
  HTML d'un compte connecté pouvait donc être conservé par le cache HTTP **et** par le
  « bfcache » du navigateur : un retour arrière pouvait réafficher la page du compte sans
  repasser par le serveur. Les réponses servies à un utilisateur connecté portent désormais
  `Cache-Control: no-store, no-cache, must-revalidate, private` (avec `Pragma: no-cache` et
  `Expires: 0`). Les pages **publiques** ne sont pas concernées : elles restent admissibles au
  cache du navigateur.

- **Restauration depuis le « bfcache » (garde-fou client)** — `resources/js/app.js` surveille
  l'événement `pageshow` : si un document authentifié est restauré depuis le « bfcache »
  (`event.persisted`), la page est **rechargée**, ce qui revalide la session côté serveur.

- **Les deux autres cas qui invalident la session, traités de la même façon** — la suppression
  du compte (`ProfileController::destroy()`) et le blocage d'un compte suspendu
  (`EnsureAccountIsActive`) renvoient désormais la même réponse « location visit » pour les
  requêtes Inertia, afin que la page quittée ne puisse pas être restaurée depuis l'historique
  du navigateur.

  **Ce qui n'a pas changé :** l'invalidation de session côté serveur, qui reste la référence.
  Aucune route, aucun modèle, aucune migration, aucune donnée, aucun changement de framework
  ni de version d'Inertia.

### Ajouté

- **Tests de non-régression** — `tests/Feature/Auth/AuthenticationTest.php` :
  - `test_logout_forces_a_full_page_reload_for_inertia_requests` — la déconnexion d'une
    requête Inertia renvoie bien `409` + `X-Inertia-Location: /` (et non une redirection SPA) ;
  - `test_a_protected_page_asks_to_log_in_again_after_logout` — après la déconnexion, une page
    protégée renvoie l'utilisateur vers `/login` ;
  - `test_a_suspended_account_is_disconnected_with_a_full_page_reload` — un compte suspendu est
    déconnecté de la même façon, et le motif de la suspension reste affiché sur la page de
    connexion.
- `tests/Feature/SecurityHardeningTest.php` :
  - `test_authenticated_pages_are_not_kept_in_the_browser_cache` — une réponse authentifiée
    porte `no-store` ;
  - `test_public_pages_can_still_be_cached_by_the_browser` — une réponse publique ne porte pas
    `no-store`.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **224 tests / 1427 assertions** (33 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter="logout|protected_page|browser_cache|public_pages|suspended"` ✅ — **6 tests / 19 assertions**.
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `npm run build` ✅ — **56 s**, code de sortie 0.
- Diagnostics de l'éditeur sur l'ensemble du projet ✅ — aucune erreur.
- ⚠️ **Non vérifié dans un navigateur** : le comportement du bouton « Précédent » et la
  restauration par le « bfcache » ne se constatent qu'à l'usage. Les tests ci-dessus vérifient
  la **réponse du serveur** (rechargement imposé, cache désactivé, redirection vers `/login`),
  pas le comportement du navigateur lui-même.

## [Non publié] — Correction du diagnostic « Undefined method 'favoris' » (25/11/2026)

**Demande :** « corriger l'erreur favoris dans `ClientDashboardController.php:248` ».

### Corrigé

- **Type de `Auth::user()` non explicité dans `ClientDashboardController::estFavori()`** — la
  méthode annotait `$user = Auth::user();` sans préciser le modèle concret, puis appelait
  `$user->favoris()`. Le type inféré par les analyseurs statiques est
  `Authenticatable|null` : la méthode `favoris()`, qui n'existe que sur `App\Models\User`,
  était donc signalée comme **« Undefined method 'favoris' »**. C'était le **seul** appel à
  `Auth::user()` du dépôt qui n'annotait pas le type, tous les autres suivant la convention
  `/** @var User $user */`. L'annotation `/** @var User|null $user */` a été ajoutée : le
  diagnostic ne peut plus réapparaître et le code reste identique à l'exécution.
  **Aucun changement de comportement** : la branche « visiteur non connecté » (la fiche
  publique est accessible sans connexion) reste traitée comme avant.

### Ajouté

- **Test de non-régression** — `tests/Feature/FavorisTest.php::test_un_visiteur_voit_la_fiche_publique_sans_favori`
  couvre la branche `Auth::user() === null` de `estFavori()` : un visiteur consultant la fiche
  publique d'un professionnel reçoit `est_favori = false`, sans erreur.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **219 tests / 1412 assertions** (59 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=FavorisTest` ✅ — 11 tests / 69 assertions.
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- Diagnostics de l'éditeur sur le projet ✅ — aucune erreur.
- **Aucun** `Undefined method` dans `storage/logs/laravel.log` : l'erreur n'a jamais existé à
  l'exécution, c'était un diagnostic d'analyse statique.

## [Non publié] — Correction des clés de traduction dupliquées (25/11/2026)

**Demande :** « corrige les clés dupliquents `action_suspend` et `action_reactivate` ».

### Corrigé

- **Clés dupliquées dans le dictionnaire Super Admin** — `action_suspend` et `action_reactivate`
  étaient déclarées **deux fois** dans le bloc `utilisateurs` de `lang/{fr,en}/pages/superadmin.php` :
  une première fois avec la forme participiale employée dans la phrase de confirmation
  (« réactivé » / « suspendu »), une seconde fois avec la forme employée sur les boutons
  (« Réactiver » / « Suspendre »). **PHP écrase silencieusement la première déclaration** : le
  dictionnaire ne portait donc qu'une seule de ces deux valeurs, et la phrase de confirmation
  affichait « Le compte de X sera Réactiver. » au lieu de « … sera réactivé. ».
  Les deux usages sont désormais **deux clés distinctes** : `confirm_action_suspend` /
  `confirm_action_reactivate` pour la confirmation, `action_suspend` / `action_reactivate` pour
  les boutons. La page `SuperAdmin/Utilisateurs.vue` a été alignée sur la nouvelle clé.
  **Aucune autre functionality modifiée** : les libellés des boutons sont inchangés.

### Ajouté

- **Non-régression** — `tests/Feature/LocaleTest.php` vérifie désormais qu'**aucun dictionnaire**
  (`lang/*/ui.php` et `lang/*/pages/*.php`) ne contient de clé dupliquée. La détection se fait
  sur le **source** des fichiers avec le tokeniseur de PHP, niveau de tableau par niveau de
  tableau : PHP ne signale pas ces doublons à l'exécution, il les écrase.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **218 tests / 1401 assertions**.
- `C:/xampp/php/php.exe artisan test --filter=LocaleTest` ✅ — 10 tests / 123 assertions.
- **Détecteur validé** : un doublon injecté volontairement dans le dictionnaire FR fait **échouer**
  le test (3 doublons signalés), puis le fichier a été restauré et le test repasse.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les clés existent (1639 clés) /
  EN : toutes les clés existent (1639 clés) ».
- `C:/xampp/php/php.exe vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `npx vite build` ✅ — build vert (46 s).

## [Non publié] — Catégories et variantes de prestations (25/11/2026)

**Demande :** poursuite du chantier 4 (« Catégories et variantes de prestations », spec §6, §7) —
« ne pas recommencer le projet à zéro », « ne pas inventer de statistiques », « ne pas modifier la
base de données sans justification et validation », « ne jamais casser les fonctionnalités, routes,
contrôleurs, modèles, permissions, rôles et validations ».

### Ajouté

- **Taxonomie des catégories de prestation** — table `categories` (nom unique, description, actif,
  ordre d'affichage). La catégorie est gérée par le **Super Admin** :
  `SuperAdminCategorieController` et la nouvelle page `SuperAdmin/Categories.vue` (création,
  édition, activation / désactivation, suppression, tableau responsive). **Une catégorie porteuse
  de prestations ne peut pas être supprimée** : la suppression est refusée et la désactivation
  est proposée à la place — aucune prestation ne perd sa catégorie sans décision explicite.
- **Catégorie et statut d'une prestation** — colonnes `services.category_id` (FK nullable,
  `ON DELETE SET NULL`) et `services.statut` (`actif` / `inactif`, défaut `actif`, contrainte
  `CHECK` en MySQL / MariaDB). Le formulaire de prestation du professionnel propose les
  catégories actives et un interrupteur « Proposer la prestation aux clients ». **Une prestation
  inactive reste dans le catalogue du professionnel** mais disparaît de toutes les surfaces
  clients et ne peut plus être réservée.
- **Variantes de prestation** — table `service_variants` (nom, description, prix, durée, actif ;
  unique par `(service_id, nom)`). Le professionnel gère les variantes de **ses seules
  prestations** (`ServiceVariantController`) : ajout, modification (prix, durée, activation),
  suppression. Le catalogue du professionnel affiche le nombre de variantes par prestation et
  ouvre leur gestion dans une modale.
- **Choix de la variante à la réservation** — le parcours client propose les variantes actives de
  la prestation retenue, avec leur prix et leur durée. **Le serveur recalcule tout** :
  `ReservationBooking::reserver()` résout la variante (active, appartenant à la prestation
  choisie), en déduit le montant et la durée, et fige sur la commande `service_variant_id` et
  `nom_variante`. Une variante inactive ou étrangère à la prestation fait échouer la
  réservation.
- **Filtre par catégorie dans la recherche publique** — la recherche de professionnels accepte un
  filtre `categorie` ; seules les catégories actives sont proposées.
- **Affichage de la catégorie et des variantes** — `KcCartePrestation` porte désormais la
  catégorie et la liste des variantes (fiche publique, aperçu privé du professionnel, parcours
  de réservation).
- **Navigation** — entrée « Catégories » dans l'espace Super Admin (`resources/js/utils/navigation.js`).
- **43 clés de traduction** en français et en anglais — 6 messages de retour (`variante_ajoutee`,
  `variante_mise_a_jour`, `variante_supprimee`, `categorie_ajoutee`, `categorie_mise_a_jour`,
  `categorie_supprimee`), 3 libellés partagés (`ui.prestations.*`), 1 libellé de navigation
  (`nav.categories`), 30 clés de l'espace professionnel, 10 clés de l'espace client et 33 clés
  de l'espace Super Admin.
- **Migration** — `2026_11_25_090000_create_categories_and_service_variants_tables.php`, **stricte-
  ment additive** : deux tables neuves, deux colonnes sur `services`, deux colonnes sur
  `commandes`. Aucune donnée existante n'est modifiée, supprimée ni recalculée.

### Supprimé

- **`resources/js/Components/Modal.vue`** — la modale héritée n'était importée nulle part
  (vérification par recherche sur `resources/js`) ; `KcModal` la remplace dans tous les usages,
  dont `Profile/Partials/DeleteUserForm.vue`. Suppression vérifiée par le build Vite.

### Modifié

- **`ReservationBooking`** — accepte l'option `service_variant_id` : la variante est résolue,
  contrôlée (active + même prestation) et sert à calculer le montant et la durée.
- **`ClientDashboardController`** — filtre `categorie` dans la recherche publique (validation,
  jointure, liste des catégories actives) ; création de réservation : la variante est validée et
  transmise au moteur de réservation ; les prestations **inactives** sont exclues des propositions.
- **`PrestataireDashboardController`** — la page « Mes prestations » renvoie la catégorie, le
  statut et les variantes de chaque prestation, plus la liste des catégories actives pour le
  formulaire.
- **`Service`**, **`Commande`**, **`PrestataireFiche`** — relations `category` / `variantes`,
  colonnes de la commande, filtre sur les prestations actives dans la fiche publique.
- **`ServiceVariantController`** — la règle d'unicité du nom de variante **exclut désormais la
  variante en cours de modification** : renseigner le même nom à l'édition n'est plus refusé.
- **`ClientDashboardController::recherche()`** — le filtre `categorie` est renvoyé comme un
  entier (ou la chaîne vide), cohérent avec les autres identifiants de la page.
- **`tests/Feature/CategoriesVariantesTest.php`** (créé) — 29 tests : gestion des variantes par le
  professionnel et isolation entre professionnels, unicité du nom par prestation, gestion des
  catégories par le Super Admin et refus de suppression d'une catégorie occupée, catégorie et
  statut d'une prestation, invisibilité d'une prestation inactive côté clients, réservation avec
  variante (prix et durée recalculés, libellé figé), refus d'une variante inactive ou étrangère
  à la prestation, filtre par catégorie.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **217 tests / 1380 assertions** (53 s, code de sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=CategoriesVariantesTest` ✅ — 29 tests /
  189 assertions.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les clés existent (1637 clés) /
  EN : toutes les clés existent (1637 clés) ».
- `npx vite build` ✅ — build vert (44 s, code de sortie 0).
- `vendor/bin/pint --test` ✅ — `{"tool":"pint","result":"passed"}` (rejoué après correction des
  deux points signalés : `app/Models/Service.php` — docblock `@use` remis sur la convention des
  autres modèles — et `check_keys.php`, style).
- `php artisan migrate --force` ✅ — `2026_11_25_090000` *Ran* (additif, aucune donnée touchée).

### Limites assumées

- **La migration a été appliquée sur la base de développement** le 25/11/2026 :
  `php artisan migrate --force` → `2026_11_25_090000` *Ran*. La commande est **strictement
  additive** : aucune donnée existante n'a été modifiée ni supprimée.
- **Le nom et la description d'une catégorie ne sont pas traduits** : ce sont des données saisies
  par l'administration, pas des libellés d'interface.
- **Le prix et la durée d'une variante sont recalculés par le serveur** : l'estimation affichée au
  client peut différer du montant enregistré si le professionnel modifie la variante entre-temps.
- **La suppression d'une variante conserve** le libellé figé sur les commandes déjà passées
  (`nom_variante`) ; la référence devient nulle.
- **Aucune donnée n'a été supprimée**, aucune route, aucun contrôleur existant, aucun modèle
  existant, aucune permission, aucun rôle et aucune règle de validation existante n'a été modifié
  dans son comportement.

## [Non publié] — Planning du professionnel : vue agenda (25/11/2026)

**Demande :** poursuite de la refonte professionnelle — « moderniser les rendez-vous en
conservant les règles de disponibilité », « ne pas inventer de statistiques », « ne pas modifier la
base de données sans justification et validation », « ne jamais casser les fonctionnalités ».

### Ajouté

- **Agenda du professionnel** — la page « Mon planning » (`Prestataire/Planning`) devient un espace
  à deux onglets : « Horaires d'ouverture » (le formulaire existant, inchangé) et « Agenda »
  (nouveau). L'agenda présente, jour par jour sur les sept prochains jours, les rendez-vous réels
  du professionnel, avec le créneau d'ouverture déclaré (ou « fermé »), le statut de chaque
  rendez-vous et son lieu de réalisation.
- **Nouvelle méthode `PrestataireDashboardController::agenda()`** — l'agenda est construit à
  partir des tables existantes : `commandes` (rendez-vous du professionnel, statuts « en
  attente » et « confirmée », rendez-vous compris entre aujourd'hui et dans sept jours) et
  `disponibilites` (créneaux déclarés). Aucune plage horaire n'est déduite, aucun total n'est
  extrapolé.
- **Dix clés de traduction** dans `lang/{fr,en}/pages/prestataire.php` (`planning.tab_hours`,
  `planning.tab_agenda`, `planning.agenda.*`).

### Modifié

- **`Prestataire/Planning.vue`** — ajout des onglets (`KcTabs`) et du panneau agenda ; le
  formulaire des horaires est repris à l'identique. Le titre de la page passe de « Mes horaires
  d'ouverture » à « Mon planning », cohérent avec l'entrée de navigation existante.
- **`tests/Feature/MarketplaceUserFlowsTest.php`** — deux tests ajoutés : l'agenda liste les
  rendez-vous actifs de la semaine et exclut une prestation terminée ; il n'affiche pas les
  rendez-vous d'un autre professionnel.

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **188 tests / 1191 assertions** (2 min 2 s, code de
  sortie 0).
- `C:/xampp/php/php.exe artisan test --filter=MarketplaceUserFlowsTest` ✅ — 15 tests /
  167 assertions.
- `C:/xampp/php/php.exe vendor/bin/pint app lang tests --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les cles existent (1554 clés) /
  EN : toutes les cles existent (1554 clés) ».
- `npx vite build` ✅ — build vert (2 min 42 s, code de sortie 0).

### Limites assumées

- L'agenda couvre les **sept prochains jours** : au-delà, les rendez-vous restent accessibles dans
  « Mes demandes ».
- Une réservation peut figurer un jour déclaré fermé : l'agenda l'affiche sans la masquer.
- **Aucune donnée n'a été supprimée**, aucune migration n'a été ajoutée, aucune route, aucun
  contrôleur, aucun modèle, aucune permission et aucune règle de validation n'a été modifié dans
  son comportement.

## [Non publié] — Consolidation du système de composants et pagination serveur (24/11/2026)

**Demande :** poursuite de la refonte professionnelle — « utiliser les composants partagés »,
« ne pas inventer de statistiques », « ne pas modifier la base de données sans justification et
validation », « ne jamais casser les fonctionnalités, routes, contrôleurs, modèles, permissions,
rôles et validations ».

### Ajouté

- **Composant `KcRadioCard.vue`** — carte de sélection de type radio (`modelValue`, `value`,
  `name`, `disabled` ; emplacements `icon`, `title`, `description`). Le choix client /
  professionnel de l'inscription passe désormais par ce composant.
- **Composant `KcFileInput.vue`** — champ fichier au look partagé (label, aide, erreur,
  `aria-describedby`). La valeur d'un champ fichier n'étant pas liable, le composant **relance
  l'événement `change` natif** : les gestionnaires existants des pages continuent de lire
  `event.target.files`, sans modification.
- **`KcModal` étendu** — nouvelle propriété `initialFocus` (identifiant de l'élément qui reçoit le
  focus à l'ouverture, le bouton de fermeture restant la cible par défaut) et nouvel emplacement
  `title` (titre enrichi, par exemple avec une icône d'avertissement).
- **Pagination serveur de sept listes longues** — employés, commandes de l'espace employé, commandes
  et prestations de l'espace professionnel, conversations de la messagerie, notifications et
  abonnements du super-admin passent par le paginateur Laravel ; les pages consomment
  `props.<liste>.data` et rendent `KcPagination`. Une nouvelle méthode
  `App\Support\NotificationFeed::paginate()` complète `for()` et `all()`.
- **Trois clés de traduction** (`favoris.remove_confirm.title` / `.message` / `.confirm`) dans
  `lang/fr/pages/client.php` et `lang/en/pages/client.php` — confirmation du retrait d'un favori.

### Modifié

- **Confirmations destructrices sorties de la page et passées en modale** : annulation d'une
  réservation (`Client/Commandes.vue`), retrait des favoris (`Client/Favoris.vue`), refus d'une
  commande (`Prestataire/Commandes.vue`), changement de formule d'abonnement
  (`Prestataire/Abonnements.vue`). La bandeau `KcAlert` de confirmation est remplacée par
  `KcModal` ; le fil d'action et les messages sont inchangés.
- **`Profile/Partials/DeleteUserForm.vue`** — l'ancienne modale `Modal.vue` est remplacée par
  *(état dépassé : `Modal.vue` a été supprimé le 25/11/2026 — voir l'entrée du 25/11/2026)*
  `KcModal`, avec `initial-focus="delete_password"` : la saisie du mot de passe est directement
  focalisée à l'ouverture, comme dans le flux précédent.
- **Champs natifs migrés vers les composants partagés** — `Home.vue`, `Auth/Register.vue`,
  `Client/Reservation.vue`, `Client/Commandes.vue`, `Messagerie/Show.vue`,
  `Prestataire/Planning.vue`, `Prestataire/Profile.vue`, `Prestataire/Services.vue`,
  `Prestataire/Employes.vue`, `SuperAdmin/Reversements.vue`. **Il ne reste aucun `<input>`,
  `<select>` ou `<textarea>` natif dans les pages** : ils n'existent plus que dans les composants
  `Kc`.
- **`KcInput.vue`** — accepte `min`, `max`, `step`, `maxlength`, `minlength`, `accept` et
  `ariaLabel` ; supporte `v-model.number` (le modificateur est transmis au composant, la conversion
  y est faite).
- **`KcTextarea.vue`** — accepte `maxlength` et `ariaLabel`, émet `focus` et `blur` (indicateur
  « en train de taper » de la messagerie) et devient redimensionnable.
- **Contrôleurs** (`EmployeController`, `EmployeDashboardController`, `MessagerieController`,
  `NotificationController`, `PrestataireDashboardController`, `SuperAdminAbonnementController`) —
  les listes concerned passent au paginateur Laravel, sans changement de règle métier.
- **Quatre fichiers de test** adaptés à la nouvelle forme des props (`liste.data`).

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **186 tests / 1146 assertions** (4 min 52 s, code de
  sortie 0).
- `C:/xampp/php/php.exe vendor/bin/pint app lang --test` ✅ — `{"tool":"pint","result":"passed"}`.
- `C:/xampp/php/php.exe check_keys.php` ✅ — « FR : toutes les cles existent (1544 clés) /
  EN : toutes les cles existent (1544 clés) ».
- `npx vite build` ✅ — build vert (5 min 11 s, code de sortie 0).
- **Recherche des champs natifs** sur `resources/js` → les seules occurrences de `<input`,
  `<select` et `<textarea` sont dans `KcCheckbox.vue`, `KcFileInput.vue`, `KcGlobalSearch.vue`,
  `KcInput.vue`, `KcRadioCard.vue`, `KcSelect.vue` et `KcTextarea.vue`.
- **Recherche de la modale héritée** → `resources/js/Components/Modal.vue` n'est plus importé nulle
  part. *(dépassé : le fichier a été supprimé le 25/11/2026.)*

### Limites assumées

- `KcGlobalSearch.vue` conserve son `<input>` natif : c'est un contrôle compact de la barre
  supérieure, avec sa propre gestion du focus et son habillage, et non un champ de formulaire de
  page.
- ~~`resources/js/Components/Modal.vue` n'est plus utilisé mais **reste sur le disque**~~ — **dépassé** :
  sa suppression a été **autorisée et effectuée le 25/11/2026** (voir l'entrée du 25/11/2026).
- La pagination se fait par rechargement Inertia ; le filtre courant est conservé
  (`withQueryString()`).
- **Aucune donnée n'a été supprimée**, aucune migration n'a été ajoutée, aucune route, aucun
  contrôleur, aucun modèle, aucune permission et aucune règle de validation n'a été modifié dans
  son comportement.

## [Non publié] — Internationalisation FR / EN et refonte professionnelle (24/11/2026)

**Demande :** refonte professionnelle de l'interface existante — « ne pas recommencer le projet à
zéro », « ne pas inventer de statistiques », « ne pas modifier la base de données sans
justification et validation », « ne pas remplacer le framework existant », « ne jamais casser les
fonctionnalités, routes, API, contrôleurs, modèles, permissions, rôles et validations ».

### Ajouté

- **Internationalisation réelle FR / EN** — la plateforme parle désormais deux langues. Le français
  reste la langue par défaut ; l'anglais est une traduction complète de l'interface.
  - `lang/{fr,en}/ui.php` : libellés partagés (navigation, actions, statuts, pagination, thème,
    langue, notifications).
  - `lang/{fr,en}/pages/<domaine>.php` : libellés par domaine (`admin`, `auth`, `client`, `employe`,
    `home`, `messagerie`, `notifications`, `prestataire`, `superadmin`).
  - `App\Support\Translations` fusionne les deux sources ; `HandleInertiaRequests` partage les props
    `locale`, `locales` et `translations` à toutes les pages.
  - **Un seul jeu de fichiers pour le serveur et le front** : le serveur lit `trans('ui.…')`, le
    front lit `t('pages.…')` sur les mêmes fichiers — une divergence est impossible par
    construction.
- **Choix de langue mémorisé** — sélecteur dans la barre supérieure et dans le menu profil ; le
  choix est conservé dans un **cookie chiffré** `kc-locale`
  (`App\Http\Middleware\SetLocale`, `App\Http\Controllers\LocaleController`), donc disponible dès la
  première requête et durable d'une session à l'autre. La liste des langues est centralisée dans
  `config('app.locales')`.
- **Libellés métier traduits côté serveur** — `App\Support\Libelle` produit désormais les statuts
  de commande, les statuts de validation, les métiers, les moyens de paiement, les statistiques,
  les jours et les lieux **dans la langue active**. Les contrôleurs renvoient le libellé déjà
  traduit ; aucun contrôleur ne compare plus des chaînes françaises.
- **Statuts centralisés côté front** — `resources/js/utils/statut.js` (`statutLabel()`,
  `statutVariant()`) lit le même dictionnaire : les badges de statut sont identiques dans toutes
  les pages et dans les deux langues.
- **Notifications retraduites à la lecture** — chaque notification est enregistrée en français
  **avec** sa clé de traduction et ses paramètres (`title_key`, `message_key`, `params`) ;
  `App\Support\NotificationFeed` la retraduit dans la langue du lecteur **au moment de
  l'affichage**. Aucune ligne de base de données n'est réécrite, aucune migration n'est nécessaire.
- **Pagination côté serveur** — les listes longues de l'espace administration (annuaire des
  professionnels, reservations) passent par le paginateur Laravel : la page consomme
  `prestataires.data` / `commandes.data` et rend `KcPagination`.
- **`KARIM_CUT_UI_UX_DOCUMENTATION.md`** — document de référence de la refonte : identité visuelle,
  thème clair/sombre/système, système de composants, gabarits et navigation, internationalisation,
  tableaux de bord, responsive et accessibilité, micro-animations, règles d'usage, commandes de
  vérification et limites connues.

### Modifié

- Les **pages Vue** de tous les espaces (client, professionnel, employé, messagerie,
  notifications, administration, super administration) ne portent plus de libellé en dur : chaque
  texte passe par `t('pages.<domaine>.<clé>')`.
- `App\Notifications\*` — les onze classes de notification produisent un `payload()` contenant le
  texte français (conservé), sa clé de traduction et ses paramètres.
- `App\Support\Libelle` — deux méthodes ajoutées (`notif()`, `notifFr()`) pour les libellés de
  notification.
- `lang/{fr,en}/pages/admin.php` — le bloc `libelles` (table FR → clé) a été retiré : les
  contrôleurs renvoient désormais le libellé déjà traduit.
- `resources/js/Components/KcCartePrestation.vue`, `resources/js/Components/KcRating.vue`,
  `resources/js/Pages/Prestataire/Abonnements.vue` — les dernières chaînes françaises en dur du
  front sont remplacées par des clés (`libelles.a_domicile`, `libelles.au_salon`,
  `prestations.illustration_alt`, `rating.out_of_five`).
- `resources/js/Pages/Admin/{Dashboard,Commandes,Prestataires}.vue` — affichage direct des libellés
  produits par le serveur, plus la pagination.
- `docs/ARCHITECTURE.md` — nouvelle section §4.1.2 « Internationalisation FR / EN » et point 19
  des points d'attention techniques.
- `docs/FEATURES.md` — nouvelle section 22 « Internationalisation FR / EN ».

### Vérifications

- `C:/xampp/php/php.exe artisan test` ✅ — **186 tests / 1146 assertions** (2 min 17 s, code de
  sortie 0).
- `vendor/bin/pint` ✅ puis `vendor/bin/pint --test` ✅ **propre**.
- `npx vite build` ✅ — build vert après la passe finale (1 min 9 s).
- `vendor/bin/phpunit --filter=LocaleTest` ✅ (parité des clés FR / EN).
- **Parité des clés** : contrôle automatisé → **FR = 1541 clés, EN = 1541 clés, 0 clé présente dans
  une seule langue**.
- **Couverture des clés** : script `check_keys.php` → « FR : toutes les clés existent (1541 clés) /
  EN : toutes les clés existent (1541 clés) ».
- **Recherche de chaînes françaises résiduelles dans le front** : contrôle par motif sur
  `resources/js` → **aucune chaîne française destinée à l'utilisateur** ; restent uniquement des
  commentaires, des noms propres et des clés techniques de statut.

### Limites assumées

- Les **notifications créées avant** l'introduction des clés de traduction restent affichées dans
  leur langue d'origine (français) : seule la lecture est traduite, aucune donnée n'est réécrite.
- L'**anglais** est une traduction fonctionnelle : la terminologie métier reste celle du cahier
  des charges.
- **Aucune donnée n'a été supprimée**, aucune migration n'a été ajoutée, aucune route, aucun
  contrôleur, aucun modèle, aucune permission et aucune règle de validation n'a été modifié dans
  son comportement.

## [Non publié] — Mode sombre / clair dans tout le système (23/11/2026)

**Demande :** point 4 de la demande en six points — « Ajouter le mode sombre/clair dans tout le
système ».

> **Vague livrée ici : le point 4.** Les six points de la demande sont désormais implémentés.

### Ajouté

- **Thème clair / sombre dans toute l'application** — bascule accessible depuis la barre supérieure
  (espace connecté), l'en-tête public et l'écran de connexion, plus une bascule sur la page
  d'accueil. Le choix est **conservé sur l'appareil** et **restitué au prochain affichage**, sans
  « flash » de thème clair en thème sombre.
- **Composant `KcThemeToggle.vue`** — bouton d'une seule icône (soleil / lune), avec un libellé
  `aria-label` qui décrit l'action et non l'état (« Activer le thème sombre »). Une variante
  `inverted` est prévue pour les surfaces toujours sombres (bandeau de l'accueil).
- **Utilitaire `resources/js/utils/theme.js`** — source unique de l'état du thème
  (`theme`, `toggleTheme()`, `applyTheme()`, `initTheme()`) et de la clé de stockage
  (`kc-theme`).
- **Jetons sémantiques de couleur** — la palette n'est plus écrite en dur dans les composants :
  chaque surface utilise un jeton (`bg-kc-surface`, `text-kc-text-muted`, `border-kc-border`,
  `bg-kc-accent-soft`…), dont la valeur réelle change selon le thème. Les couleurs de **marque**
  (rose, ambre, prune) restent inchangées.

### Modifié

- `tailwind.config.js` — `darkMode: 'class'` et palette `kc.*` étendue aux jetons sémantiques
  (surfaces, bordures, textes, accents, états, inverse).
- `resources/css/app.css` — les valeurs des jetons sont déclarées une fois pour le thème clair
  (`:root`) et une fois pour le thème sombre (`.dark`), sous forme de triplets RGB. Le corps de
  page, le focus, les skeletons et le lien d'évitement utilisent désormais les jetons.
- `resources/views/app.blade.php` — script **avant le premier rendu** : la classe `dark` est posée
  sur `<html>` d'après la préférence enregistrée (ou la préférence système), ce qui évite l'affichage
  flash en clair.
- `resources/js/app.js` — `initTheme()` est appelé au démarrage de l'application.
- **75 composants et pages Vue** — les couleurs de fond, de texte, de bordure et d'état passent
  des littéraux (`stone-50`, `stone-200`, `rose-50`, `white/70`…) aux jetons sémantiques.
- Les **surfaces toujours sombres** (bandeau et pied de page de l'accueil, panneau latéral de
  l'écran de connexion, voiles des tiroirs et des modales, carte de synthèse d'une réservation)
  conservent volontairement leurs couleurs littérales : elles restent lisibles dans les deux
  thèmes.

### Vérifications

`npm run build` ✅ · `vendor/bin/phpunit` ✅ **177 tests / 1044 assertions** ·
`vendor/bin/pint --test` ✅ **propre**.

### Limites assumées

- La préférence de thème est **stockée dans le navigateur** (`localStorage`, clé `kc-theme`) : elle
  n'est ni synchronisée entre appareils, ni attachée au compte utilisateur.
- Le thème est appliqué **côté client** ; la couleur de fond déclarée par le serveur reste claire.
  C'est sans conséquence : la page est rendue par Vue.

## [Non publié] — Collecteur de paiements de la plateforme (23/11/2026)

**Demande :** point 5 de la demande en six points — « Pour les clients devrait payer un service ou un
prestataire via le numéro de la plateforme qui soustrait sa commission et envoyer le reste dans le
compte du professionnel automatique et à l'instant de la transaction. »

> **Vague livrée ici : le point 5.** Le point **4** (mode sombre / clair) reste **non implémenté**.

### Ajouté

- **Collecteur de paiements de la plateforme** — parcours de règlement d'une commande par le numéro
  Mobile Money de la plateforme : le client voit le numéro de collecte, y transfère le montant, puis
  déclare son règlement avec la **référence de sa transaction opérateur**. La commission est
  prélevée automatiquement et le **solde est préparé en reversement** vers le compte du professionnel.
- **Page `/client/commandes/{id}/paiement/collecteur`** (`Client/Paiement.vue`) : récapitulatif de la
  commande (montant, taux de commission, commission, net reversé au professionnel), choix du canal
  de collecte, **affichage en grand du numéro** vers lequel transférer, saisie de la référence de
  transaction et case de confirmation.
- **Bouton « Payer »** sur `/client/commandes`, affiché uniquement sur les commandes **payables et
  sans paiement** (le drapeau `payable` est calculé par le serveur).
- **Table `virements`** — file des reversements dus aux professionnels : un reversement est créé
  automatiquement à l'instant du paiement, avec le **montant net**, la **commission prélevée**, le
  **compte Mobile Money de destination** et une **référence** générée par la plateforme. Deux statuts :
  `a_virer` (ordre émis, argent pas encore envoyé) et `vire` (transfert effectué).
- **Page `/super-admin/reversements`** (`SuperAdmin/Reversements.vue`) — nouveau menu Super Admin :
  montants à virer, déjà virés, commissions perçues, filtre par statut, et action **« Marquer viré »**
  avec saisie possible du numéro Mobile Money du professionnel lorsqu'il est inconnu.
- **Colonne `paiements.canal`** (`direct` / `collecteur`) — distingue un paiement direct au
  professionnel d'un paiement passé par le collecteur de la plateforme.
- **Colonne `paiements.reference_transaction`** — référence de la transaction chez l'opérateur,
  saisie par le client, utilisée pour rapprocher le règlement du relevé du compte collecteur.
- **Support `App\Support\CommissionPlateforme`** — source unique de la répartition d'un montant entre
  la plateforme et le professionnel (montant, commission, net, taux). Le paiement direct et le
  paiement via le collecteur produisent désormais **exactement la même répartition**.
- **Support `App\Support\CollecteurPlateforme`** — canaux de collecte réellement configurés (un
  canal sans numéro n'est pas proposé), numéro de collecte, compte Mobile Money de destination du
  professionnel et génération de la référence de reversement.
- **Notifications** — `ReversementEnAttenteNotification` (professionnel), `CollecteurPaiementNotification`
  (Super Admin) et `ReversementEffectueNotification` (professionnel, à l'exécution du virement).
- **Navigation Super Admin** enrichie : entrée **« Reversements »** entre « Paiements » et « Réglages ».
- **Affichage du canal** dans les listes de paiements (client, professionnel, Super Admin) et du
  **statut du reversement** dans les paiements du professionnel (« À virer » / « Viré »).

### Modifié

- `PaiementController::store()` (paiement direct) utilise désormais `CommissionPlateforme::repartition()`
  : la répartition est calculée à un seul endroit.
- `SuperAdminPaiementController` expose le **canal** de chaque transaction.
- `ClientDashboardController::commandes()` expose les drapeaux `payable` et `paiement_existe`.

### Limites assumées

- Les **API marchandes MTN / Orange Money ne sont pas connectées** : le client transfère
  lui-même sur le numéro de la plateforme, et le reversement au professionnel est **préparé
  automatiquement mais exécuté manuellement** par l'administration, puis tracé (`a_virer` → `vire`).
  Ce n'est donc **pas** un virement Mobile Money automatique.
- Un professionnel **sans numéro Mobile Money connu** n'est pas bloqué : le reversement reste
  « à virer » et l'administration complète la destination au moment du virement.
- Le canal de collecte proposé au client dépend des **réglages** : sans numéro renseigné dans
  `/super-admin/reglages`, le parcours de paiement par le collecteur n'est pas disponible.

## [Non publié] — Espace Super Admin : fiche, paiements, réglages, notifications (23/11/2026)

**Demande :** six points du responsable — consulter la fiche avant de valider un compte
professionnel, ajouter des menus de gestion des paiements / commissions / réglages, renvoyer la
charte graphique du tableau de bord, ajouter le mode sombre / clair, permettre le paiement client
par le numéro de la plateforme avec commission prélevée, et notifier le Super Admin à
l'inscription d'un professionnel comme le professionnel à la validation de son compte.

> **Vague livrée ici : les points 1, 2, 3 et 6.** Les points **4** (mode sombre / clair) et **5**
> (paiement client via le collecteur de la plateforme) **ne sont pas implémentés** et ne sont pas
> décrits comme faits dans la documentation.

### Ajouté

- **Fiche du professionnel (`/super-admin/professionnels/{id}`)** — la validation d'un compte
  professionnel passe désormais **par la consultation de la fiche** : identité, localisation,
  présentation, galerie, prestations, avis, réservations récentes, employés, activité financière
  (commandes, paiements, montant encaissé, net reversé, commission générée, note moyenne) et
  **points à compléter** (informations manquantes). Les boutons « Valider / Refuser » ont été
  **retirés du tableau de bord** : le tableau de bord ne propose plus que le lien « Consulter la
  fiche ».
- **Liste des professionnels (`/super-admin/professionnels`)** — recherche par nom / e-mail /
  ville, filtre par statut (`en_attente`, `valide`, `refuse`), compteurs (total, en attente,
  validés, refusés), pagination.
- **Suivi des paiements (`/super-admin/paiements`)** — nouveau menu : montant encaissé, commissions
  perçues, net reversé, nombre de transactions, ventilation mensuelle, filtres (référence, statut,
  moyen de paiement), tableau (référence, client, professionnel, montant, commission, net,
  statut, date) et cartes mobiles.
- **Réglages de la plateforme (`/super-admin/reglages`)** — nouveau menu : **numéro Orange Money**,
  **numéro MTN Mobile Money** et **e-mail d'administration** de la plateforme, plus le taux de
  commission. Le Super Admin renseigne le(s) numéro(s) sur lesquels il retire ses commissions.
- **Support `App\Support\ReglagesPlateforme`** — source unique des réglages de la plateforme
  (commission, numéros de collecte, e-mail d'administration). Les valeurs sont stockées dans la
  table `settings` (clé/valeur) : **aucune migration n'est nécessaire**. Une valeur vide vaut
  « non renseigné » ; aucune clé n'est jamais supprimée.
- **Support `App\Support\Notificateur`** — envoi de notification **tolérant aux pannes** : un
  transport e-mail défaillant est journalisé (`Log::warning`) au lieu de faire échouer l'action
  métier (inscription, validation).
- **Notifications d'inscription et de validation** :
  - `NouveauProfessionnelNotification` → **Super Admin** (interne + e-mail) dès qu'un
    professionnel crée son compte, avec un lien vers sa fiche ;
  - `PrestataireValidationNotification` → **professionnel** (interne + e-mail) dès que le Super
    Admin valide ou refuse son compte.
  - `App\Listeners\NotifierSuperAdmins` écoute l'événement `Registered` (découverte automatique
    des écouteurs par Laravel : aucun `Event::listen` explicite, qui aurait enrôlé l'écouteur
    **deux fois**).
- **Canal `mail` optionnel sur `KcNotification`** — la classe de base accepte un second canal
  (e-mail) sans casser les notifications existantes, qui restent sur le canal `database` seul.
- **Tableau de bord Super Admin refait** dans la charte graphique v2 (`Kc*`) : six KPI, section
  « Profils à vérifier » (lien vers la fiche), encart « Commission plateforme », encart
  « Coordonnées de collecte », dernier tableau des paiements encaissés, réservations de la
  plateforme.
- **Navigation Super Admin** enrichie : Tableau de bord, **Professionnels**, **Paiements**,
  **Réglages**, Utilisateurs, Abonnements.

### Corrigé

- **Double notification au Super Admin** — l'écouteur `NotifierSuperAdmins` était enregistré deux
  fois (découverte automatique **et** `Event::listen` explicite dans `AppServiceProvider`) : deux
  notifications étaient créées pour une seule inscription. L'enregistrement explicite a été
  supprimé.
- **Inscription bloquée par un SMTP en panne** — l'e-mail de vérification du compte était envoyé
  par l'écouteur du framework et son exception remontait en **HTTP 500**. `User` redéfinit
  désormais `sendEmailVerificationNotification()` : la panne est journalisée, l'inscription aboutit.
- **`AppServiceProvider`** ne déclare plus qu'un `Vite::prefetch(concurrency: 3)`.

### Vérifications

- `php artisan test` ✅ **158 tests / 919 assertions** (140 + 18 nouveaux, 2 min 54 s) —
  dont `SuperAdminProfessionnelTest` (6), `SuperAdminReglageTest` (4), `SuperAdminPaiementTest` (3)
  et `NotificationInscriptionProfessionnelTest` (5).
- `vendor/bin/pint --test` ✅ **propre**.
- `npm run build` ✅ (nouveaux chunks `Professionnels`, `Professionnel`, `Paiements`, `Reglages`).
- **Aucune commande destructrice. Aucune donnée supprimée. Aucune route supprimée.**

### Limites assumées

- **Les envois d'e-mail ne partent pas tant que le SMTP n'est pas configuré** : le transport par
  défaut de `config/mail.php` est `log`. Les notifications sont bien **créées en base** et
  visibles dans la cloche ; l'e-mail exige de renseigner `MAIL_MAILER`, `MAIL_HOST`,
  `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM_ADDRESS` dans `.env`.
- **Le retrait des commissions reste manuel** : le Super Admin saisit le numéro Orange Money /
  MTN MoMo de la plateforme, mais **aucune API marchande MTN ou Orange n'est connectée** — la
  plateforme ne déclenche aucun transfert automatique.
- La liste des professionnels porte sur le compte `users` de rôle `prestataire` ; un compte sans
  profil professionnel n'apparaît pas dans la fiche (404 sur `/super-admin/professionnels/{id}`).
- Le taux de commission reste **global** : pas de commission par professionnel, par catégorie,
  par abonnement ni par campagne.

## [Non publié] — Illustrations des prestations (22/11/2026)

**Demande :** « pour chaque prestation on puisse ajouter une image d'illustration de la prestation
avec un petit détails dont la description, le prix, le lieu et bien d'autres ».

### Ajouté

- **Colonne `services.image`** (migration **additive**, nullable) — chaque prestation peut porter
  une image d'illustration (résultat attendu, coiffure, soin…). Le fichier est stocké sur le
  disque `public` dans `prestataires/{id}/prestations/{prestation}`.
- **Espace prestataire — « Mes prestations »** — champ « Illustration de la prestation » avec
  aperçu local, remplacement et retrait de l'image ; vignette dans la liste des prestations
  (tableau ≥ `md`, cartes en dessous). L'envoi passe par
  `resources/js/utils/formulaire.js` : requête simple sans fichier, `POST` + `_method` avec
  fichier (contrainte PHP sur les corps multipart).
- **Nouvelle carte de prestation `KcCartePrestation`** — source unique de présentation d'une
  prestation : illustration, description, prix, lieu et durée. Utilisée sur :
  - la **fiche publique** du professionnel (`/professionnels/{id}`) ;
  - l'**aperçu privé** du professionnel ;
  - la **page d'accueil** (section « Prestations »).
- **Support applicatif `App\Support\ImageFichier`** — source unique pour la liste blanche des
  types MIME, la vérification du **type MIME réel** (signature du fichier), l'URL publique et la
  suppression d'un fichier devenu inutile. `PrestataireFiche::photoUrl()` s'appuie désormais
  dessus.
- **Nettoyage des fichiers** — l'illustration remplacée, retirée ou supprimée avec sa prestation
  est effacée du disque : le stockage public n'accumule pas de fichiers orphelins.

### Corrigé

- **Encodage de la page d'accueil** — « À domicile » y était affiché `Ã domicile` (double
  encodage UTF-8). Corrigé en supprimant le libellé en dur (il est désormais produit par la
  carte partagée).

### Vérifications

- `php artisan test` ✅ **140 tests / 760 assertions** (dont 7 nouveaux dans
  `tests/Feature/IllustrationsPrestationTest.php`).
- `php artisan migrate --force` ✅ (migration **additive** : aucune donnée existante modifiée).
- `vendor/bin/pint --test` ✅ · `npm run build` ✅.
- **Parcours navigateur** (Chrome headless via CDP, serveur de développement sur `127.0.0.1:8081`)
  ✅ : envoi du formulaire avec fichier → **`POST` `multipart/form-data`** → enregistrement ;
  fichier retrouvé sur le disque (`prestataires/9/prestations/7/…png`) et servi en **200
  `image/png`** ; illustration affichée dans « Mes prestations » (vignette), l'aperçu privé, la
  fiche publique `/professionnels/9` et la page d'accueil ; **aucune** erreur de validation.

### Limites assumées

- L'illustration est **facultative** : les prestations existantes n'en ont pas, la carte affiche
  alors une icône à la place.
- **Une seule image** par prestation (pas de galerie) : la galerie du salon (`prestataires_profiles.photos`)
  couvre déjà le besoin de plusieurs visuels.

## [Non publié] — Correctif : envois de formulaires avec fichiers (21/11/2026)

**Symptôme :** sur la fiche du salon (espace prestataire), le formulaire était refusé
systématiquement avec « Le champ nom du salon est obligatoire », « type de profession »,
« ville » et « déplacements à domicile » — alors que les champs étaient remplis.

**Cause racine :** PHP n'analyse le corps d'une requête `multipart/form-data` que pour les
requêtes **POST**. Inertia envoyait la fiche du salon en **PATCH multipart** (à cause de
`forceFormData: true`) : les champs arrivaient **vides** au serveur, et la validation
signalait « obligatoire » sur tous les champs obligatoires. Le message ne correspondait donc
ni à la saisie, ni à la règle réellement en cause.

> Ce défaut touchait **tous** les formulaires contenant un fichier : la fiche du salon
> (photo de couverture, galerie) et la fiche employé (photo). Il n'a pas été détecté par les
> tests : le client de test Laravel place les paramètres dans la requête sans passer par
> l'analyse multipart de PHP.

### Corrigé

- **Nouveau helper front `resources/js/utils/formulaire.js`** (`soumettreFormulaire`) :
  - **sans fichier** : envoi classique (`PATCH` + `application/x-www-form-urlencoded` ou
    `application/json`) — corps léger, requête minimale ;
  - **avec fichier** : envoi en `POST` avec le champ `_method` (method spoofing Laravel),
    seul format que PHP analyse. La méthode réelle est respectée par le serveur.
  - Le champ `_method` transite par `transform()` d'Inertia : `useForm()` n'envoie que les
    champs déclarés à la création du formulaire.
- **Fiche du salon** (`Prestataire/Profile.vue`) et **fiche employé** (`Prestataire/Employes.vue`)
  utilisent ce helper : le multipart n'est envoyé que lorsqu'un fichier est réellement
  sélectionné.
- **Vérification côté client** des champs obligatoires de la fiche du salon : la saisie est
  contrôlée avant l'envoi (message d'erreur sous chaque champ et résumé en tête de page),
  sans aller-retour inutile. Le serveur reste la seule autorité et revalide tout.
- **Garde-fou serveur `VerifierEnvoiMultipart`** (middleware global) : un envoi multipart
  transporté par `PUT`/`PATCH`/`DELETE` est désormais **refusé avec un message explicite**
  (405) au lieu de produire une erreur de validation trompeuse. Le message indique la forme
  attendue (`POST` + `_method`).
- **Règle de validation `accepte_domicile`** : `required|boolean` → `sometimes|boolean`, et
  lecture par `$request->boolean()`. Une case à cocher **non cochée** n'est plus une erreur
  (elle est simplement absente de la charge utile).

### Vérifications

- `php artisan test` ✅ **133 tests / 715 assertions** (dont 5 nouveaux dans
  `tests/Feature/EnvoiMultipartTest.php`).
- `npm run build` ✅ · `vendor/bin/pint --test` ✅.
- **Navigateur (Chrome headless, protocole DevTools, serveur Apache `localhost:8080`)** :
  - saisie complète **sans** fichier → `PATCH /prestataire/profil` (`application/json`) →
    **200**, fiche enregistrée ;
  - saisie complète **avec** photo → `POST /prestataire/profil`
    (`multipart/form-data`) → **200**, photo enregistrée sur le disque
    (`prestataires/9/couverture/…`) et affichée dans la page ;
  - **aucune** erreur de validation à l'écran.
- Reproduction HTTP directe (`curl`) : `PATCH` multipart → **405** + message explicite ;
  `POST` + `_method=PATCH` → **302** (enregistrement) ; `PATCH` urlencoded → **302**.

### Limites assumées

- La correction est **côté client** : un client tiers (application mobile, script) qui
  enverrait un `PATCH` multipart verrait le garde-fou le refuser (405). C'est volontaire : mieux
  vaut un refus explicite qu'une perte silencieuse de données. PHP 8.4+ (`request_parse_body()`)
  lèverait la contrainte côté serveur, sans que l'application en dépende.

## [Non publié] — Chantier 4, vague 1b : employés du salon (21/11/2026)

Deuxième vague du **chantier 4** (complétion métier) : les **employés du salon** (spec §8), le
**choix de l'employé** dans le parcours de réservation (spec §13) et l'**espace de connexion
employé** (spec §18). **128 tests / 697 assertions verts**, `npm run build` vérifié,
`vendor/bin/pint --test` propre. Migrations **additives** (`employees`, `employee_services`,
`commandes.employee_id`) : aucune donnée existante n'est supprimée ni modifiée, aucune commande
destructive.

### Ajouté

- **Tables `employees` et `employee_services`** (migration
  `2026_11_21_090000_create_employees_table.php`) et **colonne `commandes.employee_id`**
  (`nullOnDelete`). Détail du schéma : `docs/DATABASE.md` §1.
- **Modèle `App\Models\Employee`** (statut `actif`/`inactif`, relations `prestataire()`, `user()`,
  `services()`, `commandes()`) et **factory** `EmployeeFactory`.
- **Policy `App\Policies\EmployeePolicy`** : une fiche d'employé n'appartient qu'au salon qui
  l'emploie.
- **Contrôleur `App\Http\Controllers\EmployeController`** (espace professionnel) : `index()`,
  `store()`, `update()`, `destroy()` — nom, poste, téléphone, photo, statut et prestations
  autorisées ; création facultative du compte de connexion de rôle `employe`.
- **Quatre routes** dans l'espace `prestataire` : `GET /prestataire/employes`,
  `POST /prestataire/employes`, `PATCH /prestataire/employes/{employe}`,
  `DELETE /prestataire/employes/{employe}`.
- **Page « Mes employés »** `resources/js/Pages/Prestataire/Employes.vue` (formulaire de création
  et de modification, cases à cocher des prestations autorisées, version tableau ≥ `md` et version
  carte en dessous, suppression en deux temps) et entrée de navigation « Employés » dans l'espace
  professionnel.
- **Étape « Employé »** dans le parcours de réservation (`Client/Reservation.vue`) : le `KcStepper`
  devient adaptatif (l'étape n'apparaît que si le salon propose des employés autorisés pour la
  prestation choisie) et le total estimé affiche le collaborateur retenu.
- **Contrôleur `App\Http\Controllers\EmployeDashboardController`** (espace employé) : `index()`
  (agenda du jour et des sept jours à venir, prestations récentes), `commandes()` (historique) et
  `updateCommande()` (statut de la réservation).
- **Trois routes** dans le nouvel espace `employe` : `GET /employe/dashboard`,
  `GET /employe.commandes`, `PATCH /employe/commandes/{commande}`.
- **Pages `Employe/Dashboard.vue` et `Employe/Commandes.vue`** : agenda, compteurs, actions de
  statut (confirmer / terminer / absence) et vue tableau/carte.
- **Cinquième rôle `employe`** : ajouté à `User::ROLES`, à la contrainte MySQL
  `chk_users_role` (migration `2026_11_21_090100_add_employe_role_to_users_table.php`), à la
  redirection de connexion, à la redirection `/dashboard`, au libellé et au badge de rôle
  (`resources/js/utils/role.js`) et à la navigation de l'espace employé.
- **`tests/Feature/EmployesTest.php`** : 23 cas (création d'un employé, prestations autorisées,
  création du compte de connexion, e-mail déjà utilisé, suppression protégée par l'historique,
  isolation entre salons, 403 des clients, proposition des employés actifs, réservation avec
  employé, refus d'un employé étranger / non autorisé / inactif, capacité en parallèle, agenda et
  statuts de l'espace employé, redirection après connexion).

### Modifié

- **Modèle de capacité de la journée** (`ReservationPlanning`) : la capacité du salon vaut
  désormais `capacité d'un employé × nombre d'employés actifs`, ce qui permet de servir plusieurs
  clients **en parallèle** ; parallèlement, l'agenda d'un employé ne peut pas dépasser la capacité
  d'une seule personne. Un salon sans employé conserve le comportement historique.
- **`ReservationBooking::reserver()`** accepte une option `employee_id` et l'écrit sur la commande.
- **`ClientDashboardController`** : `createReservation()` expose les employés actifs du salon et
  leurs prestations autorisées ; `storeReservation()` valide côté serveur l'appartenance de
  l'employé au salon, son statut actif et son autorisation sur la prestation.
- **`CommandePolicy`** : `view` accepte l'employé assigné ; nouvelle méthode `updateStatut` réservée
  à l'employé assigné (`confirmee`, `terminee`, `no_show` — le refus et l'annulation restent des
  décisions du professionnel ou du client).
- **`Commande`** : `employee_id` ajouté aux colonnes remplissables et relation `employee()`.
- **`User`** : `employes()` et `ficheEmploye()`.

### Règles de sécurité

- La fiche d'un employé n'est modifiable que par le salon qui l'emploie (**404** sur une fiche
  étrangère) ; un client reçoit un **403** sur l'espace employé.
- L'employé ne voit et ne modifie que les réservations qui lui sont **confiées** ; une transition
  non autorisée renvoie un **409**, comme pour le professionnel.
- La photo d'un employé est contrôlée par son **type MIME réel** (JPEG, PNG, WebP), pas par sa
  seule extension.
- Aucun mot de passe n'est généré, affiché ni journalisé : le professionnel fixe lui-même le
  mot de passe initial du compte qu'il crée pour son collaborateur. L'adresse e-mail du compte
  reste privée.

### Limites assumées

- Le planning **par employé** (horaires et jours disponibles propres à chaque collaborateur) n'est
  pas implémenté : l'employé travaille dans les horaires du salon (la spec §8 le prévoit).
- La suppression d'un employé qui a déjà des réservations est refusée : le salon le passe en
  `inactif`, ce qui préserve l'historique.
- Pas de RBAC granulaire : `employe` reste un rôle unique, pas un ensemble de permissions.

## [Non publié] — Chantier 4, vague 1a : favoris du client (19/11/2026)

Première vague du **chantier 4** (complétion métier) : les **favoris du client** (spec §33).
**105 tests / 586 assertions verts**, `npm run build` vérifié, `vendor/bin/pint --test` propre.
Migration **additive** (`favorites`) : aucune donnée existante n'est supprimée ni modifiée, aucune
commande destructive.

### Ajouté

- **Table `favorites`** (migration `2026_11_18_120000_create_favorites_table.php`) : `user_id`,
  `prestataire_id`, timestamps, **index unique `(user_id, prestataire_id)`** et index
  `(prestataire_id)`. Suppression en cascade si le client ou le professionnel est supprimé.
- **Modèle `App\Models\Favorite`** et relations `User::favoris()` / `User::favorisRecus()`.
- **Contrôleur `App\Http\Controllers\FavorisController`** : `index()` (liste paginée de 12),
  `store()` (ajout idempotent) et `destroy()` (retrait).
- **Trois routes** dans l'espace `client` : `GET /client/favoris`, `POST /client/favoris/{prestataire}`
  (`throttle:20,1`) et `DELETE /client/favoris/{prestataire}`.
- **Bouton cœur** sur la fiche publique du professionnel (`Client/PrestataireProfil.vue`), alimenté
  par le nouvel indicateur `est_favori` renvoyé par `ClientDashboardController::showPrestataire()`.
- **Page « Mes favoris »** `resources/js/Pages/Client/Favoris.vue` (photo, note moyenne, adresse,
  bouton « Retirer », état vide `KcEmptyState`, pagination `KcPagination`) et entrée de navigation
  « Mes favoris » dans la barre client.
- **`tests/Feature/FavorisTest.php`** : 10 cas (ajout, idempotence, retrait, isolation entre
  clients, rejet des non-professionnels et des professionnels non validés, redirection des
  visiteurs, 403 des professionnels, contenu de la page Inertia, bascule `est_favori`).

### Corrigé

- **Erreurs HTTP 500 intermittentes sous Apache** (« No application encryption key has been
  specified ») : Laravel chargeait le fichier `.env` dans l'**environnement du processus**
  (`putenv`). Sous Apache en mode `mpm_winnt` (XAMPP sous Windows), les threads partagent cet
  environnement : `APP_KEY` pouvait être recopiée **tronquée** dans `$_SERVER` pendant que
  l'autre thread réécrivait le bloc d'environnement. Comme phpdotenv **n'écrit jamais par-dessus
  une variable déjà définie**, la valeur tronquée était conservée et la requête échouait. La
  correction désactive `putenv` dans `bootstrap/app.php` (`Env::disablePutenv()`) : les valeurs
  restent propres à chaque requête et ne sont plus exposées dans l'environnement du processus.
  Vérifié sous charge (**100 requêtes simultanées**) : **3 échecs avant, 0 après**.

### Vérifié

- **Parcours navigateur complet** (Chrome headless, protocole DevTools, 20/11/2026) : connexion
  → `/client/dashboard` ; fiche publique `/professionnels/4` (bouton cœur `aria-pressed="false"`,
  « Ajouter aux favoris ») → clic → `aria-pressed="true"` (« Retirer des favoris ») → rechargement
  de la fiche : **l'état serveur est conservé** → page « Mes favoris » affichant la carte du
  professionnel (Herman junior, Douala, 5,0, 1 avis, « Ajouté le 2026-11-20 », bouton
  « Retirer »). **Aucune erreur JavaScript** dans la console. Captures d'écran :
  `storage/app/favoris-fiche.png`, `storage/app/favoris-liste.png`.
- **Chaîne HTTP relevée** : `POST /client/favoris/4` → **302** (`Location: /professionnels/4`) →
  `GET /professionnels/4` → **200** (`application/json`, page Inertia). C'est le **flux normal**
  d'Inertia : `axios` suit la redirection et réapplique la page côté client — ce n'est pas une
  erreur.
- **Temps de réponse** : avec l'OPcache activé pour le serveur de vérification, **16–83 ms**
  (au lieu de ~5 s sans OPcache — l'extension est désactivée dans le `php.ini` de XAMPP, hors
  dépôt).

### Règles de sécurité

- Seuls les **professionnels validés** (`role = prestataire` et `statut_validation = valide`) peuvent
  être mis en favori ; toute autre cible renvoie un **404** (le compte ne doit pas être deviné).
- Un visiteur est renvoyé vers la connexion, un professionnel reçoit un **403**.
- Le retrait est limité aux favoris du client connecté (isolation vérifiée par test).

## [Non publié] — Ménage, formatage et corrections front (18/11/2026)

Quatrième intervention : fin du chantier 3 (items 3.7, 3.8, 3.15), items 5.3 et 5.4 du plan, et
correction de la page d'accueil blanche. **95 tests / 528 assertions verts**, `npm run build`
vérifié, `vendor/bin/pint --test` propre. Aucune donnée supprimée, aucune commande destructive,
aucune route retirée.

### Corrigé

- **Page d'accueil blanche** (`498e9be`) : le serveur de développement Vite écoutait sur l'adresse
  IPv6 `[::1]`, et les navigateurs **rejettent** une adresse IPv6 littérale comme source de CSP :
  les scripts étaient donc bloqués et la page remained vide. `vite.config.js` force désormais
  `server.host = '127.0.0.1'`, et `SecurityHeaders` déduit les origines autorisées du fichier
  `public/hot` en écartant toute origine non conforme. Test de non-régression ajouté
  (`SecurityHardeningTest::test_the_csp_allows_the_vite_development_server`).
- **Encodage de `resources/js/Pages/Home.vue`** : la apostrophe de « Ce qu'en disent » était
  doublement encodée (`C3 A2 C2 80 C2 99`) et s'affichait de travers.
- **Page d'accueil et pages publiques vérifiées** en Chrome headless : rendu complet, aucune
  violation de CSP dans la console.

### Supprimé (code mort, accord explicite du responsable)

- **12 composants Breeze** jamais importés : `ApplicationLogo`, `Checkbox`, `DangerButton`,
  `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `NavLink`, `PrimaryButton`,
  `ResponsiveNavLink`, `SecondaryButton`, `TextInput`.
- **2 pages mortes** : `resources/js/Pages/Welcome.vue` (marketing Laravel) et
  `resources/js/Pages/Dashboard.vue` — aucune route ne les cible.
- **La dépendance morte `@tailwindcss/vite`** (item 3.15 / 5.3) : elle embarquait une **seconde
  copie de Tailwind v4** dans `node_modules`. Le projet n'utilise que la v3. Build CSS revérifié.

### Conservé (suppression annulée après vérification)

- `resources/js/Components/Modal.vue` et les 3 partials de `resources/js/Pages/Profile/Partials/`
  : ils **sont** importés (`Profile/Edit.vue` → `DeleteUserForm.vue` → `Modal.vue`). Leur suppression
  avait cassé le build Vite et a été annulée.
  *(situation résolue depuis : les 3 partials sont conservés et utilisés ; `Modal.vue` n'était plus
  importé nulle part et a été supprimé le 25/11/2026.)*

### Modifié

- **`resources/views/app.blade.php`** (item 3.8) : `@vite(['resources/js/app.js'])` seul. La
  déclaration de la page courante comme entrée Vite supplémentaire est retirée — la résolution se
  fait par `import.meta.glob('./Pages/**/*.vue')`.
- **Formatage Laravel Pint** (item 5.4) : 70 fichiers remis aux normes (`vendor/bin/pint --test`
  ne signale plus rien). Les modifications sont **purement cosmétiques** (imports ordonnés et
  qualifiés, espaces, positions des accolades, fins de ligne en LF conformément à
  `.gitattributes`). Aucun changement de comportement.

## [Non publié] — Chantier 2 : fiabilité fonctionnelle (18/11/2026)

Chantier 2 du plan de développement (corrections 2.1 à 2.14). Les 14 points sont implémentés et
couverts par des tests : **94 tests / 524 assertions verts**. Aucune commande destructive, aucune
donnée supprimée ; les migrations du chantier sont **additives**.

### Ajouté

- **`app/Support/ReservationBooking.php`** : création et reprogrammation d'une réservation. Les
  règles (jour ouvert, place disponible, montant, commission figée) s'appliquent **de la même
  façon** à une nouvelle réservation et à une reprogrammation. Écriture en transaction, avec
  verrou sur la fiche du professionnel.
- **`app/Support/ReservationPlanning.php`** : lecture du planning — jour ouvert ou fermé, fenêtre
  d'ouverture, durée déjà occupée dans la journée.
- **`app/Support/PlanLimites.php`** : quotas applicables au professionnel d'après son offre en
  cours (seule une offre active et non échue compte).
- **`app/Console/Commands/ExpireAbonnements.php`** (`karimcut:expire-abonnements`) : passe en
  « expire » les abonnements dont la date de fin est passée. Planifiée chaque jour à 00 h 15 dans
  `routes/console.php`.
- **Deux routes client** : `PATCH /client/commandes/{commande}/annuler` et
  `PATCH /client/commandes/{commande}/reprogrammer`.
- **Migration `2026_11_18_090000_add_reservation_details_to_commandes_table.php`** :
  `commandes.service_id` (clé étrangère `services`, `nullOnDelete`), `commandes.duree_minutes` et
  `commandes.taux_commission`.
- **Migration `2026_11_18_100000_add_performance_indexes.php`** : 20 index (rôles, planning
  prestataire, historique client, conflits de créneau, listes de paiements et d'avis) dont
  **l'index unique sur `paiements.commande_id`** — une commande ne peut porter qu'un seul
  paiement.
- **Migration `2026_11_18_110000_add_check_constraints.php`** : contraintes `CHECK` sur
  `users.role`, `commandes.statut`, `paiements.statut` et `abonnements.statut` (MySQL/MariaDB ;
  SQLite ne permet pas d'ajouter une contrainte CHECK à une table existante).
- **`Commande::STATUTS`, `Commande::TRANSITIONS`** (complété), **`Commande::statutsAutorises()`**,
  **`Paiement::STATUTS` / `Paiement::STATUTS_PAYES` / `Paiement::estEncaisse()`**,
  **`Abonnement::STATUTS` / `Abonnement::estExpire()`**, **`Setting::numericFor()`**.
- **`CommandePolicy::cancel()` et `::reschedule()`** : le client ne peut agir que sur ses propres
  réservations, et seulement tant que la prestation n'a pas eu lieu.
- **`tests/Feature/ReservationReliabilityTest.php`** : 16 tests (service et durée enregistrés,
  commission figée, jour fermé refusé, journée complète refusée, annulation, reprogrammation,
  clôture par le professionnel, transitions interdites, pagination, expiration des abonnements,
  quotas de l'offre gratuite, paiement unique par commande).

### Modifié

- **`ClientDashboardController::storeReservation`** : délègue la création à
  `ReservationBooking::reserver()` (planning, capacité de la journée, montant et commission
  calculés par le serveur, taux figé sur la commande).
- **`ClientDashboardController::commandes()`** : liste paginée (10 par page), avec les actions
  « Annuler » / « Reprogrammer » et la date au format `Y-m-d`.
- **`PrestataireDashboardController::updateCommande`** : cycle de vie complet — le professionnel
  peut confirmer, refuser, annuler, marquer la prestation terminée ou le client absent ; le
  serveur reste seul juge des transitions (409 si la transition n'est pas autorisée).
- **`PrestataireDashboardController::storeService`** : quota de l'offre vérifié (5 prestations
  maximum sur l'offre gratuite).
- **`PrestataireDashboardController::index`** : le nombre de rendez-vous à venir est calculé par
  une requête dédiée (et non plus sur une collection tronquée à 5).
- **`PaiementController::store`** : la commission utilise le taux **figé sur la commande** ; un
  changement du taux global ne réécrit plus l'historique financier.
- **`PaiementController::clientIndex` / `prestataireIndex`** et **`ReviewController::index`** :
  listes paginées ; les statistiques du professionnel portent sur l'ensemble des paiements, pas
  sur la page affichée.
- **`SuperAdminDashboardController::updateCommission`** : le taux est stocké sous une forme
  numérique canonique (« 7.5 », « 5 », « 12.25 ») et relu par `Setting::numericFor()`.
- **`SuperAdminAbonnementController`** : le compteur « actifs » exclut les abonnements échus, même
  si la tâche d'expiration n'est pas encore passée.
- **`Libelle`** : « Refusée » et « Client absent » pour les nouveaux statuts.
- **Interfaces** : `Client/Commandes.vue` (annulation avec confirmation, reprogrammation par
  date), `Prestataire/Commandes.vue` (actions pilotées par la liste `actions` du serveur),
  `Client/Paiements.vue`, `Prestataire/Paiements.vue`, `Client/Avis.vue` (pagination).
- **Fabriques** : `PaiementFactory` et `CommandeFactory` alignées sur l'application (montants
  entiers, taux de commission figé).

---

## [Non publié] — Chantier 1 : sécurité et corrections de fond (18/11/2026)

Chantier 1 du plan de développement (corrections 1.1 à 1.15). Les 15 points sont implémentés et
couverts par des tests : **78 tests / 463 assertions verts**. Aucune commande destructive, aucune
donnée supprimée, aucun flux métier retiré.

### Ajouté

- **4 Policies** (`app/Policies/`) : `CommandePolicy`, `PaiementPolicy`, `MessagePolicy`,
  `ReviewPolicy` — les vérifications d'accès qui étaient faites « à la main » dans les
  contrôleurs sont désormais centralisées.
- **`app/Http/Middleware/SecurityHeaders.php`** : en-têtes `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` et politique CSP (construite
  conditionnellement : les directives en double sont ignorées par les navigateurs). HSTS n'est posé
  que sur une connexion TLS.
- **`config/inertia.php`** : configuration Inertia publiée avec `ssr.enabled => false` (le SSR
  tentait un POST vers `127.0.0.1:13714` dès qu'un bundle SSR existait).
- **`resources/views/errors/generic.blade.php`** : page d'erreur française, sans trace
  d'exécution, servie en production sur erreur non gérée.
- **`tests/Feature/SecurityHardeningTest.php`** : 13 tests dédiés au chantier 1 (statut et
  référence de paiement imposés par le serveur, whitelist du moyen de paiement, absence de
  réécriture d'un paiement, commande annulée non payable, rôle inconnu refusé, plafond des frais de
  déplacement, recomptage du montant total côté serveur, en-têtes de sécurité, limitation de débit
  à l'inscription).

### Modifié

- **`PaiementController::store`** : le navigateur ne choisit plus ni le statut, ni la référence, ni
  les montants — uniquement le moyen de paiement (whitelist serveur `Paiement::MOYENS_PAIEMENT`).
  Écriture encadrée par une transaction et un verrou de ligne sur la commande ; un paiement déjà
  enregistré n'est jamais réécrit ; une commande annulée n'est pas payable.
- **`Commande`** : ajout de `TRANSITIONS` (transitions de statut autorisées), `peutEtrePayee()` et
  `transitionAutorisee()`.
- **`RoleMiddleware`** : fail-closed — un rôle absent ou inconnu donne 403 au lieu d'un repli
  silencieux sur `client`.
- **`ClientDashboardController`** : `frais_deplacement` plafonné à 1 000 000 et `montant_total`
  recalculé côté serveur.
- **`PrestataireProfileController`** : contrôle du type MIME **réel** des images téléversées
  (JPEG, PNG ou WebP uniquement) via `getimagesize()`.
- **`PrestataireDashboardController::updateCommande`** : contrôle des transitions de statut (409 si
  la demande a déjà été traitée) et autorisations déléguées à `CommandePolicy`.
- **`MessagerieController` / `ReviewController`** : autorisations déléguées à `MessagePolicy` et
  `ReviewPolicy`.
- **`Controller`** : utilise `AuthorizesRequests` (Laravel 11+).
- **`config/database.php`** : moteur `InnoDB` forcé sur MySQL et MariaDB ; `DB_DATABASE` aligné sur
  `karim_cut_db`.
- **`EnsureAccountIsActive`** : suppression de l'introspection du schéma (1 requête MySQL par
  requête HTTP).
- **`config/session.php`** : `SESSION_ENCRYPT` et `SESSION_SECURE_COOKIE` activés en production
  (le cookie `secure` reste désactivé en développement HTTP local).
- **`bootstrap/app.php`** : `SecurityHeaders` ajouté au groupe `web` ; gestionnaire d'exceptions
  personnalisé (hors `local`, journalisation puis page générique sans trace, ou JSON si attendu).
- **`.env.example`** : variables `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `TELESCOPE_ENABLED`
  documentées ; rappel des réglages de production (`APP_ENV=production`, `APP_DEBUG=false`,
  `APP_URL=https://…`).
- **`routes/web.php` / `routes/auth.php`** : limitations de débit (inscription et connexion `5,1` ;
  réservation, avis et paiement `10,1` ; messagerie `20,1` ; abonnements `5,1`).

> ⚠️ `vendor/bin/pint --test` signale l'ensemble du code existant (~90 fichiers) : le dépôt n'a
> jamais été Pint-clean. La mise en forme en place a été conservée plutôt que de reformater tout
> le code d'un coup.

---

## [Non publié] — Notifications croisées entre l'espace client et l'espace professionnel (17-18/11/2026)

Demande du responsable : « lorsque le client effectue une réservation ou laisse un message à un
prestataire, il doit recevoir une notification, et pareillement du côté du prestataire ». Chaque
événement métier produit désormais une **notification réelle** chez l'interlocuteur, dans les deux
sens, avec un lien direct vers l'écran concerné. Aucune donnée n'a été supprimée, aucune route
supprimée, aucun flux métier modifié.

### Ajouté

- **4 notifications métier** (`app/Notifications/`) :
  - `ReservationRequestedNotification` → **professionnel** : nouvelle demande de réservation
    (client, prestation, date, lien vers ses commandes) ;
  - `ReservationStatusNotification` → **client** : réservation confirmée ou refusée par le
    professionnel (lien vers ses commandes) ;
  - `NewMessageNotification` → **interlocuteur** : nouveau message de messagerie (les deux sens
    utilisent la même classe ; extrait de 120 caractères maximum) ;
  - `PaymentRecordedNotification` → **professionnel** : paiement enregistré sur une commande
    (lien vers ses paiements).
- **`KcNotification`** (`app/Notifications/KcNotification.php`) : classe de base commune —
  canal `database`, format normalisé `title` / `message` / `type` / `url` / `sent_at`.
- **`App\Support\NotificationFeed`** (`app/Support/NotificationFeed.php`) : source unique de mise en
  forme et de tri des notifications, partagée par la prop Inertia `notificationsSummary` et par la
  page « Centre de notifications ».
- **Liens « Voir »** : chaque notification porte une URL (`url`) ; le titre devient cliquable dans
  la cloche, et un bouton « Voir » apparaît sur la page du centre de notifications.
- **`tests/Feature/BidirectionalNotificationsTest.php`** : 8 tests couvrant la réservation, la
  décision du professionnel, les messages dans les deux sens, le paiement (notifié une seule fois),
  le compteur de la cloche et la page de notifications.

### Modifié

- **`ClientDashboardController::storeReservation`** : notifie le professionnel à la création de la
  commande.
- **`PrestataireDashboardController::updateCommande`** : notifie le client de la confirmation ou du
  refus de la demande.
- **`MessagerieController::store`** : notifie l'interlocuteur (client ou professionnel) ; l'auteur
  n'est pas notifié de son propre message.
- **`PaiementController::store`** : notifie le professionnel lors de l'enregistrement d'un
  paiement — une seule fois (`$paiement->wasRecentlyCreated`), pas à chaque réécriture.
- **`HandleInertiaRequests`** et **`NotificationController`** : la mise en forme des notifications
  est désormais déléguée à `NotificationFeed` (plus de duplication de logique).
- **`NewReviewNotification`** et **`PrestataireValidationNotification`** : étendent `KcNotification`
  et bénéficient du même format de charge utile.

### Corrigé

- **Ordre d'affichage des notifications** : la colonne `created_at` de la table `notifications` est
  à la seconde ; deux notifications créées dans la même seconde étaient rendues dans un ordre
  arbitraire par la base (la cloche pouvait afficher la plus ancienne en premier). La charge utile
  porte désormais un marqueur `sent_at` à la micro-seconde et le tri est fait en PHP.

### Vérifications

- `php artisan test` : ✅ **65 tests / 413 assertions — tous verts** (57 / 317 avant cette
  intervention, + 8 nouveaux tests).
- Lecture seule sur la base de développement (MySQL) : ✅ 2 notifications existantes lues et
  ordonnées correctement par `NotificationFeed` (aucune écriture, aucune suppression).
- `npm run build` : ✅ build Vite réussi (2 min 41 s), **37/37 pages** présentes dans le manifeste.

---

## [Non publié] — Barre supérieure : navigation en haut, notifications et profil en haut à droite (17/11/2026)

Demande du responsable : « la navigation et les notifications doivent être en haut, et le profil en
haut à droite ». La barre latérale a été remplacée par une **barre supérieure** ; la cloche de
notifications et le menu profil occupent désormais le **coin supérieur droit**, sur toutes les
tailles d'écran. Aucune route n'a été supprimée, aucune donnée n'a été supprimée.

### Ajouté

- **`KcNotificationBell`** (`resources/js/Components/`) : cloche avec compteur de non-lus, panneau
  déroulant listant les dernières notifications réelles, marquage « lu » en un clic, lien « Tout
  voir », état vide dédié.
- **`KcUserMenu`** (`resources/js/Components/`) : avatar cliquable → identité, e-mail, badge de rôle,
  liens « Mon espace », « Mon profil » et « Déconnexion ».
- **`resources/js/utils/role.js`** : libellés de rôle, badges et routes de départ centralisés
  (`roleLabel()`, `roleBadge()`, `roleHomeRoute()`).
- **Prop partagée `notificationsSummary`** (`HandleInertiaRequests`) : compteur de non-lus + 5
  dernières notifications, calculés depuis la table `notifications`. Pour tous les rôles ; à zéro
  pour les visiteurs.
- **Routes `notifications.index` et `notifications.read`** : le centre de notifications et le
  marquage « lu » sont accessibles à **tous les rôles connectés** (les routes `client.notifications`
  et `client.notifications.read` restent enregistrées et fonctionnelles).
- **`KcDrawer` accepte `hide-from`** (`lg` par défaut, `xl` ou `none`) : le panneau latéral peut
  masquer la navigation jusqu'à `xl` sans dupliquer le composant.
- **`tests/Feature/TopBarNotificationsTest.php`** : 5 tests couvrant la prop partagée, le compteur,
  le marquage « lu », l'accès par rôle et le refus d'accès à un visiteur.

### Modifié

- **`AuthenticatedLayout`** : barre latérale supprimée au profit d'une barre supérieure — logo à
  gauche, navigation horizontale à partir de `xl`, cloche et menu profil en haut à droite. En
  dessous de `xl`, la navigation passe dans le `KcDrawer` (`hide-from="xl"`). Le profil et la
  déconnexion ne sont plus dupliqués en pied de barre latérale.
- **`PublicLayout`** : la cloche et le menu profil apparaissent également dans l'en-tête du site
  public pour les visiteurs connectés.
- **Page `Client/Notifications.vue` → `Notifications/Index.vue`** : la page n'est plus propre à
  l'espace client — libellé d'espace, bouton « Retour » et état vide suivent le rôle de
  l'utilisateur. Les liens du dashboard client pointent sur `notifications.index`.
- **`NotificationController`** : rend désormais `Notifications/Index` (les deux routes, client et
  générique, rendent la même page).

### Vérifications

- `npm run build` : ✅ build Vite réussi (1 min 27 s), **37/37 pages** présentes dans le manifeste.
- `php artisan test` : ✅ **57 tests / 317 assertions — tous verts** (52 tests / 257 assertions
  avant cette intervention, + 5 nouveaux tests).
- `php artisan route:list --name=notifications` : ✅ 4 routes (`client.notifications`,
  `client.notifications.read`, `notifications.index`, `notifications.read`).

---

## [Non publié] — Refonte UI/UX complète et Design System v2 (17/11/2026)

Refonte intégrale de l'interface publique et des quatre espaces authentifiés, sur un **Design
System explicite** (tokens Tailwind + composants `Kc*`). Aucune fonctionnalité métier n'a été
supprimée, aucune route modifiée, aucune donnée supprimée.

### Ajouté — Design System v2

- **Tokens Tailwind** (`tailwind.config.js`) : palette `kc-cream` / `kc-ink` / `kc-rose` / `kc-amber`
  / `kc-sand` / `kc-plum`, typographie `font-display` (Fraunces) + `font-sans` (Figtree), ombres
  (`xs` → `premium`), rayons (`4xl`), durées d'animation (`fast` / `base` / `slow`), easings
  (`brand`, `out`), `tracking-eyebrow` / `tracking-label`, `text-2xs`, z-index nommés
  (`nav`, `dropdown`, `modal`, `toast`) et 6 keyframes d'animation.
- **Utilitaires CSS** (`resources/css/app.css`) : `.kc-link`, `.kc-eyebrow`, `.kc-label`,
  `.kc-skeleton`, `.kc-skip-link`, plus une règle globale `prefers-reduced-motion`.
- **27 composants** dans `resources/js/Components/` :
  `KcAlert`, `KcAvatar`, `KcBadge`, `KcBreadcrumb`, `KcButton`, `KcCard`, `KcCheckbox`, `KcDrawer`,
  `KcEmptyState`, `KcField`, `KcInput`, `KcLogo`, `KcPageHeader`, `KcPagination`, `KcProgress`,
  `KcRating`, `KcSelect`, `KcSkeleton`, `KcStat`, `KcStepper`, `KcSwitch`, `KcTable`, `KcTabs`,
  `KcTextarea`, `KcToast`, `KcToaster`, `KcValidationErrors`.
- **Support applicatif** : `App\Support\Libelle` (libellés français centralisés),
  `App\Support\NoteAvis` (notes moyennes réelles), `App\Support\PrestataireFiche` (fiche publique).
- **Utilitaires front partagés** : `resources/js/utils/toaster.js` (file d'attente de
  notifications, `pushToast()`) et `resources/js/utils/note.js` (normalisation des notes).

### Corrigé — données de démonstration supprimées

Les valeurs inventées ont été retirées et remplacées par des agrégats réels :

| Avant (codé en dur) | Après |
| --- | --- |
| Accueil : « 147 prestataires », « 2 440 000 FCFA », témoignages fictifs | `HomeController` : statistiques, catégories, villes, professionnels et témoignages calculés depuis la base |
| Recherche : note « 4,9 » | `NoteAvis::parPrestataires()` : moyenne et nombre d'avis réels |
| Dashboard admin : 147 / 640 / 2 440 000 FCFA | agrégats réels via `Libelle` |
| Dashboard super admin : dates et moyens de paiement en clair | `Libelle::dateHeure()` / `Libelle::moyenPaiement()` |
| Dashboard client : « 08 prestataires favoris » | `PrestataireFiche` (note + avis réels) |
| Profil public : pas de note ni d'avis | note moyenne et 10 derniers avis réels |
| `routes/web.php` : fuite de `laravelVersion` / `phpVersion` sur l'accueil | closure remplacée par `HomeController` |

- Les **pages de paiement** (client et prestataire) ne contiennent plus de lignes de démonstration.
- Les plans d'abonnement sont nommés en français : « Découverte », « Essentiel », « Pro », « Premium »
  (`config/abonnements.php`).

### Corrigé — notifications et accessibilité

- **Notifications unifiées** : `KcToaster` est monté une seule fois dans `AuthenticatedLayout`,
  `PublicLayout` et `GuestLayout`. Les ~16 bandeaux flash dupliqués (constante `flashError` /
  `flashSuccess` + bloc `KcAlert` par page) ont été supprimés — les erreurs serveur ne sont plus
  perdues.
- **Navigation mobile** refaite : l'ancienne liste déroulante Breeze est remplacée par un `KcDrawer`
  latéral (fermeture par `Échap`, verrouillage du défilement, retour du focus), avec la navigation,
  le profil, le badge de rôle et la déconnexion.
- **Entrée « Notifications »** ajoutée à la navigation client (elle manquait).
- Lien « Voir le profil public » du prestataire : bascule correctement vers l'aperçu privé lorsque la
  fiche n'est pas encore validée (auparavant : lien 404).
- Tables larges : version `KcTable` à partir de `md` **et** version **carte** en dessous — le mobile
  n'est plus une table compressée.
- Actions irréversibles (refuser, valider, supprimer, désactiver) : **confirmation explicite** en
  page, plus aucun `window.confirm`.
- `role="log"` et `aria-live="polite"` sur la liste des messages de la messagerie.
- **Erreurs de validation 422 visibles partout** : nouveau composant `KcValidationErrors`, monté
  dans `AuthenticatedLayout` et `PublicLayout`, qui récapitule les erreurs renvoyées par le serveur.
  Les `onError` des mutations (`SuperAdmin/{Dashboard,Utilisateurs,Abonnements}`,
  `Prestataire/{Commandes,Services}`, `Messagerie/Show`) déclenchent en plus un toast contextualisé.
- **Polling de la messagerie** : le rafraîchissement automatique (8 s) est suspendu si l'onglet est
  masqué ou si l'utilisateur est en train de saisir — le message en cours de rédaction n'est plus
  effacé par un rechargement.
- **Bouton d'envoi de la messagerie** : état de chargement visible (spinner) au lieu d'un bouton
  simplement désactivé.

### Corrigé — internationalisation

- Dossier **`lang/fr/`** créé (`validation`, `auth`, `passwords`, `pagination`) : les messages de
  validation serveur s'affichent en français au lieu de l'anglais.
- Aucun mot anglais résiduel dans l'interface (hors noms de marque et noms de plans).
- **Devise** : `resources/js/utils/currency.js` produit désormais le même rendu que
  `App\Support\CurrencyFormatter` (séparateur de milliers = espace ordinaire, et non l'espace fine
  insécable U+202F de `Intl.NumberFormat('fr-CM')`). Rendu vérifié identique des deux côtés sur
  `0`, `1 234`, `1 234 567`, `999 999 999` et `501`.
- **Notes** : un seul utilitaire (`resources/js/utils/note.js`) remplace 7 implémentations locales
  divergentes — dont une qui renvoyait `0` au lieu de `null` pour une note vide. L'affichage est
  désormais à la française (« 4,9 ») et non plus au format anglo-saxon (« 4.9 »).

### Corrigé — accessibilité et contraste

- Étoiles de notation : `fill-amber-500 text-amber-600` (le trait est désormais à 3,3:1 sur fond
  blanc, contre 1,9:1 auparavant).
- `aria-label` sur les boutons icônes seuls, `aria-current="page"` sur la navigation active,
  `aria-expanded` / `aria-controls` sur le menu mobile, `role="log"` + `aria-live` sur la
  messagerie.

### Vérifications

- Compilation SFC : **80/80 fichiers `.vue` compilent**, 0 erreur.
- `npm run build` : build Vite complet réussi (4 min 51 s), manifeste contenant une entrée par page.
- `php artisan test` : **52 tests / 257 assertions — tous verts**.
- Recherche dans `resources/js` : `props.csrf` = 0 occurrence, `v-html` = 0 occurrence,
  `window.confirm` = 0 occurrence.

---

## [Non publié] — Chantier 0 : restauration de l'application (16/11/2026)

L'application ne démarrait plus : 5 migrations et 4 modèles Eloquent étaient des fichiers vides
(0 octet). Tous les fichiers ont été reconstitués à partir du **schéma MySQL réel** de la base de
développement, relevé en lecture seule.

### Restauré

- **5 migrations** écrites : `users` (rôle + coordonnées), `prestataires_profiles`, `services`,
  `commandes`, `settings` — chacune recréant exactement le schéma en place (types, index, clés
  étrangères, valeurs par défaut).
- **4 modèles** écrits : `Commande`, `Service`, `PrestataireProfile`, `Setting` (champs
  assignables, casts, relations).
- **Modèle `User` complété** : `$fillable` (`role`, `phone`, `adresse`), cast `actif`, 7 relations
  (`prestataireProfile`, `services`, `commandesClient`, `commandesPrestataire`, `paiementsRecus`,
  `abonnements`, `disponibilites`).

### Corrections de fond associées

- **`MustVerifyEmail` rétabli** sur `User` : le contrat était commenté, donc le middleware
  `verified` laissait passer tout le monde et la vérification d'email de la spec §17 n'était jamais
  appliquée. `ProfileController` testait déjà `instanceof MustVerifyEmail` : le code attendait ce
  contrat.
- **Valeurs par défaut du modèle alignées sur la base** (`$attributes` : `role` = `client`,
  `actif` = `true`). Sans cela, `EnsureAccountIsActive` estimait inactif un compte dont l'attribut
  n'était pas encore chargé en mémoire (comptes créés puis utilisés dans la même requête).
- **Rôle enfin enregistré à l'inscription** : `role` était absent du `$fillable`, ce qui empêchait
  la création du `PrestataireProfile` (bug en chaîne) — un prestataire inscrit était invisible dans
  la recherche.

### Tests

- **47 tests / 230 assertions — tous verts** (12 s ; 280 s et 45 échecs avant le chantier).
- 2 tests Breeze obsolètes adaptés au comportement réel de l'application (`AuthenticationTest`,
  `RegistrationTest`) : ils attendaient le stock Breeze et étaient **déjà en échec avant la
  troncature** ; le comportement attendu est lui-même vérifié par `MarketplaceUserFlowsTest`.

### Base de données

- **Aucune commande destructrice.** Les 19 migrations restent enregistrées comme appliquées sur
  `karim_cut_db` (`migrate:status` → 19 « Ran ») : les migrations reconstituées ne rejouent rien.
- Données de développement intactes (contrôle par agrégats après restauration).

---

## [Non publié] — Audit et documentation (16/11/2026)

### Analyse

- Audit complet du code existant (backend Laravel 12, base de données, frontend Inertia/Vue).
- Constat : **5 migrations et 4 modèles Eloquent sont des fichiers vides (0 octet)** ; l'application
  ne démarre pas (erreur fatale sur toute requête métier) et 45 tests sur 47 échouent.
- Le schéma de référence a été reconstitué depuis le schéma réel de la base MySQL de développement,
  sans aucune commande destructrice.

### Documentation

- Création du dossier `docs/` : `ARCHITECTURE.md`, `DATABASE.md`, `FEATURES.md`, `SECURITY.md`,
  `INSTALLATION.md`, `DEVELOPMENT_PLAN.md`, `PROGRESS.md`, `CHANGELOG.md`.
- Réécriture du `README.md` racine (le contenu était celui du squelette Laravel par défaut).
- 2ᵉ passe backend intégrée à la documentation :
  - `SECURITY.md` — nouvelles sections 2.4 à 2.10 (middleware fail-open, `MustVerifyEmail`
    inopérant, profil prestataire jamais créé, dépendance au schéma, session, rate limiting,
    en-têtes de sécurité) et §3 (paiements) réécrit ; table de priorités portée à 19 lignes.
  - `FEATURES.md` — réservation (absence de détection de conflit, planning jamais lu, pas de
    choix d'heure, cycle de statuts rompu, absence d'annulation/reprogrammation client), paiements
    (statut piloté par le client, réécriture d'un paiement existant, écrasement du statut de la
    commande), abonnements (absence d'expiration automatique), compteurs plafonnés.
  - `DEVELOPMENT_PLAN.md` — chantiers 1 et 2 détaillés (15 et 14 correctifs) et ordre
    d'enchaînement imposé (rôle → email → paiement → middleware → Policies → throttle).
  - `PROGRESS.md` — tableau des 12 constats de la 2ᵉ passe backend, fichiers modifiés, tests.

### Outillage

- Initialisation du **dépôt Git** (autorisation du responsable, 16/11/2026) : branche `main`,
  commit initial `7ef918c` — 203 fichiers, 27 913 lignes. L'état de l'application est ainsi
  sauvegardé avant toute modification. `.env` n'est pas versionné (`.gitignore`) ; seuls
  `.env.example`, `vendor/` et `node_modules/` sont exclus.
- Identité Git locale configurée sur ce dépôt : `fredericsteve13@gmail.com` (nom d'affichage
  `Frederic Steve`, modifiable via `git config user.name` / `user.email`).
- Contrôle avant commit : aucun `.env`, clé, `vendor/` ou `node_modules/` inclus (`.env` est ignoré
  par `.gitignore` ; seuls `.env.example` et les fichiers de projet sont versionnés).
- Aucun dépôt distant n'a été créé : la synchronisation vers GitHub/GitLab reste à faire.

### Aucune modification de code

À ce stade d'audit, aucun fichier applicatif n'a été modifié : la phase est documentaire
uniquement. Les corrections sont listées dans `docs/DEVELOPMENT_PLAN.md` et attendent la
validation du responsable.

## Historique antérieur (reconstitué d'après les dates des fichiers)

Les entrées antérieures ne sont pas documentées (absence de dépôt Git). Éléments reconstitués :

- **07/10/2026** — Mise en place du squelette Laravel 12 + Breeze + Inertia 2 + Vue 3 + Tailwind 3,
  Telescope. Création des migrations `users` (rôles), `prestataires_profiles`, `services`, `commandes`,
  `settings`, `reviews`, `notifications`, `paiements`.
- **07/10/2026** — Espaces client / prestataire / admin / super-admin, recherche de professionnels,
  réservation, gestion des commandes, avis, messagerie, notifications, abonnements, commission.
- **08/10/2026** — Ajout des disponibilités, de la messagerie, du profil salon (identité, localisation,
  galerie photo), des statuts de compte, des champs lieu de prestation et adresse de rendez-vous.
- **15/10 et 09/11/2026** — **Troncature de 5 migrations et de 4 modèles** (fichiers passés à 0 octet).
  Cause inconnue ; aucune sauvegarde ni dépôt Git n'existe pour restaurer ces fichiers.
