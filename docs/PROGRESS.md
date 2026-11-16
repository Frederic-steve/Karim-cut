# Progression — KARIM-CUT

> **Fichier de continuité entre les sessions.** À lire **au début** de chaque session, avant de
> proposer la suite du développement. Mettre à jour à la fin de chaque intervention.

---

## Dernière intervention

**Date : 16/11/2026**
**Type :** audit complet (Phases 1 à 3) + documentation (Phase 7) + **chantier 0 : restauration
de l'application** (autorisation du responsable).
**Portée :** 9 fichiers source reconstitués, modèle `User` complété, 2 tests Breeze obsolètes
adaptés. **Aucune commande destructrice. Aucune donnée de la base de développement modifiée**
(les 19 migrations restent enregistrées comme appliquées).

---

## État global

| Indicateur | Valeur |
|---|---|
| Stack | Laravel 12.69.3 · PHP 8.2.12 · Inertia 2.0.28 · Vue 3.5.43 · Tailwind 3.4.19 · Vite 7.3.7 |
| Base de dev | MySQL/MariaDB 10.4.32 (XAMPP), base `karim_cut_db` |
| Migrations | 19 fichiers, ✅ **plus aucune vide** (5 reconstituées) |
| Modèles | 10 fichiers, ✅ **plus aucun vide** (4 reconstitués) |
| Tests | ✅ **47 tests / 230 assertions — tous verts** |
| Build front | `npm run build` ✅ (vérifié le 16/11/2026) |
| Git | ✅ dépôt initialisé le 16/11/2026 — branche `main`, commits `7ef918c` (état initial) et `ee357ab` (chantier 0) |
| État de l'application | ✅ **fonctionnelle** (chantier 0 terminé) |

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
|---|---|---|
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

- *(aucune — en attente de la validation du plan de reprise)*

## Tâches à faire (par ordre)

1. **Chantier 0 — restaurer l'application** (voir `docs/DEVELOPMENT_PLAN.md`)
   - [x] 0.1 Écrire les 5 migrations vides (schéma cible dans `docs/DATABASE.md`)
   - [x] 0.2 Écrire les 4 modèles vides (`Commande`, `Service`, `PrestataireProfile`, `Setting`)
   - [x] 0.3 Compléter `app/Models/User.php` (`$fillable` + `role`/`actif` + 7 relations)
   - [x] 0.4 Vérifier : `php artisan migrate` puis `php artisan test` → 47 tests verts
2. **Chantier 1 — sécurité** (dans l'ordre : 1.1/1.2 paiement serveur → 1.5 middleware
   fail-closed → 1.6 plafond `frais_deplacement` → 1.7 Policies → 1.8 throttle ;
   1.3 et 1.4 sont **déjà corrigés au chantier 0**)
3. **Chantier 2 — fiabilité** (2.1 conflits de réservation, 2.2 lecture du planning,
   2.3 cycle de vie de la commande, 2.5 commission figée, 2.9 expiration des abonnements)
4. **Chantier 3 — frontend** (3.1 formulaires 419, 3.2 notifications vides, 3.3/3.4 messages d'erreur,
   3.5 traductions françaises)
5. **Chantier 4 — complétion métier** (employés, favoris, catégories, promotions, portefeuille, …)
6. **Chantier 5 — outillage** (5.1 `git init` + premier commit, 5.2 dossier `lang/fr`)

---

## Fichiers modifiés lors de cette intervention

