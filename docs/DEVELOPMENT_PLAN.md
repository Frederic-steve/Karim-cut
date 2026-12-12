# Plan de développement — KARIM-CUT

> Plan établi le 16/11/2026 à l'issue de l'audit. Les chantiers sont ordonnés par dépendance :
> rien ne peut être validé avant que le chantier 0 soit terminé.

---

## Chantier 0 — Restaurer l'application (BLOQUANT) — ✅ TERMINÉ le 16/11/2026

**Pourquoi :** l'application ne démarrait pas. 4 modèles Eloquent et 5 migrations étaient des
fichiers vides (0 octet). Toute requête métier levait `Error: Class "App\Models\Commande" not found`,
et 45 tests sur 47 échouaient.

**Résultat :** 9 fichiers reconstitués, `User` complété, `MustVerifyEmail` rétabli,
**47 tests / 230 assertions verts** (12 s). Aucune commande destructive, aucune donnée modifiée.

### 0.1 Reconstituer les 5 migrations (à partir du schéma MySQL réel, déjà relevé)

| Fichier | Contenu à écrire |
| --- | --- |
| `2026_10_07_160000_add_role_and_contact_fields_to_users_table.php` | `users.phone`, `users.adresse`, `users.role` (défaut `client`) |
| `2026_10_07_160100_create_prestataires_profiles_table.php` | table `prestataires_profiles` (user_id unique FK CASCADE, nom_salon, bio, photo_vitrine, accepte_domicile, statut_validation) |
| `2026_10_07_160200_create_services_table.php` | table `services` (prestataire_id FK CASCADE, nom_service, description, prix decimal(10,2), duree_minutes, type_service) |
| `2026_10_07_160300_create_commandes_table.php` | table `commandes` (client_id, prestataire_id, montant, frais_deplacement, montant_total, commission_plateforme, date_rendez_vous, statut) |
| `2026_10_07_160400_create_settings_table.php` | table `settings` (key unique, value) |

Le schéma cible exact (colonnes, types, index, clés étrangères) est consigné dans `docs/DATABASE.md`.

### 0.2 Reconstituer les 4 modèles

`Commande`, `Service`, `PrestataireProfile`, `Setting` — sur le modèle de `Review` / `Message` /
`Disponibilite` (fillable, casts, relations). Relations attendues :

- `Commande` : `client()`, `prestataire()`, `messages()`, `paiement()`, `avis()`/`review()` ✅
- `Service` : `prestataire()` ✅ — **pas de relation `commandes()`** : `commandes` ne référence pas
  la prestation (seul `nom_service` est recopié en texte) ; une relation par clé étrangère serait
  fausse. Relation à créer au chantier 2 avec `service_id`.
- `PrestataireProfile` : `user()`, `services()`, `photos` en cast `array` ✅
- `Setting` : `valueFor(string $key, mixed $default)` (utilisé par `PaiementController:94` et
  `SuperAdminDashboardController:36`) ✅

### 0.3 Compléter le modèle `User` ✅

