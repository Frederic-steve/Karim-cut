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
|---|---|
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

## Chantier 1 — Sécurité et corrections de fond

| # | Correction | Fichiers | Priorité |
|---|---|---|---|
| 1.1 | **Le statut d'un paiement ne doit jamais venir du navigateur** ; whitelist serveur de `moyen_paiement`, référence générée par le serveur, statut « payé » positionné par un flux validé | `PaiementController.php:99-111` | **Critique** |
| 1.2 | **Ne plus réécrire un paiement existant** (`updateOrCreate` → refus si paiement déjà enregistré) et **ne pas écraser le statut d'une commande annulée** ; transaction + verrou + vérification de la transition | `PaiementController.php:99,113` | **Critique** |
| 1.3 | **Restaurer le rôle à l'inscription** : `role` dans le `$fillable` de `User` (sinon `PrestataireProfile` n'est jamais créé et le prestataire est invisible dans la recherche) | `app/Models/User.php:21`, `RegisteredUserController.php:46-60` | **Critique** |
| 1.4 | **Rétablir la vérification d'email** : décommenter `MustVerifyEmail` sur `User` (le middleware `verified` est donc aujourd'hui inopérant) ; enchaîner sur 1.3 | `app/Models/User.php:5` | **Critique** |
| 1.5 | **Rendre le middleware `role` fail-closed** : un rôle absent ou inconnu ⇒ 403, pas de repli silencieux sur `client` | `app/Http/Middleware/RoleMiddleware.php:21` | Élevée |
| 1.6 | Plafonner `frais_deplacement` (`max:1000000`) et recalculer `montant_total` côté serveur | `ClientDashboardController.php:233-250` | Élevée |
| 1.7 | Introduire des `Policy` (`CommandePolicy`, `PaiementPolicy`, `MessagePolicy`, `ReviewPolicy`) et remplacer les vérifications ad hoc | `app/Policies/` (créer) | Élevée |
| 1.8 | **Ajouter un `throttle`** sur inscription, réservation, messagerie, avis, paiement, abonnement | `routes/web.php`, `routes/auth.php` | Élevée |
| 1.9 | Vérifier le type MIME réel des images téléversées | `PrestataireProfileController.php:65-101` | Moyenne |
| 1.10 | Forcer `'engine' => 'InnoDB'` dans la config MySQL ; aligner le fallback `DB_DATABASE` | `config/database.php:52-61` | Moyenne |
| 1.11 | Supprimer la dépendance au schéma de `EnsureAccountIsActive` (1 introspection MySQL par requête HTTP) | `EnsureAccountIsActive.php:15` | Moyenne |
| 1.12 | Publier `config/inertia.php` avec `ssr.enabled => false` (le SSR tente un POST vers `127.0.0.1:13714` dès qu'un bundle SSR existe) | `config/inertia.php` (créer) | Moyenne |
| 1.13 | En-têtes de sécurité HTTP (HSTS, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) + politique CSP | `bootstrap/app.php` | Moyenne |
| 1.14 | `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `TELESCOPE_ENABLED=false` en production | `.env.example` | Moyenne |
| 1.15 | Gestionnaire d'exceptions personnalisé (page d'erreur sans trace en production) | `bootstrap/app.php` | Faible |

> Ordre d'enchaînement imposé : **1.3 → 1.4** (créer le profil prestataire exige d'abord un rôle
> correctement enregistré), et **1.1 → 1.2** (le statut serveur ne sert que si le paiement ne peut
> plus être réécrit).

---

## Chantier 2 — Fiabilité fonctionnelle

| # | Correction | Détail |
|---|---|---|
| 2.1 | **Détection de conflits de réservation** (spec §14) | Stocker `service_id` et `duree_minutes` sur `commandes` ; vérifier le chevauchement avec les réservations existantes et avec le planning ; transaction + verrou. |
| 2.2 | **Lire le planning au moment de réserver** | `disponibilites` n'est jamais consulté : un client peut réserver un jour où le salon est fermé. |
| 2.3 | **Reconstruire le cycle de vie de la commande** (spec §15) | Aucun chemin ne mène à `terminee` : le prestataire ne peut pas marquer une prestation comme terminée. Statuts `refusee` / `no_show` absents. |
| 2.4 | **Permettre au client d'annuler et de reprogrammer** (spec §10) | Aucune route client n'existe ; à ajouter avec transitions de statut contrôlées. |
| 2.5 | **Figer la commission sur la commande** | `commandes.commission_plateforme` est écrit en dur à `0` à la réservation alors que le paiement la recalcule → les deux montants divergent et l'historique financier est réécrit à chaque changement de taux. |
| 2.6 | Index de base de données | Voir `docs/DATABASE.md` §3 (dont **unique sur `paiements.commande_id`** pour empêcher le double paiement). |
| 2.7 | Pagination des listes longues | `PaiementController` (client et prestataire), `ReviewController`, commandes du client. |
| 2.8 | **Corriger les compteurs plafonnés** | Les dashboards font `take(4)` puis `count()` → le total affiché est faux. |
| 2.9 | **Ajouter une tâche d'expiration des abonnements** | Aucun job planifié : un abonnement dont `fin` est passée reste `actif` en base et est compté comme actif par le Super Admin. |
| 2.10 | Unifier l'arrondi de la commission | Entier partout (aligner `PaiementFactory` sur `PaiementController`). |
| 2.11 | Stocker le taux de commission en décimal | Colonne `settings` typée ou valeur numérique non formatée. |
| 2.12 | Normaliser les statuts | Constantes ou `enum` PHP pour `commandes.statut`, `paiements.statut`, `abonnements.statut`. |
| 2.13 | Contraintes `CHECK` sur `role` et les statuts | MySQL 8 / MariaDB 10.4 les supportent. |
| 2.14 | **Appliquer les quotas des plans d'abonnement** | `config/abonnements.php` annonce des limites (ex. FREE = 5 prestations) que `storeService` ne vérifie pas. |

---

## Chantier 3 — Corrections frontend (audit du 16/11/2026)

> **État au 17/11/2026 : 13 items sur 15 sont traités** dans le cadre de la refonte UI/UX
> (mission « Refonte UI/UX complète et premium »). Les 2 items restants sont volontairement
> laissés en l'état — ils supposent une suppression de fichiers ou un changement
> d'architecture qui nécessitent l'accord du responsable.

| # | Correction | Fichier | Gravité | État |
|---|---|---|---|---|
| 3.1 | Formulaires `<form>` natifs sans `_token` → **erreur 419** : « Publier l'avis » et « Marquer comme lu » ne fonctionnent pas | `Client/Avis.vue`, `Client/Notifications.vue` | **Bloquant fonctionnel** | ✅ corrigé (`useForm()` + `router.post()`) |
| 3.2 | `props.notifications` non déclaré dans `defineProps` → le panneau de notifications reste vide | `Client/Dashboard.vue` | Élevée | ✅ corrigé |
| 3.3 | `flash.error` partagé mais jamais affiché | 8 pages concernées | Élevée | ✅ corrigé (`KcToaster` global dans les 3 layouts) |
| 3.4 | Erreurs de validation 422 invisibles sur les `router.patch` | `Prestataire/Commandes.vue`, `SuperAdmin/{Dashboard,Utilisateurs,Abonnements}.vue` | Élevée | ✅ corrigé (`KcValidationErrors` global + `pushToast()` sur chaque `onError`) |
| 3.5 | Absence de dossier `lang/` → **tous les messages de validation serveur sont en anglais** | `lang/fr/*` (4 fichiers) | Élevée | ✅ corrigé |
| 3.6 | Pages Breeze restées en anglais | `Auth/*`, `Profile/Edit` + 3 partials, `AuthenticatedLayout` | Élevée | ✅ corrigé (français + Design System v2) |
| 3.7 | Pages mortes `Welcome.vue` (577 l., marketing Laravel) et `Pages/Dashboard.vue` | `resources/js/Pages/` | Moyenne | ⏸ **proposé, en attente d'accord** (aucune route ne les cible ; suppression non effectuée) |
| 3.8 | Entrée Vite redondante par page dans `app.blade.php` (~30 chunks inutiles) | `resources/views/app.blade.php:15` | Moyenne | ⏸ **laissé en l'état** : c'est le montage Inertia + Vite standard ; le passage à `import.meta.glob()` est une optimisation de build, sans gain à l'exécution |
| 3.9 | Deux formateurs de devise concurrents (séparateur U+202F vs espace) et symbole FCFA codé en dur côté client | `resources/js/utils/currency.js` vs `app/Support/CurrencyFormatter.php` | Moyenne | ✅ corrigé (rendu **identique** vérifié : `1 234 567 FCFA` des deux côtés) |
| 3.10 | Polling messagerie toutes les 8 s sans garde `document.hidden` ni pause pendant la saisie | `Messagerie/Show.vue` | Moyenne | ✅ corrigé (pause si onglet masqué ou saisie en cours) |
| 3.11 | `URL.createObjectURL` appelé dans le template → fuite mémoire | `Prestataire/Profile.vue` | Moyenne | ✅ corrigé (révoqué au changement et au démontage) |
| 3.12 | Navigation absente pour client / admin / super-admin (sidebar brandée réservée au prestataire) | `AuthenticatedLayout.vue` | Moyenne | ✅ corrigé (navigation par rôle, tiroir mobile) |
| 3.13 | Accessibilité : `aria-label` manquant sur les boutons icônes seuls, contraste des étoiles `text-amber-500` insuffisant, `v-html` sur les libellés de pagination | plusieurs | Moyenne | ✅ corrigé (`aria-label` / `aria-current` / `role="log"` / `aria-live`, `v-html` = 0 occurrence, étoiles `amber-600`) |
| 3.14 | Nettoyage des données de maquette (section Admin 100 % codée en dur, note `4.8` codée en dur) | `AdminDashboardController.php`, `Admin/Prestataires.vue` | Moyenne | ✅ corrigé (agrégats réels sur la base) |
| 3.15 | Retirer la dépendance morte `@tailwindcss/vite` (embarque une 2ᵉ copie de Tailwind v4) | `package.json` | Faible (1 ligne) | ⏸ **laissé en l'état** : désinstallation à faire au chantier 5 (5.3), avec vérification du build |

> Le build CSS **fonctionne** (`npm run build` vérifié) : le conflit Tailwind v3/v4 est latent, pas actif.

### Travaux menés en complément (hors tableau ci-dessus)

| Sujet | Détail |
|---|---|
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
4. **Promotions** (§26) — tables `promotions`, `promotion_usages`, codes promo.
5. **Portefeuille et retraits** (§29, §30, §31) — tables `wallets`, `withdrawals`, `transactions`,
   journal des opérations, workflow de validation des retraits.
6. **Multi-salons** (§27) — table `salons`, un prestataire → plusieurs salons.
7. **Fidélité** (§25) — points, `loyalty_accounts`, `loyalty_transactions`.
8. **Géolocalisation** (§40) — `latitude`/`longitude`, recherche par distance.
9. **WhatsApp** (§39) — intégration de notification.
10. **Analytics avancés** (§42) — statistiques de performances professionnelles.

---

## Chantier 5 — Qualité, outillage et exploitation

| # | Action | Détail |
|---|---|---|
| 5.1 | **Initialiser un dépôt Git** | Le projet n'est pas versionné : aucune sauvegarde, aucun historique. `.gitignore` est déjà correct (`.env`, `vendor`, `node_modules`, `public/build` ignorés). Premier commit à faire **avant** toute modification de code. |
| 5.2 | Ajouter les dépendances manquantes | `laravel/lang` (ou `lang/fr` à la main) pour les messages en français. |
| 5.3 | Supprimer la double installation Tailwind | `npm uninstall @tailwindcss/vite`. |
| 5.4 | Nettoyer les dépendances obsolètes | `laravel/pint` → appliquer le formatage ; `pestphp/pest` installé mais non utilisé (tests en PHPUnit) : décider de l'adopter ou le retirer. |
| 5.5 | Mises à jour disponibles | Patch sans risque : `laravel/framework` 12.72.0, `phpunit` 11.5.58, `telescope` 5.28.0, `debugbar` 4.4.5. **Majeures à traiter à part** : Inertia 3.x, Vite 8.x, Tailwind 4.x, `laravel/tinker` 3.x. |
| 5.6 | Seeders de démonstration réalistes | Un compte par rôle, `updateOrCreate` (idempotent), données de démonstration cohérentes. |
| 5.7 | Couverture de tests manquante | `MessageFactory`, `DisponibiliteFactory`, tests de conflits de réservation, tests de paiement sécurisé, tests de rôle. |
| 5.8 | CI | GitHub Actions : `composer install`, `npm ci && npm run build`, `php artisan test`, `pint --test`. |

---

## Ordre d'exécution recommandé

```
0. Restaurer l'application  ✅ 16/11/2026 ──►  application fonctionnelle, 47 tests verts
1. Sécurité (1.1/1.2 paiement → 1.5 middleware → 1.6 plafond → 1.7 Policies → 1.8 throttle)
                                    ──►  rôles et paiements fiables
2. Fiabilité (2.1 conflits, 2.2 planning, 2.3 cycle de vie)  ──►  métier conforme aux spec §14-15
3. Frontend + Refonte UI/UX  ✅ 17/11/2026 ──►  Design System v2, responsive mobile-first,
                                    13 items sur 15 corrigés (3.7 / 3.8 / 3.15 restants)
4. Complétion métier              ──►  MVP 1 → 2 → 3
5. Outillage (5.1 Git fait, 5.2 i18n fait)  ──►  continuité de travail

> 1.3 et 1.4 sont **déjà résolus au chantier 0** (rôle dans le `$fillable`, `MustVerifyEmail`
> rétabli) : ils ne sont plus à reprendre au chantier 1.
```

Chaque étape doit se terminer par : `php artisan test` vert + `vendor/bin/pint` propre + mise à jour de
`docs/PROGRESS.md` et `docs/CHANGELOG.md`.
