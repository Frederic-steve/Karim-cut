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
| --- | --- |
| `database/migrations/2026_10_07_160000_add_role_and_contact_fields_to_users_table.php` | `users.phone`, `users.adresse`, `users.role` |
| `database/migrations/2026_10_07_160100_create_prestataires_profiles_table.php` | table `prestataires_profiles` |
| `database/migrations/2026_10_07_160200_create_services_table.php` | table `services` |
| `database/migrations/2026_10_07_160300_create_commandes_table.php` | table `commandes` |
| `database/migrations/2026_10_07_160400_create_settings_table.php` | table `settings` |

| Modèle reconstitué | Rôle |
| --- | --- |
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
>
> **Migration du 25/11/2026 — appliquée sur la base de développement.** La migration
> `2026_11_25_090000_create_categories_and_service_variants_tables.php` est **strictement
> additive** (deux tables neuves, deux colonnes sur `services`, deux colonnes sur `commandes`,
> aucun `DROP`, aucune donnée touchée). Elle a été appliquée le 25/11/2026 par
> `php artisan migrate --force` (`migrate:status` → *Ran*) : **aucune donnée existante n'a été
> modifiée ni supprimée**.
>
> **Migrations du 12/12/2026 — appliquées sur la base de développement.** Les trois migrations de
> la vague 4 (`2026_12_12_090000_create_relances_table.php`,
> `2026_12_12_100000_create_promotions_tables.php`,
> `2026_12_12_100100_add_promotion_to_commandes_table.php`) sont **strictement additives** :
> trois tables neuves (`relances`, `promotions`, `promotion_usages`) et deux colonnes sur
> `commandes` (`promotion_id`, `remise`), **aucun `DROP`, aucune donnée existante touchée**.
> Le SQL a été vérifié par `php artisan migrate --pretend` (voir §1), puis les trois migrations ont
> été appliquées le 12/12/2026 sur `karim_cut_db` par `php artisan migrate --force`
> (`migrate:status` → *Ran*). Le SQL ne contient que des ajouts. Effectifs relevés **après** la
> migration : 10 utilisateurs, 3 commandes, 2 paiements, 1 abonnement, 7 prestations ; les 3 tables
> neuves sont vides. Aucun relevé n'avait été fait avant : ces chiffres ne sont pas une comparaison.

## 1. Tables applicatives

### `users`

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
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
| --- | --- | --- | --- |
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
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| nom_service | varchar(255) | non | — |
| description | text | oui | — |
| image | varchar(255) | oui | — — **ajouté le 22/11/2026** (illustration de la prestation, chemin relatif sur le disque `public`) |
| prix | decimal(10,2) | non | — |
| duree_minutes | int unsigned | non | — |
| type_service | varchar(255) | non | `salon` (`salon`/`domicile`) |
| category_id | bigint unsigned FK→categories | oui | ON DELETE SET NULL — **ajouté le 25/11/2026** (catégorie de la prestation, taxonomie globale) |
| statut | varchar(20) | non | `actif` (`actif`/`inactif`) — **ajouté le 25/11/2026** ; contrainte `CHECK` en MySQL / MariaDB |
| created_at / updated_at | timestamp | oui | — |

### `commandes`

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| client_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| employee_id | bigint unsigned FK→employees | oui | ON DELETE SET NULL — **ajouté le 21/11/2026** (employé chargé de la prestation) |
| service_id | bigint unsigned FK→services | oui | ON DELETE SET NULL — **ajouté le 18/11/2026** |
| nom_service | varchar(255) | oui | — |
| service_variant_id | bigint unsigned FK→service_variants | oui | ON DELETE SET NULL — **ajouté le 25/11/2026** (variante réservée) |
| nom_variante | varchar(120) | oui | **ajouté le 25/11/2026** — libellé figé de la variante retenue, lisible même après suppression de la variante |
| duree_minutes | int unsigned | oui | **ajouté le 18/11/2026** (durée figée au moment de la réservation) |
| lieu_prestation | varchar(255) | non | `salon` (`salon`/`domicile`) |
| adresse_rendez_vous | text | oui | — |
| montant | decimal(10,2) | non | — |
| frais_deplacement | decimal(10,2) | non | 0.00 |
| montant_total | decimal(10,2) | non | — |
| commission_plateforme | decimal(10,2) | non | 0.00 |
| taux_commission | decimal(5,2) | oui | **ajouté le 18/11/2026** — taux **figé** au moment de la réservation |
| date_rendez_vous | datetime | non | — |
| statut | varchar(255) | non | `en_attente` |
| created_at / updated_at | timestamp | oui | — |