- `$fillable` : ajouter `role`, `phone`, `adresse` (sinon le rôle n'est jamais enregistré — cf. §1 sécurité).
- `casts` : `actif` → boolean.
- Relations manquantes (toutes appelées par le code existant) :
  `prestataireProfile()`, `services()`, `commandesClient()`, `commandesPrestataire()`,
  `paiementsRecus()`, `abonnements()`, `disponibilites()`.
- `$attributes` : `role` = `client`, `actif` = `true` (alignement sur les valeurs par défaut des
  colonnes ; sans cela `EnsureAccountIsActive` bloquait les comptes créés puis utilisés en mémoire).

> **Le contrat `MustVerifyEmail` a été rétabli pendant le chantier 0** (et non traité en 1.4) :
> sans lui, les routes de vérification (`/verify-email`) et le middleware `verified` sont
> inopérants, et 6 tests d'authentification ne peuvent pas passer. Les comptes factory sont déjà
> vérifiés (`email_verified_at` renseigné) ; `unverified()` est fourni pour les tests dédiés.

### 0.4 Vérification ✅

```bash
php artisan migrate:status             # ✅ 19 migrations « Ran » — aucune en attente
php artisan test                       # ✅ 47 tests / 230 assertions — tous verts (12 s)
```

**Critère de fin :** atteint — `php artisan test` passe intégralement, et les modèles ont été
vérifiés sur la base de développement réelle (agrégats : relations et casts opérationnels,
données intactes).

> ⚠️ Ne **jamais** exécuter `migrate:fresh` / `db:wipe` / `migrate:reset` sur `karim_cut_db`
> sans accord explicite et sans `mysqldump` préalable.

---

## Chantier 1 — Sécurité et corrections de fond — ✅ TERMINÉ le 18/11/2026

**Résultat :** les 15 corrections sont implémentées et couvertes par
`tests/Feature/SecurityHardeningTest.php` (13 tests) et les tests existants.
**78 tests / 463 assertions verts** (49 s). Aucune commande destructive, aucune donnée supprimée.

| # | Correction | Fichiers | Priorité | Statut |
| --- | --- | --- | --- | --- |
| 1.1 | **Le statut d'un paiement ne doit jamais venir du navigateur** ; whitelist serveur de `moyen_paiement`, référence générée par le serveur, statut « payé » positionné par un flux validé | `PaiementController.php` | **Critique** | ✅ |
| 1.2 | **Ne plus réécrire un paiement existant** (`updateOrCreate` → refus si paiement déjà enregistré) et **ne pas écraser le statut d'une commande annulée** ; transaction + verrou + vérification de la transition | `PaiementController.php`, `Commande.php` | **Critique** | ✅ |
| 1.3 | **Restaurer le rôle à l'inscription** : `role` dans le `$fillable` de `User` (sinon `PrestataireProfile` n'est jamais créé et le prestataire est invisible dans la recherche) | `app/Models/User.php`, `RegisteredUserController.php` | **Critique** | ✅ (chantier 0) |
| 1.4 | **Rétablir la vérification d'email** : décommenter `MustVerifyEmail` sur `User` (le middleware `verified` est donc aujourd'hui inopérant) ; enchaîner sur 1.3 | `app/Models/User.php` | **Critique** | ✅ (chantier 0) |
| 1.5 | **Rendre le middleware `role` fail-closed** : un rôle absent ou inconnu ⇒ 403, pas de repli silencieux sur `client` | `app/Http/Middleware/RoleMiddleware.php` | Élevée | ✅ |
| 1.6 | Plafonner `frais_deplacement` (`max:1000000`) et recalculer `montant_total` côté serveur | `ClientDashboardController.php` | Élevée | ✅ |
| 1.7 | Introduire des `Policy` (`CommandePolicy`, `PaiementPolicy`, `MessagePolicy`, `ReviewPolicy`) et remplacer les vérifications ad hoc | `app/Policies/`, `app/Http/Controllers/Controller.php` | Élevée | ✅ |
| 1.8 | **Ajouter un `throttle`** sur inscription, réservation, messagerie, avis, paiement, abonnement | `routes/web.php`, `routes/auth.php` | Élevée | ✅ |
| 1.9 | Vérifier le type MIME réel des images téléversées | `PrestataireProfileController.php` | Moyenne | ✅ |
| 1.10 | Forcer `'engine' => 'InnoDB'` dans la config MySQL ; aligner le fallback `DB_DATABASE` | `config/database.php` | Moyenne | ✅ |
| 1.11 | Supprimer la dépendance au schéma de `EnsureAccountIsActive` (1 introspection MySQL par requête HTTP) | `EnsureAccountIsActive.php` | Moyenne | ✅ |
| 1.12 | Publier `config/inertia.php` avec `ssr.enabled => false` (le SSR tente un POST vers `127.0.0.1:13714` dès qu'un bundle SSR existe) | `config/inertia.php` (créé) | Moyenne | ✅ |
| 1.13 | En-têtes de sécurité HTTP (HSTS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) + politique CSP | `app/Http/Middleware/SecurityHeaders.php`, `bootstrap/app.php` | Moyenne | ✅ |
| 1.14 | `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `TELESCOPE_ENABLED=false` en production | `config/session.php`, `.env.example` | Moyenne | ✅ |
| 1.15 | Gestionnaire d'exceptions personnalisé (page d'erreur sans trace en production) | `bootstrap/app.php`, `resources/views/errors/generic.blade.php` | Faible | ✅ |

> Ordre d'enchaînement imposé : **1.3 → 1.4** (créer le profil prestataire exige d'abord un rôle
> correctement enregistré), et **1.1 → 1.2** (le statut serveur ne sert que si le paiement ne peut
> plus être réécrit).

### Détails d'implémentation notables

- **1.1 / 1.2 — Paiements.** `PaiementController::store()` n'accepte plus que `moyen_paiement`
  (whitelist `Paiement::MOYENS_PAIEMENT`). Le `statut` (`Paiement::STATUT_PAYE`), la `reference`
  (`KC-######-XXXXXXXX`) et les montants sont produits par le serveur. L'écriture est encadrée par une
  transaction et un `lockForUpdate()` sur la commande ; un paiement déjà présent n'est jamais
  réécrit (message d'erreur explicite), et une commande `annulee` n'est pas payable
  (`Commande::peutEtrePayee()`).
- **1.2 — Transitions.** `Commande::TRANSITIONS` formalise les changements de statut autorisés
  (`en_attente → confirmee|annulee`, `confirmee → terminee|annulee`) ; `transitionAutorisee()` est
  contrôlé par `PrestataireDashboardController::updateCommande()` (409 si la demande a déjà été
  traitée).
- **1.5 — Fail-closed.** `RoleMiddleware` refuse (403) tout rôle absent ou absent de `User::ROLES`,
  au lieu de retomber silencieusement sur `client`.
- **1.6 — Frais.** `ClientDashboardController::FRAIS_DEPLACEMENT_MAX = 1 000 000` ; le
  `montant_total` est recalculé côté serveur (`montant + frais`), la valeur envoyée par le
  navigateur est ignorée.
- **1.7 — Policies.** `Controller` utilise désormais `AuthorizesRequests`. `PaiementController`,
  `MessagerieController`, `ReviewController` et `PrestataireDashboardController` délèguent à
  `PaiementPolicy`, `MessagePolicy`, `ReviewPolicy` et `CommandePolicy`.
- **1.8 — Throttles.** Inscription et connexion `5,1` ; réservation, avis et paiement `10,1` ;
  messagerie (client et prestataire) `20,1` ; abonnements `5,1`.
- **1.9 — Images.** `PrestataireProfileController::verifierImages()` contrôle à la fois le type MIME
  déclaré et la signature réelle du fichier (`getimagesize()`) : JPEG, PNG ou WebP uniquement.
- **1.13 — En-têtes.** `SecurityHeaders` (middleware du groupe `web`) pose `X-Content-Type-Options`,
  `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` et une CSP. La CSP est construite
  **conditionnellement** (les directives en double sont ignorées par les navigateurs) : en local,
  `script-src` et `connect-src` autorisent le serveur de développement Vite. HSTS n'est posé que sur
  une connexion TLS.
- **1.14 — Sessions.** `SESSION_ENCRYPT` et `SESSION_SECURE_COOKIE` valent `true` en production et
  `null`/`false` ailleurs (le cookie `secure` ne casserait pas le développement en HTTP local).
- **1.15 — Erreurs.** Hors environnement `local`, une exception non gérée est journalisée puis
  servie sous forme de page générique sans trace d'exécution (`errors/generic.blade.php`), ou en
  JSON si l'appelant attend du JSON. Les exceptions HTTP, de validation, d'authentification et
  d'autorisation restent traitées nativement par Laravel.

> ⚠️ **Pint n'est pas appliqué sur l'ensemble du dépôt** : `vendor/bin/pint --test` signale le code
> existant (fins de ligne, concaténation) sur ~90 fichiers. Le dépôt n'a jamais été Pint-clean ;
> la mise en forme existante a été conservée plutôt que de reformater tout le code d'un coup.

---

## Chantier 2 — Fiabilité fonctionnelle — ✅ TERMINÉ le 18/11/2026

**Résultat :** les 14 corrections sont implémentées et couvertes par
`tests/Feature/ReservationReliabilityTest.php` (16 tests) et les tests existants.
**94 tests / 524 assertions verts** (57 s). Aucune commande destructive, aucune donnée supprimée ;
les trois migrations du chantier sont **additives** (colonnes, index, contraintes).

| # | Correction | Fichiers | Priorité | Statut |
| --- | --- | --- | --- | --- |
| 2.1 | **Détection de conflits de réservation** (spec §14) | `ReservationBooking.php`, `ReservationPlanning.php`, `2026_11_18_090000_add_reservation_details_to_commandes_table.php` | **Critique** | ✅ |
| 2.2 | **Lire le planning au moment de réserver** | `ReservationPlanning.php` | **Critique** | ✅ |
| 2.3 | **Reconstruire le cycle de vie de la commande** (spec §15) | `Commande.php`, `PrestataireDashboardController.php`, `Prestataire/Commandes.vue` | **Critique** | ✅ |
| 2.4 | **Permettre au client d'annuler et de reprogrammer** (spec §10) | `ClientDashboardController.php`, `CommandePolicy.php`, `Client/Commandes.vue` | Élevée | ✅ |
| 2.5 | **Figer la commission sur la commande** | `Commande.php`, `PaiementController.php` | Élevée | ✅ |
| 2.6 | Index de base de données | `2026_11_18_100000_add_performance_indexes.php` | Élevée | ✅ |
| 2.7 | Pagination des listes longues | `PaiementController.php`, `ReviewController.php`, `ClientDashboardController.php` + pages Vue | Élevée | ✅ |
| 2.8 | **Corriger les compteurs plafonnés** | `PrestataireDashboardController.php` | Élevée | ✅ |
| 2.9 | **Ajouter une tâche d'expiration des abonnements** | `ExpireAbonnements.php`, `routes/console.php` | Élevée | ✅ |
| 2.10 | Unifier l'arrondi de la commission | `PaiementFactory.php`, `CommandeFactory.php` | Moyenne | ✅ |
| 2.11 | Stocker le taux de commission en décimal | `Setting.php`, `SuperAdminDashboardController.php` | Moyenne | ✅ |
| 2.12 | Normaliser les statuts | `Commande.php`, `Paiement.php`, `Abonnement.php`, contrôleurs | Moyenne | ✅ |
| 2.13 | Contraintes `CHECK` sur `role` et les statuts | `2026_11_18_110000_add_check_constraints.php` | Moyenne | ✅ |
| 2.14 | **Appliquer les quotas des plans d'abonnement** | `config/abonnements.php`, `PlanLimites.php`, `PrestataireDashboardController.php` | Moyenne | ✅ |

### Détails d'implémentation notables

- **2.1 / 2.2 — Réservation.** La logique de réservation est sortie du contrôleur vers
  `App\Support\ReservationBooking` (`reserver()`, `reprogrammer()`), qui applique **les mêmes
  règles** à une nouvelle réservation et à une reprogrammation :
  - `commandes.service_id` (FK `services`, `nullOnDelete`) et `commandes.duree_minutes` sont
    enregistrés — la durée de la prestation est donc connue au moment du contrôle de conflit ;
  - `commandes.taux_commission` fige le taux appliqué à la commande ;
  - le jour demandé est vérifié contre `disponibilites` (`jour_semaine` au format ISO
    1 = lundi … 7 = dimanche) : un jour déclaré fermé est refusé, un jour absent du planning est
    considéré comme ouvert ;
  - la capacité de la journée est vérifiée : la somme des durées déjà occupées + la nouvelle durée
    doit tenir dans la fenêtre d'ouverture. Une commande annulée ou refusée ne bloque plus de place ;
  - l'écriture est faite dans une transaction, avec un `lockForUpdate()` sur **la fiche du
    professionnel** (`users`), pas sur ses commandes : verrouiller des commandes inexistantes ne
    sérialiserait rien, et deux réservations simultanées passeraient les deux.
  - `App\Support\ReservationPlanning` porte les questions de planning (jour ouvert, fenêtre,
  durée occupée) ; `App\Support\ReservationBooking` porte l'écriture.
  - Le formulaire ne demande qu'une date (le choix de l'heure reste hors périmètre, cf. §2 du
  cahier des charges) : le rendez-vous est posé à l'heure d'ouverture de la journée (09 h par
  défaut si aucun planning n'est configuré).
- **2.3 — Cycle de vie.** `Commande::TRANSITIONS` est complet : `en_attente → confirmee|refusee|annulee`,
  `confirmee → terminee|no_show|annulee`. Les statuts `refusee` et `no_show` existent désormais
  (`Libelle` les affiche : « Refusée », « Client absent »). Le prestataire dispose des cinq actions
  (`Confirmer`, `Refuser`, `Annuler`, `Prestation terminée`, `Client absent`) ; le serveur reste
  seul juge des transitions (409 si la transition n'est pas autorisée). L'interface ne construit
  plus ses propres boutons : elle utilise la liste `actions` envoyée par le serveur.
- **2.4 — Annulation / reprogrammation.** Deux routes client (`PATCH /client/commandes/{id}/annuler`
  et `/reprogrammer`) autorisées par `CommandePolicy::cancel()` / `::reschedule()`, qui vérifient
  que l'utilisateur est bien le client de la commande et que la prestation n'a pas eu lieu.
  La reprogrammation repasse par `ReservationBooking::reprogrammer()` : le planning et le créneau
  sont donc contrôlés exactement comme à la réservation initiale.
- **2.5 / 2.11 — Commission.** `ReservationBooking` fige `taux_commission` et calcule
  `commission_plateforme` à la réservation ; `PaiementController::store()` utilise le taux **figé
  sur la commande** (et non le taux global du moment) : un changement de taux ne réécrit plus
  l'historique financier. Le taux global est stocké sous une forme numérique canonique
  (`Setting::numericFor()` : « 7.5 », « 5 », « 12.25 »).
- **2.6 — Index.** `2026_11_18_100000_add_performance_indexes.php` crée les index de
  `docs/DATABASE.md` §3, dont **l'index unique sur `paiements.commande_id`** : une commande ne
  peut porter qu'un seul paiement (double garantie avec le contrôle applicatif du chantier 1).
  La migration est idempotente (un index déjà présent n'est pas recréé) et vérifie l'existence
  des colonnes avant de créer l'index.
- **2.7 — Pagination.** Listes paginées à 10 éléments : commandes du client, paiements (client et
  prestataire), avis publiés (10 par page) et commandes à évaluer (5 par page, paramètre
  `avis_page` séparé). Les compteurs affichés dans les pages prestataire ne portent plus sur la
  page courante mais sur l'ensemble des lignes.
- **2.8 — Compteurs.** Le nombre de rendez-vous à venir du tableau de bord prestataire est
  calculé par une requête dédiée, et non plus par `count()` sur une collection tronquée à 5.
- **2.9 — Expiration des abonnements.** Nouvelle commande `karimcut:expire-abonnements`, planifiée
  chaque jour à 00 h 15 (`routes/console.php`, `withoutOverlapping()`). Elle ne touche que les
  abonnements « actifs » dont `fin` est passée. Le compteur « actifs » du Super Admin exclut en
  outre les abonnements échus, même si la tâche n'est pas encore passée.
- **2.13 — Contraintes CHECK.** `2026_11_18_110000_add_check_constraints.php` ajoute
  `chk_users_role`, `chk_commandes_statut`, `chk_paiements_statut` et `chk_abonnements_statut`.
  SQLite ne permettant pas d'ajouter une contrainte CHECK à une table existante, la migration
  s'applique au SGBD MySQL/MariaDB uniquement (la base de test SQLite s'en passe) ; une contrainte
  n'est ajoutée que si les données existantes la respectent — **aucune donnée n'est modifiée ni
  supprimée**.
- **2.14 — Quotas.** `config/abonnements.php` décrit désormais les limites de chaque offre
  (`limites.prestations`) ; `App\Support\PlanLimites` détermine l'offre en cours du professionnel
  (seule une offre « active » et non échue compte : une demande en attente de validation ne donne
  pas accès aux quotas payants) et `PrestataireDashboardController::storeService()` refuse la
  6ᵉ prestation sur l'offre gratuite (5 prestations maximum), comme l'annonce l'interface.

> ⚠️ **Migrations du chantier appliquées sur la base de développement** (`php artisan migrate`) :
> elles sont additives (3 colonnes + 1 FK sur `commandes`, 20 index, 4 contraintes CHECK). Aucune
> donnée n'a été supprimée ni modifiée.

---

## Chantier 3 — Corrections frontend (audit du 16/11/2026)

> **État au 17/11/2026 : 13 items sur 15 sont traités** dans le cadre de la refonte UI/UX
> (mission « Refonte UI/UX complète et premium »). Les 2 items restants sont volontairement
> laissés en l'état — ils supposent une suppression de fichiers ou un changement
> d'architecture qui nécessitent l'accord du responsable.

| # | Correction | Fichier | Gravité | État |
| --- | --- | --- | --- | --- |
| 3.1 | Formulaires `<form>` natifs sans `_token` → **erreur 419** : « Publier l'avis » et « Marquer comme lu » ne fonctionnent pas | `Client/Avis.vue`, `Client/Notifications.vue` | **Bloquant fonctionnel** | ✅ corrigé (`useForm()` + `router.post()`) |
| 3.2 | `props.notifications` non déclaré dans `defineProps` → le panneau de notifications reste vide | `Client/Dashboard.vue` | Élevée | ✅ corrigé |
| 3.3 | `flash.error` partagé mais jamais affiché | 8 pages concernées | Élevée | ✅ corrigé (`KcToaster` global dans les 3 layouts) |
| 3.4 | Erreurs de validation 422 invisibles sur les `router.patch` | `Prestataire/Commandes.vue`, `SuperAdmin/{Dashboard,Utilisateurs,Abonnements}.vue` | Élevée | ✅ corrigé (`KcValidationErrors` global + `pushToast()` sur chaque `onError`) |
| 3.5 | Absence de dossier `lang/` → **tous les messages de validation serveur sont en anglais** | `lang/fr/*` (4 fichiers) | Élevée | ✅ corrigé |
| 3.6 | Pages Breeze restées en anglais | `Auth/*`, `Profile/Edit` + 3 partials, `AuthenticatedLayout` | Élevée | ✅ corrigé (français + Design System v2) |
| 3.7 | Pages mortes `Welcome.vue` (577 l., marketing Laravel) et `Pages/Dashboard.vue` | `resources/js/Pages/` | Moyenne | ✅ corrigé (18/11/2026 — supprimées après accord explicite ; aucune route ne les cible) |
| 3.8 | Entrée Vite redondante par page dans `app.blade.php` (~30 chunks inutiles) | `resources/views/app.blade.php:15` | Moyenne | ✅ corrigé (18/11/2026 — `@vite(['resources/js/app.js'])` seul ; la résolution des pages se fait par `import.meta.glob()`, le build Vite passe) |
| 3.9 | Deux formateurs de devise concurrents (séparateur U+202F vs espace) et symbole FCFA codé en dur côté client | `resources/js/utils/currency.js` vs `app/Support/CurrencyFormatter.php` | Moyenne | ✅ corrigé (rendu **identique** vérifié : `1 234 567 FCFA` des deux côtés) |
| 3.10 | Polling messagerie toutes les 8 s sans garde `document.hidden` ni pause pendant la saisie | `Messagerie/Show.vue` | Moyenne | ✅ corrigé (pause si onglet masqué ou saisie en cours) |
| 3.11 | `URL.createObjectURL` appelé dans le template → fuite mémoire | `Prestataire/Profile.vue` | Moyenne | ✅ corrigé (révoqué au changement et au démontage) |
| 3.12 | Navigation absente pour client / admin / super-admin (sidebar brandée réservée au prestataire) | `AuthenticatedLayout.vue` | Moyenne | ✅ corrigé (navigation par rôle, tiroir mobile) |
| 3.13 | Accessibilité : `aria-label` manquant sur les boutons icônes seuls, contraste des étoiles `text-amber-500` insuffisant, `v-html` sur les libellés de pagination | plusieurs | Moyenne | ✅ corrigé (`aria-label` / `aria-current` / `role="log"` / `aria-live`, `v-html` = 0 occurrence, étoiles `amber-600`) |
| 3.14 | Nettoyage des données de maquette (section Admin 100 % codée en dur, note `4.8` codée en dur) | `AdminDashboardController.php`, `Admin/Prestataires.vue` | Moyenne | ✅ corrigé (agrégats réels sur la base) |
| 3.15 | Retirer la dépendance morte `@tailwindcss/vite` (embarque une 2ᵉ copie de Tailwind v4) | `package.json` | Faible (1 ligne) | ✅ corrigé (18/11/2026 — `npm uninstall @tailwindcss/vite` ; `npm run build` vérifié) |

> Les 12 composants Breeze restés en anglais (`ApplicationLogo`, `Checkbox`, `DangerButton`,
> `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `NavLink`, `PrimaryButton`,
> `ResponsiveNavLink`, `SecondaryButton`, `TextInput`) ont également été supprimés le 18/11/2026 :
> aucun n'était importé, le Design System v2 (`Kc*`) les remplace. **Les 3 partials de
> `Profile/` sont conservés** — ils sont importés par `Profile/Edit.vue`
> et `DeleteUserForm.vue`. `Components/Modal.vue` a été **supprimé le 25/11/2026** : il n'était
> plus importé nulle part et `KcModal` le remplace dans tous les usages.
>
> Le build CSS **fonctionne** (`npm run build` vérifié) : le conflit Tailwind v3/v4 est latent, pas actif.

### Travaux menés en complément (hors tableau ci-dessus)

| Sujet | Détail |
| --- | --- |
| Design System v2 | 27 composants `Kc*` (boutons, champs, cartes, tableaux, badges, pagination, tiroirs, onglets, toasts…), tokens Tailwind dédiés (couleurs, ombres, rayons, typographie, transitions, animations) |
| Responsive mobile-first | Chaque tableau large existe en **deux versions** : cartes en dessous de `md`, tableau à partir de `md`. Les formulaires, menus et tableaux de bord ont été repensés (pas seulement compressés) |
| États d'interface | États vides (`KcEmptyState`), états de chargement (`KcSkeleton`, `KcButton loading`), confirmations explicites en page (jamais `window.confirm`) |
| Notifications | Un seul `KcToaster` par layout ; `pushToast()` permet à n'importe quelle page de notifier sans dupliquer le bloc |
| Devise | Un seul rendu client (`resources/js/utils/currency.js`), aligné octet pour octet sur `App\Support\CurrencyFormatter` |
| Notes | Un seul utilitaire (`resources/js/utils/note.js`) au lieu de 7 implémentations dupliquées ; affichage français « 4,9 » |

---

## Chantier 4 — Complétion métier (cahier des charges)

Par ordre du « Priorité de développement » (spec §45) :

1. **Employés du salon** (§8) — table `employees`, relations, affectation aux prestations,
   espace de connexion employé. *(MVP 1, seul maillon manquant)*
2. **Favoris** (§33) — table `favorites`, liste côté client. *(MVP 2)*
3. **Catégories et variantes de prestations** (§6, §7) — tables `categories`, `service_variants`.
   *(✅ **livré le 25/11/2026** — vague 1c : taxonomie gérée par le Super Admin, statut
   actif / inactif des prestations, variantes avec prix et durée propres, réservation avec
   variante recalculée par le serveur ; voir `docs/FEATURES.md` §23.)*
4. **Promotions** (§26) — tables `promotions`, `promotion_usages`, codes promo.
   *(✅ **livré le 12/12/2026** — vague 4b : les sept mécanismes de promotion, moteur de règles
   **côté serveur** (`App\Support\PromotionApplicabilite`), remise recalculée par le serveur et
   plafonnée au prix de la prestation, plafonds global et par client vérifiés contre les usages
   réels, code promo unique par professionnel, page de gestion côté professionnel et sélection
   côté client ; voir `docs/FEATURES.md` §29.)*
5. **Portefeuille et retraits** (§29, §30, §31) — tables `wallets`, `withdrawals`, `transactions`,
   journal des opérations, workflow de validation des retraits.
6. **Multi-salons** (§27) — table `salons`, un prestataire → plusieurs salons.
7. **Fidélité** (§25) — points, `loyalty_accounts`, `loyalty_transactions`.
8. **Géolocalisation** (§40) — `latitude`/`longitude`, recherche par distance.
9. **WhatsApp** (§39) — intégration de notification.
10. **Analytics avancés** (§42) — statistiques de performances professionnelles.

---

## Demande Super Admin en six points (23/11/2026)

Suivi dédié, distinct du chantier 4 (le chantier 4 reste le référentiel cahier des charges).

| Point | Demande | État |
| --- | --- | --- |
| 1 | Consulter la fiche avant de valider un compte professionnel | ✅ **livré le 23/11/2026** — fiche `/super-admin/professionnels/{id}`, validation déplacée du tableau de bord vers la fiche |
| 2 | Menus de gestion des paiements, des commissions et des réglages | ✅ **livré le 23/11/2026** — pages `/super-admin/paiements` et `/super-admin/reglages` (numéro Orange Money, numéro MTN MoMo, e-mail d'administration, taux de commission) |
| 3 | Renvoyer la charte graphique du tableau de bord et réorganiser | ✅ **livré le 23/11/2026** — `SuperAdmin/Dashboard.vue` réécrit au Design System v2 |
| 4 | Mode sombre / clair dans tout le système | ✅ **livré le 23/11/2026 (vague B)** — thème persistant (`localStorage`, clé `kc-theme`) restauré **avant le premier rendu** (script inline dans `app.blade.php`, pas de flash), bascule dans la barre supérieure, l'en-tête public et l'écran de connexion (`KcThemeToggle`). Les couleurs ont été converties en **jetons sémantiques** (`kc.*` → variables CSS RGB triplet, déclarées dans `:root` et `.dark`) plutôt qu'en variantes `dark:` écrites à la main : **75 fichiers Vue** ont été repris, la marque (rose / ambre / prune) restant inchangée. Les surfaces toujours sombres (accueil, pied de page, connexion, voiles) conservent leurs couleurs littérales |
| 5 | Paiement client par le numéro de la plateforme, commission prélevée, reversement automatique au professionnel | ✅ **livré le 23/11/2026 (vague C)** — parcours « collecteur plateforme » : page `/client/commandes/{id}/paiement/collecteur` (numéro de collecte affiché, déclaration du transfert avec la référence opérateur), commission prélevée automatiquement et **reversement du net préparé à l'instant de la transaction** (table `virements`, `a_virer` → `vire`), suivi par le Super Admin sur `/super-admin/reversements`. **Contrainte assumée** : les API marchandes MTN / Orange ne sont pas connectées → le reversement est **préparé automatiquement mais exécuté manuellement** et **tracé**, ce n'est pas un virement automatique |
| 6 | Notification au Super Admin à l'inscription d'un professionnel, notification au professionnel à la validation | ✅ **livré le 23/11/2026** — notification interne + e-mail dans les deux sens, tolérante aux pannes SMTP |

---

## Vague 4 — Revenus, commission, abonnements, relances et promotions (12/12/2026) ✅

Suivi de la demande du responsable du 12/12/2026, dans l'ordre même où elle a été donnée.

| # | Demande | État |
| --- | --- | --- |
| 4.1 | Corriger le revenu affiché au professionnel | ✅ **livré** — `App\Support\RevenusProfessionnel` : le revenu est mesuré **canal par canal** (règlement au salon : montant total ; règlement via le collecteur : montant net). L'ancien `SUM(montant_net)` sous-estimait le revenu des règlements au salon |
| 4.2 | Donner au professionnel le bouton d'encaissement cash | ✅ **livré** — route `POST /prestataire/commandes/{commande}/paiement`, montant **recalculé par le serveur**, commande relue sous verrou, politique `PaiementPolicy::encaisser()`, client prévenu |
| 4.3 | Trancher le sort de la commission sur canal direct | ✅ **tranché** — **Modèle A** de la spec §19 : **aucune commission** sur un règlement au salon ; le revenu de la plateforme vient des **abonnements** (spec §22). `CommissionPlateforme::repartition()` prend désormais le canal en compte |
| 4.4 | Actions d'abonnement manquantes (prolonger, changer de formule) | ✅ **livré** — `PATCH /super-admin/abonnements/{abonnement}/prolonger` et `.../formule` ; formules issues de `config('abonnements.plans')`, montant recalculé par le serveur, professionnel prévenu |
| 4.5 | Relances clients | ✅ **livré** — page « Relances », message composé par la plateforme, garde-fous serveur (un rappel par commande et par jour, réservations encore ouvertes et à venir), archive en table `relances` |
| 4.6 | Promotions | ✅ **livré** — voir `docs/FEATURES.md` §29 |

> **Migrations du 12/12/2026 — appliquées** : les trois migrations (`relances`, `promotions`,
> `promotion_usages`, plus les deux colonnes sur `commandes`) sont **strictement additives** ; leur
> SQL a été vérifié par `php artisan migrate --pretend`, puis elles ont été appliquées sur
> `karim_cut_db` par `php artisan migrate --force` sur accord explicite du responsable
> (`migrate:status` → *Ran*). **Aucune donnée existante n'a été modifiée ni supprimée.**

---

## Chantier 5 — Qualité, outillage et exploitation

| # | Action | Détail |
| --- | --- | --- |
| 5.1 | **Initialiser un dépôt Git** | Le projet n'est pas versionné : aucune sauvegarde, aucun historique. `.gitignore` est déjà correct (`.env`, `vendor`, `node_modules`, `public/build` ignorés). Premier commit à faire **avant** toute modification de code. |
| 5.2 | Ajouter les dépendances manquantes | `laravel/lang` (ou `lang/fr` à la main) pour les messages en français. |
| 5.3 | Supprimer la double installation Tailwind | ✅ `npm uninstall @tailwindcss/vite` (18/11/2026) — build CSS revérifié. |
| 5.4 | Nettoyer les dépendances obsolètes | ✅ **Pint appliqué** le 18/11/2026 (70 fichiers remis aux normes, `pint --test` propre). **Pest : décision prise** — la suite reste en **PHPUnit** (95 tests / 528 assertions) ; `pestphp/pest` est **conservé mais inerte** (pas de `tests/Pest.php`, aucune extension Pest dans `phpunit.xml`). Son retrait est possible mais **impossible dans cet environnement** (Packagist et GitHub injoignables) ; il sera fait à la première occasion avec un accès réseau. |
| 5.5 | Mises à jour disponibles | Patch sans risque : `laravel/framework` 12.72.0, `phpunit` 11.5.58, `telescope` 5.28.0, `debugbar` 4.4.5. **Majeures à traiter à part** : Inertia 3.x, Vite 8.x, Tailwind 4.x, `laravel/tinker` 3.x. |
| 5.6 | Seeders de démonstration réalistes | Un compte par rôle, `updateOrCreate` (idempotent), données de démonstration cohérentes. |
| 5.7 | Couverture de tests manquante | `MessageFactory`, `DisponibiliteFactory`, tests de conflits de réservation, tests de paiement sécurisé, tests de rôle. |
| 5.8 | CI | GitHub Actions : `composer install`, `npm ci && npm run build`, `php artisan test`, `pint --test`. |

---

## Ordre d'exécution recommandé

```text
0. Restaurer l'application  ✅ 16/11/2026 ──►  application fonctionnelle, 47 tests verts
1. Sécurité (1.1/1.2 paiement → 1.5 middleware → 1.6 plafond → 1.7 Policies → 1.8 throttle)
   ✅ 18/11/2026  ──►  rôles et paiements fiables, 78 tests verts
2. Fiabilité (2.1 conflits, 2.2 planning, 2.3 cycle de vie)  ──►  métier conforme aux spec §14-15
3. Frontend + Refonte UI/UX  ✅ 18/11/2026 ──►  Design System v2, responsive mobile-first,
                                    15 items sur 15 corrigés (3.7 / 3.8 / 3.15 corrigés le 18/11)
4. Complétion métier              ──►  MVP 1 → 2 → 3
5. Outillage (5.1 Git fait, 5.2 i18n fait)  ──►  continuité de travail
6. Vague 4 (revenus, commission, abonnements, relances, promotions)
   ✅ 12/12/2026  ──►  281 tests verts, commission Modèle A tranchée

> 1.3 et 1.4 sont **déjà résolus au chantier 0** (rôle dans le `$fillable`, `MustVerifyEmail`
> rétabli) : ils ne sont plus à reprendre au chantier 1.
```

Chaque étape doit se terminer par : `php artisan test` vert + `vendor/bin/pint` propre + mise à jour de
`docs/PROGRESS.md` et `docs/CHANGELOG.md`.
