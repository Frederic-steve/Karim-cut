# Changelog — KARIM-CUT

Format inspiré de Keep a Changelog. Les versions sont datées.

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

### Aucune modification de code
Aucun fichier applicatif n'a été modifié à ce stade : la phase d'audit est documentaire uniquement.
Les corrections sont listées dans `docs/DEVELOPMENT_PLAN.md` et attendent la validation du responsable.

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