Cycle de statut (spec §15) : `en_attente` → `confirmee` → `terminee` (ou `no_show`) ;
`annulee` / `refusee` en branches parallèles. Les transitions autorisées sont décrites par
`Commande::TRANSITIONS` et contrôlées côté serveur (409 sinon).

> `taux_commission` est **nullable** pour les commandes antérieures au 18/11/2026 : le paiement
> utilise alors le taux global du moment. Une commande nouvelle l'a toujours renseigné.

### `paiements`

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| commande_id | bigint unsigned FK→commandes | oui | ON DELETE SET NULL |
| client_id / prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| montant / commission / montant_net | decimal(10,2) | non | — |
| moyen_paiement | varchar(255) | non | `cash` |
| statut | varchar(255) | non | `en_attente` |
| reference | varchar(255) | oui | — |
| canal | varchar(255) | non | `direct` |
| reference_transaction | varchar(120) | oui | — |
| created_at / updated_at | timestamp | oui | — |

> `canal` distingue un paiement **direct** au professionnel d'un paiement passé par le
> **collecteur** de la plateforme (`collecteur`). `reference_transaction` porte la référence de la
> transaction chez l'opérateur Mobile Money, saisie par le client : elle sert à rapprocher le
> règlement du relevé du compte collecteur. Les deux colonnes ont été ajoutées le **23/11/2026**
> par des migrations **additives** : aucune ligne existante n'a été modifiée (les paiements
> antérieurs restent `direct`).

### `reviews`

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| commande_id | bigint unsigned FK→commandes | non | **unique** (1 avis / commande), CASCADE |
| client_id / prestataire_id | bigint unsigned FK→users | non | CASCADE |
| note | tinyint unsigned | non | — |
| commentaire | text | oui | — |
| photo | varchar(255) | oui | — |

### `messages`

