# Base de données — KARIM-CUT

> Schéma vérifié le 16/11/2026 sur la base de développement MySQL/MariaDB `karim_cut_db` (XAMPP, 127.0.0.1:3306).
> Les tests utilisent une base SQLite `:memory:` isolée (`phpunit.xml`).

## 0. Historique de migrations — reconstitué le 16/11/2026 ✅

**Constat initial :** 5 fichiers de migration étaient vides (0 octet) et 4 modèles Eloquent associés
l'étaient aussi. Le schéma ci-dessous avait donc été reconstitué depuis le **schéma réel de la base**,
et non depuis les migrations.

**Chantier 0 :** les 5 migrations et les 4 modèles ont été écrits à partir de ce schéma. Les
migrations recréent exactement le schéma en place (types, index, clés étrangères, valeurs par
défaut) et les colonnes ajoutées par les migrations ultérieures restent hors de leur périmètre
(`nom_service`, `lieu_prestation`, `adresse_rendez_vous`, `type_professionnel`, `ville`, `quartier`,
`adresse_salon`, `telephone_salon`, `photos`, `actif`).

| Fichier reconstitué | Ce qu'il crée |
|---|---|
| `database/migrations/2026_10_07_160000_add_role_and_contact_fields_to_users_table.php` | `users.phone`, `users.adresse`, `users.role` |
| `database/migrations/2026_10_07_160100_create_prestataires_profiles_table.php` | table `prestataires_profiles` |
| `database/migrations/2026_10_07_160200_create_services_table.php` | table `services` |
| `database/migrations/2026_10_07_160300_create_commandes_table.php` | table `commandes` |
| `database/migrations/2026_10_07_160400_create_settings_table.php` | table `settings` |

| Modèle reconstitué | Rôle |
|---|---|
| `app/Models/Commande.php` | réservations |
| `app/Models/Service.php` | catalogue de prestations |
| `app/Models/PrestataireProfile.php` | fiche salon / vitrine |
| `app/Models/Setting.php` | réglages clé/valeur |

État vérifié après le chantier 0 :
- `php artisan migrate:status` → **19 migrations « Ran »**, aucune en attente : les migrations
  reconstituées ne rejouent rien sur la base de développement, qui reste **inchangée**.
- `php artisan test` → **47 tests / 230 assertions verts** : le schéma se recrée désormais
  correctement sur une base vierge (SQLite `:memory:`).
- Données de développement intactes (contrôle par agrégats).

> ⚠️ **Commandes destructives interdites sans accord explicite** : `migrate:fresh`, `migrate:reset`, `db:wipe`.

## 1. Tables applicatives

### `users`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| name | varchar(255) | non | — |
| email | varchar(255) | non | unique (`users_email_unique`) |
| phone | varchar(255) | oui | — |
| adresse | varchar(255) | oui | — |
| email_verified_at | timestamp | oui | — |
| password | varchar(255) | non | — |
| role | varchar(255) | non | `client` |
| actif | tinyint(1) | non | 1 |
| remember_token | varchar(100) | oui | — |
| created_at / updated_at | timestamp | oui | — |

### `prestataires_profiles`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| user_id | bigint unsigned FK→users | non | **unique**, ON DELETE CASCADE |
| nom_salon | varchar(255) | oui | — |
| type_professionnel | varchar(255) | oui | — |
| ville / quartier / adresse_salon | varchar(255) | oui | — |
| telephone_salon | varchar(30) | oui | — |
| bio | text | oui | — |
| photo_vitrine | varchar(255) | oui | — |
| photos | json (longtext) | oui | — |
| accepte_domicile | tinyint(1) | non | 0 |
| statut_validation | varchar(255) | non | `en_attente` |
| created_at / updated_at | timestamp | oui | — |

### `services`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| nom_service | varchar(255) | non | — |
| description | text | oui | — |
| prix | decimal(10,2) | non | — |
| duree_minutes | int unsigned | non | — |
| type_service | varchar(255) | non | `salon` (`salon`/`domicile`) |
| created_at / updated_at | timestamp | oui | — |

### `commandes`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| client_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| nom_service | varchar(255) | oui | — |
| lieu_prestation | varchar(255) | non | `salon` (`salon`/`domicile`) |
| adresse_rendez_vous | text | oui | — |
| montant | decimal(10,2) | non | — |
| frais_deplacement | decimal(10,2) | non | 0.00 |
| montant_total | decimal(10,2) | non | — |
| commission_plateforme | decimal(10,2) | non | 0.00 |
| date_rendez_vous | datetime | non | — |
| statut | varchar(255) | non | `en_attente` |
| created_at / updated_at | timestamp | oui | — |

Cycle de statut (spec §15) : `en_attente` → `confirmee` → `en_cours` → `terminee` ; `annulee` / `refusee` en branches parallèles.

