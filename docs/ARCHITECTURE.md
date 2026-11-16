# Architecture technique — KARIM-CUT

> État au 16/11/2026. Ce document décrit l'architecture **réelle** du code, pas celle rêvée.
> Voir `docs/PROGRESS.md` pour l'avancement et `docs/DEVELOPMENT_PLAN.md` pour la suite.

## 1. Vue d'ensemble

```
Navigateur (SPA Vue 3)
        │  Inertia 2 (JSON + props, pas d'API REST publique)
        ▼
Laravel 12 (routes/web.php)
        │
        ├─ Middleware : auth → verified → role:<rôle> → EnsureAccountIsActive
        │
        ├─ Contrôleurs (app/Http/Controllers)
        │     ClientDashboardController, PrestataireDashboardController,
        │     PrestataireProfileController, PaiementController, ReviewController,
        │     MessagerieController, NotificationController, AbonnementController,
        │     AdminDashboardController, SuperAdminDashboardController,
        │     SuperAdminAbonnementController, SuperAdminUserController
        │
        ├─ Modèles Eloquent (app/Models)
        │     User, Commande, Service, PrestataireProfile, Paiement, Review,
        │     Message, Disponibilite, Abonnement, Setting
        │
        └─ MySQL / MariaDB 10.4 (XAMPP) — base `karim_cut_db`
```

## 2. Stack technique (versions vérifiées le 16/11/2026)

| Composant | Version installée | Cible / commentaire |
|---|---|---|
| PHP | 8.2.12 (ZTS, `C:\xampp\php`) | 8.2 minimum (`composer.json` : `php: ^8.2`) |
| Laravel | 12.69.3 | Patch 12.72.0 disponible |
| Inertia | `inertiajs/inertia-laravel` 2.0.28 | v3 dispo mais **majeure**, non recommandée sans migration |
| Inertia Vue | `@inertiajs/vue3` 2.3.28 | 3.x dispo (majeure) |
| Vue | 3.5.43 | — |
| Vite | 7.3.7 | 8.x dispo (majeure) |
| Tailwind CSS | **3.4.19** (via PostCSS) | 4.x dispo, **migration non triviale** (voir §6) |
| Node | v22.21.0 / npm 10.9.4 | — |
| Composer | 2.10.3 | — |
| PHPUnit | 11.5.56 | — |
| Pest | 3.8.7 (installé, **non utilisé** : les tests sont en PHPUnit) | — |

## 3. Organisation des espaces (rôles)

| Espace | Middleware | Routes | Contrôleur principal |
|---|---|---|---|
| Public | — | `/`, `/professionnels`, `/professionnels/{id}` | `ClientDashboardController` |
| Client | `auth`, `verified`, `role:client` | `/client/*` | `ClientDashboardController` |
| Prestataire | `auth`, `verified`, `role:prestataire` | `/prestataire/*` | `PrestataireDashboardController`, `PrestataireProfileController` |
| Admin salon | `auth`, `verified`, `role:admin` | `/admin/*` | `AdminDashboardController` |
| Super Admin | `auth`, `verified`, `role:super_admin` | `/super-admin/*` | `SuperAdminDashboardController` |

- La redirection après connexion est faite par la route `/dashboard` (`routes/web.php:34`), qui aiguille selon `Auth::user()->role`.
- Le rôle est stocké dans `users.role` (chaîne libre : `client`, `prestataire`, `admin`, `super_admin`).
- `EnsureAccountIsActive` déconnecte les comptes suspendus (`users.actif = 0`).

## 4. Frontend

- Inertia 2 + Vue 3, pages dans `resources/js/Pages/**` (≈ 40 pages).
- Résolution des pages par glob (`resources/js/app.js`) : `resolvePageComponent('./Pages/${name}.vue', import.meta.glob('./Pages/**/*.vue'))`.
- Layouts : `PublicLayout`, `GuestLayout`, `AuthenticatedLayout`.
- Composants réutilisables dans `resources/js/Components` (Breeze) + `lucide-vue-next` pour les icônes.
- Formatage monnaie centralisé : `resources/js/utils/currency.js` + `App\Support\CurrencyFormatter` (FCFA, 0 décimale, séparateur ` `).
- Build : `npm run dev` (Vite) / `npm run build` → `public/build`.

## 5. Base de données

- 19 migrations (5 d'entre elles sont **vides**, voir `docs/PROGRESS.md`).
- 23 tables dans la base de développement MySQL (`karim_cut_db`).
- Tests : SQLite `:memory:` (`phpunit.xml`), jamais la base de développement.
- Devise : XAF / FCFA, 0 décimale.

Détail table par table : `docs/DATABASE.md`.

## 6. Points d'attention techniques

1. **Double installation Tailwind** : `package.json` déclare `tailwindcss ^3.2.1` **et** `@tailwindcss/vite ^4.0.0`. Le projet n'utilise que la v3 (`resources/css/app.css` contient les directives `@tailwind base/components/utilities`, et `postcss.config.js` enregistre le plugin PostCSS `tailwindcss`). `@tailwindcss/vite` est installé mais **inutilisé**, et il embarque sa **propre copie de Tailwind v4** dans `node_modules/@tailwindcss/vite/node_modules/tailwindcss`. Risque : activation accidentelle du plugin v4 → CSS cassé. Correctif recommandé : retirer `@tailwindcss/vite` des dépendances (ou migrer proprement en v4 dans un chantier dédié).
2. **Le `@vite()` de `resources/views/app.blade.php` liste en plus la page courante** (`resources/js/Pages/{$page['component']}.vue`) :|pages à la fois via le glob dynamique (chunk) et comme entrée Vite. Redondant, sans erreur constatée, mais source de doublons de chargement.
3. **Données de démonstration codées en dur** dans `AdminDashboardController` (`147` prestataires, `640` commandes, `2 440 000 FCFA`) et `ClientDashboardController` (`Prestataires favoris = 08`) — ces valeurs ne proviennent pas de la base.
4. **Pas de dépôt Git** : le projet n'est pas versionné (`.git` absent). Aucune sauvegarde ni historique n'existe en dehors de `vendor/` et `node_modules/`.
5. `config/database.php` : `'engine' => null` pour MySQL → sur un serveur dont le moteur par défaut n'est pas InnoDB, les clés étrangères sont silencieusement ignorées.
6. `config/database.php` : fallback `'database' => 'laravel'` et identifiants `root`/mot de passe vide codés en dur (acceptable en XAMPP local, à durcir en production).

## 7. Modèle de données simplifié

```
users ──1:1── prestataires_profiles
  │                │
  │                └── services (prestataire_id)
  │
  ├──1:n── commandes (client_id / prestataire_id)
  │             ├──1:n── messages
  │             ├──1:1── paiements
  │             └──1:1── reviews (unique commande_id)
  │
  ├──1:n── abonnements (prestataire_id, validé_par)
  └──1:n── disponibilites (prestataire_id, unique jour_semaine)
```

`settings` est une table clé/valeur (ex. `commission_plateforme`).