`id`, `commande_id` FK CASCADE, `user_id` FK CASCADE, `type` (texte, image, video, audio), `contenu` text **nullable** (un vocal n'a pas de texte), `lu_le` timestamp nullable, `modifie_le` timestamp nullable, `client_uuid` uuid nullable (anti-doublon, unique avec `user_id`), timestamps, index `(commande_id, created_at)`.

Migration `2026_12_30_090000_add_media_and_edition_to_messages_table.php` (02/01/2027) : colonnes ajoutées et `contenu` rendu facultatif ; tables `message_pieces_jointes` (message, type, chemin privé, mime, taille, durée, largeur, hauteur, nom d'origine), `conversations_epinglees` (utilisateur, commande, unique) et `appels` (commande, appelant, appelé, statut, décroché le, terminé le, durée). Migration `2026_12_30_052051_create_personal_access_tokens_table.php` : jetons Sanctum de l'API Android. **Appliquées sur `karim_cut_db` le 02/01/2027** sur accord du responsable, après `migrate --pretend` (aucun `DROP`) : effectifs identiques avant et après (10 utilisateurs, 3 commandes, 4 messages, 2 paiements, 3 abonnements, 7 prestations) ; les 4 messages existants ont reçu le type `texte`.

### `disponibilites`

`id`, `prestataire_id` FK CASCADE, `jour_semaine` tinyint unsigned (1–7), `ouvert` bool, `heure_debut`/`heure_fin` time nullable, timestamps, **unique (prestataire_id, jour_semaine)**.

### `abonnements`

`id`, `prestataire_id` FK CASCADE, `offre` varchar, `montant` unsigned int, `statut` varchar (défaut `en_attente`), `moyen_paiement`, `reference_paiement`, `valide_par` FK users SET NULL, `debut`/`fin` timestamp, timestamps, index `(prestataire_id, statut)`.

### `settings`

`id`, `key` varchar **unique**, `value` text, timestamps.

Table clé/valeur utilisée pour les réglages de la plateforme. **Aucune migration n'est nécessaire**
pour ajouter un réglage : la clé est créée à la première écriture.

| Clé | Contenu | Défaut | Écrit par |
| --- | --- | --- | --- |
| `commission_plateforme` | taux de commission en pourcentage (nombre) | `5` | Super Admin (`/super-admin/reglages`) |
| `numero_orange_money` | numéro Orange Money de collecte de la plateforme | *(vide)* | Super Admin (`/super-admin/reglages`) |
| `numero_mtn_momo` | numéro MTN Mobile Money de collecte de la plateforme | *(vide)* | Super Admin (`/super-admin/reglages`) |
| `email_administration` | e-mail d'administration de la plateforme | *(vide)* | Super Admin (`/super-admin/reglages`) |

> Une valeur vide vaut « non renseigné » : **aucune clé n'est jamais supprimée** (voir
> `App\Support\ReglagesPlateforme::enregistrerTexte()`).

### `notifications`

Table standard Laravel : `id` uuid PK, `type`, `notifiable_type`/`notifiable_id` (morph, indexé), `data` text, `read_at`, timestamps.

### `favorites` — ✅ ajoutée le 19/11/2026 (chantier 4, vague 1a)

Migration `2026_11_18_120000_create_favorites_table.php` — **additive**, aucune donnée existante
n'est touchée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| user_id | bigint unsigned FK→users | non | ON DELETE CASCADE — le client |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE — le professionnel |
| created_at / updated_at | timestamp | oui | — |

| Index | Motif |
| --- | --- |
| **unique `(user_id, prestataire_id)`** | un professionnel ne peut être mis en favori qu'une fois par client |
| `(prestataire_id)` | compte de favoris d'un professionnel |

> La table ne porte **aucune** colonne `actif` : un favori est créé ou supprimé (`DELETE`).
> La suppression du client ou du professionnel supprime automatiquement ses favoris (CASCADE).

### `employees` — ✅ ajoutée le 21/11/2026 (chantier 4, vague 1b)

Migration `2026_11_21_090000_create_employees_table.php` — **additive**, aucune donnée existante
n'est touchée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE — le salon qui l'emploie |
| user_id | bigint unsigned FK→users | oui | ON DELETE CASCADE — **unique** : le compte de connexion (rôle `employe`) |
| nom | varchar(255) | non | — |
| poste | varchar(255) | non | — |
| telephone | varchar(255) | oui | — |
| photo | varchar(255) | oui | — (chemin sur le disque `public`) |
| statut | varchar(255) | non | `actif` (`actif`/`inactif`) |
| created_at / updated_at | timestamp | oui | — |

| Index | Motif |
| --- | --- |
| `(prestataire_id)` | liste des employés d'un salon |
| **unique `(user_id)`** | un compte de connexion ne peut être lié qu'à une seule fiche employé |

> `user_id` est **nullable** : un employé peut être selectionné par les clients sans disposer
> d'accès personnel. La suppression du compte supprime la fiche (CASCADE) ; c'est pourquoi un
> employé qui a déjà des réservations n'est pas supprimé, mais passé en `inactif`.

### `employee_services` — ✅ ajoutée le 21/11/2026 (chantier 4, vague 1b)

Migration `2026_11_21_090000_create_employees_table.php` — table pivot : les prestations qu'un
employé est autorisé à réaliser.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| employee_id | bigint unsigned FK→employees | non | ON DELETE CASCADE |
| service_id | bigint unsigned FK→services | non | ON DELETE CASCADE |
| created_at / updated_at | timestamp | oui | — |

| Index | Motif |
| --- | --- |
| **unique `(employee_id, service_id)`** | une prestation n'est déclarée qu'une fois par employé |
| `(service_id)` | liste des employés autorisés sur une prestation |

> Un employé **sans** ligne dans ce pivot est autorisé à **toutes** les prestations du salon : le
> pivot est un filtre, pas une liste blanche obligatoire.

### `services.image` — ✅ ajoutée le 22/11/2026 (illustrations des prestations)

Migration `2026_11_21_160000_add_image_to_services_table.php` — **additive**, une seule colonne
nullable, aucune ligne existante modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| image | varchar(255) | oui | — |

> La colonne contient un **chemin relatif** vers le fichier stocké sur le disque `public`
> (`prestataires/{id}/prestations/{service_id}/...`). L'URL publique est calculée au moment de
> l'affichage (`App\Support\ImageFichier::url()`), jamais stockée en base : un changement de
> dossier de stockage ne demande pas de mise à jour des données.

### `virements` — ✅ ajoutée le 23/11/2026 (collecteur de la plateforme, vague C)

Migration `2026_11_23_090100_create_virements_table.php` — **table neuve**, aucune ligne existante
modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| paiement_id | bigint unsigned FK→paiements | non | **UNIQUE**, ON DELETE CASCADE |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| montant | decimal(10,2) | non | — |
| commission | decimal(10,2) | non | `0` |
| numero_destinataire | varchar(30) | oui | — |
| statut | varchar(255) | non | `a_virer` |
| reference | varchar(255) | oui | — |
| date_virement | timestamp | oui | — |
| created_at / updated_at | timestamp | oui | — |

Index : `(prestataire_id, statut)`.

> Un reversement est l'**ordre de transfert** du montant net d'un paiement collecté par la
> plateforme vers le compte Mobile Money du professionnel. Il est **créé automatiquement** à
> l'instant du paiement. Le **transfert effectif est exécuté manuellement** depuis le compte
> collecteur (aucune API marchande MTN / Orange n'est connectée), puis confirmé :
> `a_virer` → `vire`, avec `date_virement` horodatée.
> `paiement_id` est **unique** : un paiement ne peut porter qu'un seul reversement.
> `numero_destinataire` est **nullable** : un professionnel sans numéro connu ne bloque pas le
> paiement, l'administration complète la destination au moment du virement.

### `categories` — ✅ ajoutée le 25/11/2026 (catégories de prestations, chantier 4 vague 1c)

Migration `2026_11_25_090000_create_categories_and_service_variants_tables.php` — **table neuve**,
aucune ligne existante modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| nom | varchar(100) | non | **unique** |
| description | text | oui | — |
| actif | tinyint(1) | non | 1 |
| ordre | int unsigned | non | 0 |
| created_at / updated_at | timestamp | oui | — |

> Taxonomie **globale à la plateforme** : gérée par le Super Admin, proposée aux professionnels
> dans leur formulaire de prestation. `nom` est unique. Une catégorie **désactivée** reste lisible
> mais n'est plus proposée dans les formulaires. **Une catégorie porteuse de prestations ne peut
> pas être supprimée** (la désactivation est l'alternative) : la suppression est refusée côté
> serveur, avec un message invitant à désactiver.

### `service_variants` — ✅ ajoutée le 25/11/2026 (variantes de prestations, chantier 4 vague 1c)

Migration `2026_11_25_090000_create_categories_and_service_variants_tables.php` — **table neuve**,
aucune ligne existante modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| service_id | bigint unsigned FK→services | non | ON DELETE CASCADE |
| nom | varchar(120) | non | — |
| description | text | oui | — |
| prix | decimal(10,2) | non | — |
| duree_minutes | int unsigned | non | — |
| actif | tinyint(1) | non | 1 |
| created_at / updated_at | timestamp | oui | — |

Index : `service_id`. Unicité : `(service_id, nom)` — une prestation ne peut pas proposer deux
variantes de même nom.

> Chaque variante porte **son propre prix et sa propre durée** : au moment de la réservation, le
> serveur les **recalcule** à partir de la variante (`App\Support\ReservationBooking`) — le
> navigateur ne peut pas les fixer. La variante retenue est **figée** sur la commande
> (`service_variant_id` + `nom_variante`).

### `relances` — ✅ ajoutée le 12/12/2026 (relances de rendez-vous, vague 4a)

Migration `2026_12_12_090000_create_relances_table.php` — **table neuve**, aucune ligne existante
modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| commande_id | bigint unsigned FK→commandes | non | ON DELETE CASCADE |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| client_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| date_rendez_vous | date | non | — |
| message | text | non | — |
| created_at / updated_at | timestamp | oui | — |

Index : `(commande_id, created_at)` et `(prestataire_id, created_at)`.

> Une relance est la **trace** d'un rappel adressé à un client pour un rendez-vous à venir. Le
> message est **composé par le serveur** (date, prestation, prix, salon) et peut être complété
> par un message libre du professionnel ; il est archivé tel qu'il a été envoyé, de sorte que
> l'historique reste lisible même si la commande change ensuite. `prestataire_id` et `client_id`
> sont **dénormalisés** à dessein : l'historique ne dépend pas de l'état courant de la commande.

### `promotions` — ✅ ajoutée le 12/12/2026 (promotions des professionnels, vague 4b)

Migration `2026_12_12_100000_create_promotions_tables.php` — **table neuve**, aucune ligne
existante modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| type | varchar(40) | non | — |
| titre | varchar(255) | non | — |
| description | text | oui | — |
| valeur | decimal(10,2) | non | `0` |
| unite_valeur | varchar(20) | non | `pourcentage` |
| service_id | bigint unsigned FK→services | oui | ON DELETE SET NULL |
| date_debut | date | oui | — |
| date_fin | date | oui | — |
| heure_debut | time | oui | — |
| heure_fin | time | oui | — |
| jours | json | oui | — |
| max_utilisations | int unsigned | oui | — |
| max_utilisations_par_client | int unsigned | oui | — |
| code | varchar(40) | oui | — |
| actif | tinyint(1) | non | 1 |
| created_at / updated_at | timestamp | oui | — |

Index : `(prestataire_id, actif)`. Unicité : `(prestataire_id, code)`.

> Les sept mécanismes de la spec §26 tiennent dans `type` : `reduction_pourcentage`,
> `reduction_fixe`, `prestation_offerte`, `promotion_periode`, `offre_nouveau_client`,
> `offre_anniversaire`, `offre_heures_creuses`. `unite_valeur` rend `valeur` non ambiguë :
> `pourcentage` ou `montant` (FCFA), jamais les deux. `service_id` est **nullable** — une
> promotion sans prestation vise tout le catalogue du professionnel — mais il est **obligatoire**
> pour une prestation offerte. `jours` est un tableau JSON : `1` = lundi … `7` = dimanche.
> Les deux plafonds sont **nullables** : `null` signifie « sans limite ». Le `code` saisi par le
> client est **unique par professionnel**.

### `promotion_usages` — ✅ ajoutée le 12/12/2026 (traces d'utilisation des promotions, vague 4b)

Migration `2026_12_12_100000_create_promotions_tables.php` — **table neuve**, aucune ligne
existante modifiée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| id | bigint unsigned PK | non | auto |
| promotion_id | bigint unsigned FK→promotions | non | ON DELETE CASCADE |
| commande_id | bigint unsigned FK→commandes | non | ON DELETE CASCADE |
| client_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| remise | decimal(10,2) | non | `0` |
| created_at / updated_at | timestamp | oui | — |

Index : `(promotion_id, client_id)` et `(commande_id)`.

> Une ligne par réservation ayant appliqué une promotion. C'est **cette table** qui permet de
> vérifier les plafonds (`max_utilisations`, `max_utilisations_par_client`) et de mesurer l'effet
> réel d'une promotion. La ligne est écrite **dans la même transaction** que la commande : un
> usage ne peut pas exister sans la réservation qui l'a produit.

### `commandes.promotion_id` et `commandes.remise` — ✅ ajoutées le 12/12/2026 (vague 4b)

Migration `2026_12_12_100100_add_promotion_to_commandes_table.php` — **colonnes ajoutées**, aucune
ligne existante modifiée ni supprimée.

| Colonne | Type | Null | Défaut |
| --- | --- | --- | --- |
| promotion_id | bigint unsigned FK→promotions | oui | ON DELETE SET NULL |
| remise | decimal(10,2) | non | `0` |

> `promotion_id` est **nullable** : les commandes antérieures au 12/12/2026 n'en portent aucune.
> `remise` vaut `0` par défaut : une commande sans promotion porte donc une remise nulle. Le
> **montant total** tient déjà compte de la remise (il est recalculé par le serveur au moment de
> la réservation) : ces deux colonnes expliquent *pourquoi* il est inférieur au prix du
> catalogue, sans jamais le recalculer à la lecture.

### `paiements_abonnement` — ✅ créée le 22/12/2026, appliquée sur `karim_cut_db` le 29/12/2026

Migration `2026_12_22_090000_create_paiements_abonnement_table.php` — **table neuve**, aucune
ligne existante modifiée. Appliquée le 29/12/2026 sur accord du responsable : effectifs relevés
**avant et après** identiques (10 utilisateurs, 3 abonnements, 3 commandes, 2 paiements,
7 prestations) ; la table neuve est vide. Suivi des paiements automatiques d'abonnement par Mobile Money ; elle
reste vide tant que le paiement automatique n'est pas activé (voir `docs/FEATURES.md` §30).

| Colonne | Type | Null | Défaut / contrainte |
| --- | --- | --- | --- |
| id | bigint unsigned | non | clé primaire |
| abonnement_id | bigint unsigned FK→abonnements | non | ON DELETE CASCADE |
| prestataire_id | bigint unsigned FK→users | non | ON DELETE CASCADE |
| operateur | varchar(20) | non | `mtn_momo` ou `orange_money` |
| numero_masque | varchar(20) | non | seuls les deux derniers chiffres sont lisibles |
| montant | int unsigned | non | prix de la formule, fixé par le serveur |
| reference | uuid | non | unique, transmise au fournisseur |
| reference_fournisseur | varchar(120) | oui | indexée |
| statut | varchar(20) | non | `en_attente` (indexé), `reussi`, `echoue` |
| confirme_le | timestamp | oui | — |
| created_at / updated_at | timestamp | oui | — |

> Le numéro complet du professionnel n'est **jamais** enregistré : il n'est transmis qu'au
> fournisseur, au moment de la demande.

## 2. Tables framework

`password_reset_tokens`, `sessions` (user_id indexé **sans** FK), `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `telescope_entries`, `telescope_entries_tags`, `telescope_monitoring`, `migrations`.

## 3. Index — ✅ créés le 18/11/2026 (chantier 2)

Migration `2026_11_18_100000_add_performance_indexes.php` — **20 index** ajoutés à la base de
développement. La migration est idempotente : un index déjà présent (vérifié via
`Schema::hasIndex()`) n'est pas recréé, et une colonne absente fait ignorer l'index.

| Table | Index | Motif |
| --- | --- | --- |
| users | `(role)`, `(actif)`, `(created_at)` | filtres de recherche et middleware, tri `latest()` |
| commandes | `(prestataire_id)`, `(client_id)`, `(date_rendez_vous)`, `(statut)` | planning, historique, détection de conflits |
| commandes | `(prestataire_id, statut, date_rendez_vous)` | planning du professionnel |
| commandes | `(client_id, created_at)` | historique du client |
| paiements | `(client_id)`, `(prestataire_id)`, `(statut)` | listes de paiement |
| paiements | `(prestataire_id, statut)` | statistiques du professionnel |
| paiements | **unique `(commande_id)`** | **une commande ne peut porter qu'un seul paiement** |
| reviews | `(client_id)`, `(prestataire_id)` | listes d'avis |
| messages | `(user_id)`, `(user_id, lu_le)` | compteur de non-lus |
| services | `(prestataire_id)`, `(type_service)` | filtres de recherche |
| services | `(category_id)` | **ajouté le 25/11/2026** — filtre par catégorie |
| service_variants | `(service_id)` | **ajouté le 25/11/2026** — variantes d'une prestation |
| commandes | `(service_variant_id)` | **ajouté le 25/11/2026** — variante figée sur la commande |

> Note : sur MySQL/InnoDB un index est créé implicitement pour les clés étrangères ; ce n'est **pas** le cas sur SQLite, où la base de test s'exécute.
>
> ⚠️ `php artisan migrate --pretend` **n'affiche pas** le DDL des index : en mode `pretend`,
> `Schema::hasColumn()` renvoie `false` (la requête `information_schema` ne renvoie aucune
> ligne), donc la migration décide qu'elle n'a rien à faire. Le DDL a été vérifié séparément avec
> `DB::pretend(...)`, qui produit bien ``alter table `users` add index `users_role_index`(`role`)``.

## 4. Contraintes `CHECK` — ✅ ajoutées le 18/11/2026 (chantier 2)

Migration `2026_11_18_110000_add_check_constraints.php` — **4 contraintes** au niveau du SGBD :

| Contrainte | Valeurs autorisées |
| --- | --- |
| `chk_users_role` | `client`, `prestataire`, **`employe`**, `admin`, `super_admin` |
| `chk_commandes_statut` | `en_attente`, `confirmee`, `refusee`, `annulee`, `terminee`, `no_show` |
| `chk_paiements_statut` | `en_attente`, `payé` |
| `chk_abonnements_statut` | `en_attente`, `actif`, `refuse`, `expire` |

- Ces contraintes **ne modifient aucune donnée** : si des lignes existantes violent la
  nomenclature, la contrainte est **postposée** et un avertissement est journalisé.
- **MySQL/MariaDB uniquement** : SQLite ne permet pas d'ajouter une contrainte CHECK à une table
  existante. La base de test (SQLite) s'en passe ; les mêmes règles sont vérifiées au niveau
  applicatif par les tests.
- ✅ **`chk_services_statut` ajoutée le 25/11/2026** (chantier 4, vague 1c) : la migration
  `2026_11_25_090000_create_categories_and_service_variants_tables.php` crée la contrainte
  `CHECK (statut IN ('actif','inactif'))` sur `services.statut`, **MySQL / MariaDB uniquement**
  (SQLite ne permet pas d'ajouter une contrainte CHECK à une table existante — la base de test
  s'en passe, la règle est vérifiée au niveau applicatif par les tests). La contrainte est
  **postposée** et un avertissement est journalisé si des lignes existantes violent la
  nomenclature ; elle est **supprimée** dans le `down()` de la migration.
- ✅ **`chk_users_role` complétée le 21/11/2026** (chantier 4, vague 1b) : la migration
  `2026_11_21_090100_add_employe_role_to_users_table.php` supprime la contrainte à 4 rôles et la
  recrée avec `employe`. La migration **refuse** de recréer la contrainte si des lignes existants
  portent un rôle hors liste, et son `down()` rétablit la contrainte à 4 rôles **seulement** si
  aucun employé n'existe (sinon le retour arrière serait impossible).

## 5. Intégrité des montants

- Devise : **XAF / FCFA, sans décimale** (`config/app.php` → `currency.decimals = 0`).
- Les colonnes sont en `decimal(10,2)` : sur-spécifié mais sans risque. `abonnements.montant` est en `unsignedInteger` (entier), cohérent avec le XAF.
- ✅ Arrondi **unifié** (chantier 1 et 2) : `(int) round($montant * ($taux / 100))` côté serveur
  (production) **et** dans `PaiementFactory` (tests) — les chiffres de test et de production sont
  comparables.
- ✅ `frais_deplacement` est plafonné (`FRAIS_DEPLACEMENT_MAX = 1 000 000`) et `montant_total` est
  recalculé côté serveur (chantier 1).
- ✅ Le taux de commission est **figé sur la commande** (`commandes.taux_commission`) au moment de
  la réservation ; le paiement utilise ce taux et non le taux global. Une commande antérieure au
  18/11/2026 sans taux figé utilise le taux global du moment.

## 6. Entités du cahier des charges encore absentes

`wallets`, `withdrawals`, `transactions`, `salons` (multi-salons), `loyalty_accounts`, `subscription_plans`, `galleries`, `roles`/`permissions`, `booking_status_history`, `days_off`, `availability_slots`, `cities`/`neighborhoods`.

> `favorites` n'y figure plus : la table existe depuis le 19/11/2026 (voir §1).
> `employees` et `employee_services` n'y figurent plus : les tables existent depuis le 21/11/2026
> (voir §1). `categories` et `service_variants` n'y figurent plus : les tables existent depuis le
> 25/11/2026 (voir §1). `promotions` et `promotion_usages` n'y figurent plus : les tables existent
> depuis le 12/12/2026 (voir §1). Restent absents : le planning **par employé** (`days_off`,
> `availability_slots`) et l'historique des statuts (`booking_status_history`).

`ville` et `quartier` sont des chaînes libres, pas des entités référencées.

## 7. Règles de sécurité sur la base

- **Ne jamais** exécuter `migrate:fresh`, `migrate:reset` ou `db:wipe` sur la base de développement sans accord explicite.
- Toujours vérifier `php artisan migrate --pretend` avant une migration sur `karim_cut_db` (attention à la limite sur les index signalée en §3).
- Sauvegarde recommandée : `mysqldump -u root -p karim_cut_db > karim_cut_db_YYYY-MM-DD.sql`.
- Les migrations du chantier 2 sont **additives** : aucune donnée n'a été supprimée ni modifiée.
