# Changelog — KARIM-CUT

Format inspiré de Keep a Changelog. Les versions sont datées.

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
