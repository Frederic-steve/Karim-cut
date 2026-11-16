# Progression — KARIM-CUT

> **Fichier de continuité entre les sessions.** À lire **au début** de chaque session, avant de
> proposer la suite du développement. Mettre à jour à la fin de chaque intervention.

---

## Dernière intervention

**Date : 16/11/2026**
**Type :** audit complet (Phases 1 à 3) + création et mise à jour de la documentation (Phase 7).
**Portée :** aucune modification de code applicatif. Aucune commande destructive. Aucune donnée
de la base de développement modifiée.

---

## État global

| Indicateur | Valeur |
|---|---|
| Stack | Laravel 12.69.3 · PHP 8.2.12 · Inertia 2.0.28 · Vue 3.5.43 · Tailwind 3.4.19 · Vite 7.3.7 |
| Base de dev | MySQL/MariaDB 10.4.32 (XAMPP), base `karim_cut_db` |
| Migrations | 19 fichiers, **5 vides** |
| Modèles | 10 fichiers, **4 vides** |
| Tests | **45 échecs / 2 succès (47 tests)** |
| Build front | `npm run build` ✅ (vérifié le 16/11/2026) |
| Git | ❌ **aucun dépôt** (pas de `.git`) |
| État de l'application | ❌ **non fonctionnelle** (erreur fatale à l'exécution) |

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

## Tâches en cours

- *(aucune — en attente de la validation du plan de reprise)*

## Tâches à faire (par ordre)

1. **Chantier 0 — restaurer l'application** (voir `docs/DEVELOPMENT_PLAN.md`)
   - [ ] 0.1 Écrire les 5 migrations vides (schéma cible dans `docs/DATABASE.md`)
   - [ ] 0.2 Écrire les 4 modèles vides (`Commande`, `Service`, `PrestataireProfile`, `Setting`)
   - [ ] 0.3 Compléter `app/Models/User.php` (`$fillable` + `role`/`actif` + 7 relations)
   - [ ] 0.4 Vérifier : `php artisan migrate` puis `php artisan test` → 47 tests verts
2. **Chantier 1 — sécurité** (dans l'ordre : 1.3 rôle → 1.4 email → 1.1/1.2 paiement →
   1.5 middleware fail-closed → 1.7 Policies → 1.8 throttle)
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

**Aucun** fichier de `app/`, `database/`, `resources/`, `routes/` ou `config/` n'a été modifié.

---

## Problèmes rencontrés

1. **9 fichiers source vides** (5 migrations + 4 modèles) → cause racine de la non-fonctionnalité.
   Cause de la troncation inconnue (dates 15/10 et 09/11). Aucune sauvegarde disponible.
2. **La suite de tests dure ~280 s** : la quasi-totalité des tests meurent sur l'erreur de migration
   après avoir construit le schéma SQLite. À re-mesurer après le chantier 0 (un timeout de 300 s a
   été atteint une fois).
3. **La lecture de `.env` a été bloquée** par la protection du harness (protection des secrets) :
   seules les clés non sensibles ont été relues. Les valeurs sensibles (`APP_KEY`, `DB_PASSWORD`)
   n'ont pas été consultées ni reproduites.
4. `npm run build` prend ~2 min sur cette machine (build Vite complet).

---

## Tests exécutés et résultats

| Commande | Résultat |
|---|---|
| `php artisan test` | ❌ **45 échecs / 2 succès** — tous les échecs remontent à `Class "AddRoleAndContactFieldsToUsersTable" not found` |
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

---

## Prochaines actions prioritaires

**En attente de la validation du plan.** Dès validation :

1. Initialiser Git et faire un commit de l'état actuel (avant toute modification) — c'est la seule
   sauvegarde possible aujourd'hui.
2. Chantier 0 : restaurer les 5 migrations et les 4 modèles, puis `php artisan test` → vert.
3. Ne poursuivre le chantier 1 qu'après un état de tests entièrement vert.

---

## Notes de session

- L'audit a été conduit avec 3 agents d'exploration parallèles (backend, base de données, frontend)
  et des vérifications directes en lecture seule.
- Le schéma MySQL relevé correspond **exactement** aux colonnes attendues par le code applicatif
  (`user->phone`, `user->adresse`, `profile->photos`, `commande->lieu_prestation`, …) : la
  reconstitution des migrations ne comporte donc pas de risque de divergence fonctionnelle.
- Une partie des discrepancies constatées entre le code et la base (paiements, avis, messagerie) a été
  vérifiée modèle par modèle.