| Fichier | Action |
|---|---|
| `README.md` | réécrit (contenu Laravel par défaut remplacé) |
| `docs/README.md` | créé |
| `docs/ARCHITECTURE.md` | créé |
| `docs/DATABASE.md` | créé |
| `docs/FEATURES.md` | créé |
| `docs/SECURITY.md` | créé |
| `docs/INSTALLATION.md` | créé |
| `docs/DEVELOPMENT_PLAN.md` | créé |
| `docs/CHANGELOG.md` | créé |
| `docs/PROGRESS.md` | créé |
| `docs/FEATURES.md` | mis à jour (2ᵉ passe backend : réservation, paiements, cycle de vie, abonnements) |
| `docs/SECURITY.md` | mis à jour (2ᵉ passe backend : §2.4 à §2.10, §3 paiements, table de priorités à 19 lignes) |
| `docs/DEVELOPMENT_PLAN.md` | mis à jour (chantiers 1 et 2 détaillés, ordre d'enchaînement des correctifs) |
| dépôt Git | créé (`.git/`) — branche `main`, commit initial `7ef918c` |

### Chantier 0 — code applicatif

| Fichier | Action |
|---|---|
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
|---|---|
| `php artisan test` | ✅ **47 tests / 230 assertions — tous verts** (durée très variable selon la charge : 12 s observés sur machine peu chargée, 492 s sur machine saturée) |
| `php artisan test` (avant chantier 0) | ❌ 45 échecs / 2 succès — `Class "AddRoleAndContactFieldsToUsersTable" not found` |
| `php artisan migrate:status` | ✅ 19 migrations « Ran » sur `karim_cut_db` — aucune en attente, base inchangée |
| `php -l` sur les 10 fichiers reconstitués | ✅ aucune erreur de syntaxe |
| Vérification des modèles sur la base réelle (agrégats) | ✅ relations et casts opérationnels ; données intactes |
| `php artisan route:list` | ✅ 58 routes, aucune route ne cible une page inexistante |
| `php artisan about` | ✅ Laravel 12.69.3, PHP 8.2.12, DB `mysql` |
| `npm run build` | ✅ succès (vérifié par l'audit frontend) |
| `composer outdated` / `npm outdated` | ✅ exécutés (résultats dans `docs/DEVELOPMENT_PLAN.md` §5.5) |
| Test de connectivité MySQL (`karim_cut_db`) | ✅ MariaDB 10.4.32 joignable |
| `composer.json` / `package.json` | ⚠️ `@tailwindcss/vite` installé mais inutilisé (copie Tailwind v4 imbriquée) |

---

## Décisions techniques prises

| Décision | Justification |
|---|---|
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

---

## Prochaines actions prioritaires

**Chantier 0 terminé — suite en attente de validation :**

1. **Chantier 1 — sécurité**, dans l'ordre : 1.3 (rôle déjà rétabli au chantier 0, reste à
   vérifier) → 1.1/1.2 (statut de paiement serveur, interdiction de réécrire un paiement, ne pas
   écraser le statut d'une commande annulée) → 1.5 (middleware `role` fail-closed) →
   1.7 (`Policy`) → 1.8 (`throttle`).
2. **Chantier 2 — fiabilité** : détection de conflits de réservation, lecture du planning au
   moment de réserver, cycle de vie complet de la commande, commission figée sur la commande.
3. **Chantier 3 — frontend** : formulaires 419 (avis, notifications), panneau de notifications
   vide, `flash.error`, erreurs 422, dossier `lang/fr`.
4. **Chantier 5 — outillage** : dépôt distant (GitHub/GitLab), CI, seeders réalistes.

> ✅ **Le commit du chantier 0 est fait** (`ee357ab`, 20 fichiers) : le chantier 1 peut être engagé
> après validation du responsable.

---

## Notes de session

- L'audit a été conduit avec 3 agents d'exploration parallèles (backend, base de données, frontend)
  et des vérifications directes en lecture seule.
- Le schéma MySQL relevé correspond **exactement** aux colonnes attendues par le code applicatif
  (`user->phone`, `user->adresse`, `profile->photos`, `commande->lieu_prestation`, …) : la
  reconstitution des migrations ne comporte donc pas de risque de divergence fonctionnelle.
- Une partie des discrepancies constatées entre le code et la base (paiements, avis, messagerie) a été
  vérifiée modèle par modèle.