### `paiements`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| commande_id | bigint unsigned FK→commandes | oui | ON DELETE SET NULL |
| client_id / prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| montant / commission / montant_net | decimal(10,2) | non | — |
| moyen_paiement | varchar(255) | non | `cash` |
| statut | varchar(255) | non | `en_attente` |
| reference | varchar(255) | oui | — |
| created_at / updated_at | timestamp | oui | — |

### `reviews`
| Colonne | Type | Null | Défaut |
|---|---|---|---|
| id | bigint unsigned PK | non | auto |
| commande_id | bigint unsigned FK→commandes | non | **unique** (1 avis / commande), CASCADE |
| client_id / prestataire_id | bigint unsigned FK→users | non | CASCADE |
| note | tinyint unsigned | non | — |
| commentaire | text | oui | — |
| photo | varchar(255) | oui | — |

### `messages`
`id`, `commande_id` FK CASCADE, `user_id` FK CASCADE, `contenu` text, `lu_le` timestamp nullable, timestamps, index `(commande_id, created_at)`.

### `disponibilites`
`id`, `prestataire_id` FK CASCADE, `jour_semaine` tinyint unsigned (1–7), `ouvert` bool, `heure_debut`/`heure_fin` time nullable, timestamps, **unique (prestataire_id, jour_semaine)**.

### `abonnements`
`id`, `prestataire_id` FK CASCADE, `offre` varchar, `montant` unsigned int, `statut` varchar (défaut `en_attente`), `moyen_paiement`, `reference_paiement`, `valide_par` FK users SET NULL, `debut`/`fin` timestamp, timestamps, index `(prestataire_id, statut)`.

### `settings`
`id`, `key` varchar **unique**, `value` text, timestamps.

### `notifications`
Table standard Laravel : `id` uuid PK, `type`, `notifiable_type`/`notifiable_id` (morph, indexé), `data` text, `read_at`, timestamps.

## 2. Tables framework
`password_reset_tokens`, `sessions` (user_id indexé **sans** FK), `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `telescope_entries`, `telescope_entries_tags`, `telescope_monitoring`, `migrations`.

## 3. Index manquants (à créer)

| Table | Index recommandé | Motif |
|---|---|---|
| users | `(role)`, `(actif)` | filtres de recherche et middleware |
| users | `(created_at)` | tri `latest()` de la recherche |
| commandes | `(prestataire_id, statut, date_rendez_vous)` | planning prestataire |
| commandes | `(client_id, created_at)` | historique client |
| commandes | `(date_rendez_vous)` | détection de conflits |
| paiements | `(client_id)`, `(prestataire_id, statut)` | listes de paiement |
| paiements | **unique `(commande_id)`** | empêche le double paiement |
| reviews | `(client_id)`, `(prestataire_id)` | listes d'avis |
| messages | `(user_id, lu_le)` | compteur de non-lus |
| services | `(prestataire_id)`, `(type_service)`, `(prix)` | filtres de recherche |

> Note : sur MySQL/InnoDB un index est créé implicitement pour les clés étrangères ; ce n'est **pas** le cas sur SQLite, où la base de test s'exécute.

## 4. Intégrité des montants

- Devise : **XAF / FCFA, sans décimale** (`config/app.php` → `currency.decimals = 0`).
- Les colonnes sont en `decimal(10,2)` : sur-spécifié mais sans risque. `abonnements.montant` est en `unsignedInteger` (entier), cohérent avec le XAF.
- ⚠️ Deux règles d'arrondi divergent :
  - `PaiementController::store()` → `(int) round($montant * ($commission / 100))`
  - `PaiementFactory` → `round($amount * 0.05, 2)`
  À unifier (entier) pour que les chiffres de test et de production soient comparables.
- ⚠️ `frais_deplacement` est validé `nullable|integer|min:0` **sans plafond** : un client peut envoyer une valeur qui déborde `decimal(10,2)`.
- ⚠️ `statut` et `reference` du paiement sont lus **directement de la requête** (`PaiementController::store()`), sans validation : un client peut s'attribuer un paiement « payé » sans payer. Le taux de commission (`Setting::valueFor`) et les montants doivent être recalculés exclusivement côté serveur.

## 5. Entités du cahier des charges encore absentes

`employees`, `favorites`, `promotions`, `wallets`, `withdrawals`, `transactions`, `categories`, `service_variants`, `salons` (multi-salons), `loyalty_accounts`, `subscription_plans`, `galleries`, `roles`/`permissions`, `booking_status_history`, `days_off`, `availability_slots`, `cities`/`neighborhoods`.

`ville` et `quartier` sont des chaînes libres, pas des entités référencées.

## 6. Règles de sécurité sur la base

- **Ne jamais** exécuter `migrate:fresh`, `migrate:reset` ou `db:wipe` sur la base de développement sans accord explicite.
- Toujours vérifier `php artisan migrate --pretend` avant une migration sur `karim_cut_db`.
- Sauvegarde recommandée : `mysqldump -u root -p karim_cut_db > karim_cut_db_YYYY-MM-DD.sql`.
