# KARIM-CUT

**Marketplace de réservation de salons de coiffure, barber et beauté — Cameroun.**

KARIM-CUT met en relation des clients avec des salons, barbers et coiffeurs indépendants :
découverte, catalogue de prestations, prise de rendez-vous en ligne, gestion des disponibilités,
paiements, avis, messagerie, abonnements professionnels et administration centralisée.

---

## ✅ État au 16/11/2026 — application restaurée

Un audit du 16/11/2026 avait mis en évidence que **9 fichiers source étaient vides (0 octet)** :

- 5 migrations (`database/migrations/2026_10_07_1600{00,100,200,300,400}_*.php`)
- 4 modèles Eloquent (`app/Models/{Commande,Service,PrestataireProfile,Setting}.php`)

Ces fichiers ont été **reconstitués à partir du schéma MySQL réel** de la base de développement
(relevé en lecture seule) : l'application refonctionne et la suite de tests est **entièrement
verte (47 tests / 230 assertions)**.

Aucune commande destructrice (`migrate:fresh`, `db:wipe`, `migrate:reset`) n'a été exécutée et
**aucune donnée n'a été perdue** : les 19 migrations restent enregistrées comme appliquées sur
`karim_cut_db`.

Le détail des corrections est consigné dans [`docs/CHANGELOG.md`](docs/CHANGELOG.md) et
[`docs/PROGRESS.md`](docs/PROGRESS.md) ; la suite du plan dans
[`docs/DEVELOPMENT_PLAN.md`](docs/DEVELOPMENT_PLAN.md).

---

## Stack technique

| | |
| --- | --- |
| Backend | Laravel 12.69.3 · PHP 8.2 |
| Frontend | Inertia 2 · Vue 3.5 · Tailwind CSS 3.4 · Vite 7 |
| Base de données | MySQL 8 / MariaDB 10.4 (XAMPP en local) · SQLite pour les tests |
| Devise | XAF (FCFA), 0 décimale |
| Fuseau horaire | Africa/Douala · Langue `fr` |

## Installation rapide

Prérequis : PHP ≥ 8.2, Composer 2, Node ≥ 20, MySQL/MariaDB (XAMPP).

```bash
composer install
npm install
cp .env.example .env          # Windows : copy .env.example .env
php artisan key:generate
php artisan storage:link      # photos des salons servies via /storage
php artisan migrate
npm run build
php artisan serve
```

Configuration MySQL attendue (`.env`) :

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=karim_cut_db
DB_USERNAME=root
DB_PASSWORD=
```

Détail complet : [`docs/INSTALLATION.md`](docs/INSTALLATION.md).

## Commandes utiles

```bash
php artisan test          # suite de tests (SQLite :memory:, n'affecte pas la base de dev)
vendor/bin/pint           # formatage du code
npm run dev               # Vite, rechargement à chaud
composer dev              # serveur + queue + logs + Vite
php artisan db:seed       # données de démonstration
```

## Espaces de l'application

| Espace | Accès | Contenu |
| --- | --- | --- |
| Public | libre | accueil, annuaire des professionnels, fiche salon |
| Client | `role:client` | réservations, paiements, avis, notifications, messagerie |
| Prestataire | `role:prestataire` | dashboard, fiche salon + galerie, prestations, planning, commandes, abonnements |
| Admin | `role:admin` | pilotage du salon (⚠️ données de démonstration codées en dur) |
| Super Admin | `role:super_admin` | KPI plateforme, validation des professionnels, commission, abonnements, utilisateurs |

## Documentation

| | |
| --- | --- |
| [`docs/PROGRESS.md`](docs/PROGRESS.md) | **Point d'entrée en session** : avancement, tâches, tests, décisions |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Architecture technique |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Schéma de la base et intégrité des montants |
| [`docs/FEATURES.md`](docs/FEATURES.md) | Ce qui est fait, ce qui est partiel, ce qui manque |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Revue de sécurité |
| [`docs/DEVELOPMENT_PLAN.md`](docs/DEVELOPMENT_PLAN.md) | Plan de reprise du développement |
| [`docs/CHANGELOG.md`](docs/CHANGELOG.md) | Historique |
| [`docs/INSTALLATION.md`](docs/INSTALLATION.md) | Installation et déploiement |
| [`cahier-des-charges.md`](cahier-des-charges.md) | Spécification fonctionnelle (47 sections) |

## Licence

Projet propriétaire. Tous droits réservés.
