# Fonctionnalités — KARIM-CUT

> État réel au 18/11/2026 (chantier 2 — fiabilité fonctionnelle terminé). Une fonctionnalité n'est
> listée comme **opérationnelle** que si elle a été exécutée et vérifiée. Les points « ⚠️ » signalent
> un état partiel ou un défaut connu.

## Légende

- ✅ **Opérationnel** — implémenté, testé ou vérifié en exécution
- ⚠️ **Partiel** — implémenté mais incomplet ou defectueux
- ❌ **Absent** — non implémenté

---

## 1. Authentification (spec §17) ⚠️

Breeze / Laravel Fortify stack : inscription, connexion, déconnexion, réinitialisation de mot de passe,
confirmation de mot de passe, vérification de l'email.
- Session en base (`SESSION_DRIVER=database`), `SESSION_ENCRYPT=false` (⚠️ à activer en production).
- Limitation de débit sur la connexion (5 tentatives / minute, clé `email|ip`).
- ✅ **Vérification d'email active** : le contrat `MustVerifyEmail` a été rétabli sur `User`
  (chantier 0 du 16/11/2026) — le middleware `verified` s'applique désormais réellement (spec §17).
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — un `throttle:5,1` s'applique à l'inscription (et à la
  connexion), comme aux autres endpoints sensibles (réservation, avis et paiement `10,1`, messagerie
  `20,1`, abonnements `5,1`).

## 2. Rôles et espaces (spec §18) ⚠️

- 4 rôles : `client`, `prestataire`, `admin`, `super_admin` — stockés dans `users.role` (chaîne libre).
- Middleware `role:<rôle>` + redirection `/dashboard` selon le rôle.
- ✅ **Le rôle demandé à l'inscription est bien enregistré** (`role` est dans le `$fillable` de `User`,
  restauré au chantier 0 du 16/11/2026).
- ✅ **Le `PrestataireProfile` est créé à l'inscription** pour un compte `prestataire` — vérifié par
  `tests/Feature/MarketplaceUserFlowsTest.php`.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — le middleware `role` est désormais « fail-closed » : un
  rôle absent ou inconnu de `User::ROLES` est refusé (403) au lieu d'être traité comme `client`.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — 4 `Policy` créées (`CommandePolicy`, `PaiementPolicy`,
  `MessagePolicy`, `ReviewPolicy`) ; les contrôles d'accès sont centralisés par modèle et les
  contrôleurs délèguent via `$this->authorize(...)`.
- ⚠️ Le rôle `admin` (ADMIN_SALON de la spec §18) est un **stub sans aucune fonctionnalité réelle**.

## 3. Recherche de professionnels (spec §11) ⚠️

- Page publique `/professionnels` : filtres (catégorie, ville, quartier, prix, note, recherche texte),
  pagination, tri.
- ⚠️ Les `LIKE '%terme%'` en joker frontal rendent la recherche non indexable.
- ✅ **La note moyenne et le nombre d'avis sont calculés depuis les avis réels**
  (`App\Support\NoteAvis::parPrestataires()`) — la valeur « 4,9 » codée en dur a été supprimée le
  17/11/2026. Le format français (« 4,9 ») est converti avant l'affichage des étoiles.

## 4. Fiche prestataire / vitrine (spec §5) ✅

- `/professionnels/{prestataire}` : présentation du salon, prestations, galerie, avis.
- Espace `prestataire/profil` : édition de la fiche (nom du salon, type de profession, bio, téléphone,
  ville, quartier, adresse, acceptation des déplacements à domicile).
- Galerie : couverture + jusqu'à 8 photos, validation `image|mimes:jpg,jpeg,png,webp|max:5120`,
  stockage sur le disque `public` (`storage/prestataires/{id}/…`), suppression des fichiers orphelins.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — le **type MIME réel** des images est vérifié en plus de la
  validation Laravel : `verifierImages()` contrôle le MIME déclaré *et* la signature réelle du
  fichier (`getimagesize()`), et refuse tout fichier qui n'est pas un JPEG, PNG ou WebP valide.
- Statut de validation `en_attente` / `valide` — piloté par le Super Admin.
- ⚠️ Pas de traçabilité de la validation (pas de `validé_par` / `validé_le`).

## 5. Prestations / catalogue (spec §6, §7) ⚠️

- CRUD complet côté prestataire (`/prestataire/services`) : nom, description, prix, durée, type
  (`salon` / `domicile`).
- ⚠️ Pas de catégories, pas de variantes de prestation, pas de rattachement à un employé.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **les quotas des plans sont appliqués** : l'offre
  gratuite limite à **5 prestations** (`App\Support\PlanLimites`, valeurs dans
  `config/abonnements.php` → `limites`). Au-delà, la création est refusée avec un message
  invitant à souscrire une offre supérieure. Vérifié par
  `tests/Feature/ReservationReliabilityTest.php`.

## 6. Disponibilités / planning (spec §9) ⚠️

- Planning hebdomadaire par jour (`jour_semaine`, `ouvert`, `heure_debut`, `heure_fin`),
  contrainte d'unicité `(prestataire_id, jour_semaine)`.
- ⚠️ Granularité hebdomadaire uniquement : pas de dates précises, pas de congés, pas de créneaux d'occupation.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **le planning est lu au moment de réserver** :
  `App\Support\ReservationPlanning` détermine si le jour est ouvert et la fenêtre d'ouverture ;
  une réservation sur un jour fermé est refusée.
- ⚠️ La capacité de la journée est modélisée en **durée occupée** (minutes déjà réservées + durée
  demandée ≤ fenêtre d'ouverture) : il n'y a pas encore de créneaux horodatés ni de sélecteur
  d'heure dans l'interface.

## 7. Réservation (spec §13, §14) ✅ (chantier 2)

- Parcours client : recherche → fiche → formulaire (lieu de prestation, adresse, frais de
  déplacement) → création de commande.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — les frais de déplacement sont **plafonnés** à
  1 000 000 FCFA et le `montant_total` est **recalculé côté serveur** (`montant + frais`) : la valeur
  envoyée par le navigateur est ignorée.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **détection des conflits** : la réservation passe par
  `App\Support\ReservationBooking` (transaction + verrou sur la fiche du professionnel). Le jour
  doit être **ouvert** et la journée ne doit pas être **complète**. Deux réservations concurrentes
  sur la même journée ne peuvent pas dépasser la fenêtre d'ouverture.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **cycle de vie complet** (§15) : le prestataire peut
  confirmer, refuser, annuler, marquer la prestation **terminée** ou le client **absent**. Les
  transitions sont formalisées dans `Commande::TRANSITIONS` ; une transition non autorisée répond
  **409**.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **le client peut annuler et reprogrammer** sa
  commande (§10) : deux routes dédiées (`commandes.annuler`, `commandes.reprogrammer`) autorisées par
  `CommandePolicy` (sa propre commande, et seulement tant que la prestation n'a pas eu lieu). La
  reprogrammation applique **les mêmes** règles de planning que la création.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — la commande porte désormais **`service_id`** (clé
  étrangère), **`duree_minutes`** et **`taux_commission`** : la prestation et sa durée sont figées,
  et le montant et la commission sont calculés **par le serveur** (plus de divergence entre
  `commandes.commission_plateforme` et le paiement).
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — la liste des commandes du client est **paginée**
  (10 par page) et le compteur du tableau de bord n'est plus tronqué.
- ⚠️ **Pas de choix d'heure ni d'employé** (§13) : le formulaire ne demande qu'une date. La règle
  appliquée est la capacité de la journée, pas un créneau horaire précis.

## 8. Paiements (spec §19, §20) ⚠️

- Enregistrement d'un paiement sur une commande (moyen, référence), calcul de la commission plateforme
  et du montant net, mise à jour du statut de la commande en `confirmee`.
- Moyens prévus au code : `cash`, `mobile_money`, `orange_money`, `mtn_momo`, `especes`, `virement`,
  `carte` (spec §20 : MTN MoMo, Orange Money, virement).
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — le statut, la référence et les montants sont produits par
  le serveur ; le navigateur ne transmet plus que le moyen de paiement, validé contre une whitelist
  (`Paiement::MOYENS_PAIEMENT`). Un client ne peut plus déclarer un paiement « payé » sans
  effectuer de paiement.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — un paiement existant n'est **plus réécrit** : le second
  enregistrement est refusé avec un message explicite, et l'écriture est encadrée par une
  transaction et un verrou de ligne sur la commande.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — le statut de la commande n'est plus écrasé sans
  vérifier la transition : une commande annulée n'est pas payable (`Commande::peutEtrePayee()`), et
  les transitions autorisées sont formalisées dans `Commande::TRANSITIONS`.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — la commission utilise le **taux figé sur la commande**
  (`commandes.taux_commission`) : un changement du taux global ne réécrit plus l'historique
  financier.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **une commande ne peut porter qu'un seul paiement** :
  garantie par un **index unique** sur `paiements.commande_id` (au niveau du SGBD, en plus de la
  vérification applicative).
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — les listes de paiements (client et professionnel) sont
  **paginées** (10 par page) et les statistiques du professionnel portent sur **l'ensemble** des
  paiements, pas sur la page affichée.
- ⚠️ Pas d'intégration réelle à un PSP (Mobile Money / Stripe) : l'enregistrement est déclaratif.
- ⚠️ Pas de portefeuille, pas de retrait, pas de journal des opérations (spec §29, §30, §31).

## 9. Avis et notation (spec §24) ⚠️

- Avis unique par commande (contrainte SQL `unique(commande_id)`), note 1–5 + commentaire.
- Notification au professionnel à la publication d'un avis (`NewReviewNotification`).
- Listes côté client et côté prestataire.
- ⚠️ **Le bouton « Publier l'avis » ne fonctionne pas** : `Client/Avis.vue:35-36` utilise un `<form>`
  HTML natif dont le champ `_token` lit `$page.props.csrf`, propriété **jamais partagée** par
  `HandleInertiaRequests` → le serveur répond **419 Token Mismatch**.
- ⚠️ Le champ `note` n'est pas `required` et aucune erreur de validation n'est affichée.
- ⚠️ Un avis peut être déposé sur une commande **non terminée** (`store` ne vérifie pas le statut,
  alors que `index` ne propose que `terminee` / `completed` / `confirmee`).
- ⚠️ La notification est renvoyée à chaque réécriture d'avis (donc en double).
- ✅ **La note moyenne est calculée** (`App\Support\NoteAvis::pourPrestataire()`) — la valeur « 4,9 »
  codée en dur a été supprimée le 17/11/2026 ; la fiche publique affiche la moyenne réelle et les
  10 derniers avis.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — les listes d'avis sont **paginées** (10 par page) et
  les commandes évaluables sont paginées à part (5 par page, paramètre `avis_page`).

## 10. Messagerie (spec — messagerie liée aux commandes) ✅

- Fil de discussion rattaché à une commande, pour le client et le prestataire concernés.
- Compteur de messages non lus, marquage « lu », lecture par les participants uniquement.
- ⚠️ Le fil se rafraîchit toutes les 8 s par `router.reload` inconditionnel (`Messagerie/Show.vue:24-28`) :
  aucun garde `document.hidden`, aucune pause pendant la saisie d'un message.
- ⚠️ Le `limit(1)` placé dans un eager load (`MessagerieController.php:35`) n'est pas garanti par parent
  sur MySQL → risque de n'afficher qu'un seul message pour toutes les conversations.

## 11. Notifications (spec §16) ⚠️

- Table `notifications` (morph), centre de notifications, marquage comme lu.
- ✅ **Le bouton « Marquer comme lu » fonctionne** : la soumission passe par `useForm()` /
  `router.post()` (le `<form>` natif qui lisait `$page.props.csrf`, propriété jamais partagée,
  provoquait un 419). Correction du 17/11/2026.
- ✅ **Cloche de notifications en haut à droite** (17/11/2026) : compteur de non-lus et dernières
  notifications réelles, alimentés par la prop partagée `notificationsSummary`. Le marquage « lu »
  est possible en un clic depuis la cloche.
- ✅ **Centre de notifications ouvert à tous les rôles** (17/11/2026) : la page
  `Notifications/Index` et le marquage « lu » sont accessibles à tout utilisateur connecté
  (routes `notifications.index` et `notifications.read`). Les routes `client.notifications` et
  `client.notifications.read` restent enregistrées et fonctionnelles.
- ✅ **Notifications croisées client ↔ professionnel** (17/11/2026) : chaque événement métier
  notifie l'interlocuteur, dans les deux sens —
  - le professionnel est notifié d'une **demande de réservation** (`ReservationRequestedNotification`) ;
  - le client est notifié de la **confirmation ou du refus** de sa réservation
    (`ReservationStatusNotification`) ;
  - l'interlocuteur est notifié d'un **nouveau message** de messagerie (`NewMessageNotification`,
    les deux sens) ;
  - le professionnel est notifié d'un **paiement enregistré** (`PaymentRecordedNotification`, une
    seule fois par paiement).
  Chaque notification porte une URL (`url`) : le titre est cliquable dans la cloche et un bouton
  « Voir » est disponible sur la page du centre de notifications.
- ✅ **Ordre d'affichage fiable** (17/11/2026) : la charge utile porte un marqueur `sent_at` à la
  micro-seconde et le tri est fait en PHP (`App\Support\NotificationFeed`), car la colonne
  `created_at` de la table `notifications` est à la seconde et rendait l'ordre des notifications
  créées dans la même seconde arbitraire.
- ⚠️ Le panneau de notifications du dashboard client reste vide : `Client/Dashboard.vue` déclare
  `defineProps({ stats, commandes, prestataires })` mais lit `props.notifications`, qui n'est donc
  jamais défini, alors que le contrôleur envoie bien la donnée (`ClientDashboardController.php:80`).
- ⚠️ Notifications encore manquantes : rappel de rendez-vous, abonnement en cours d'expiration,
  notation du professionnel côté client. (L'annulation par le client a été ajoutée le 18/11/2026 —
  `ReservationStatusNotification` couvre désormais les statuts `refusee`, `annulee`, `terminee` et
  `no_show`.)
- ⚠️ Pas de diffusion programmée, pas d'intégration WhatsApp (spec §39).

## 12. Dashboards (spec §35, §36, §37) ⚠️

- Dashboard Super Admin : KPI réels (clients, prestataires, en attente de validation, commandes du mois,
  encaissements, commissions), gestion de la commission, validation des professionnels, gestion des
  abonnements, liste des utilisateurs avec suspension/activation.
- Dashboard prestataire : rendez-vous à venir, catalogue, demandes en attente, revenus nets.
- Dashboard client : réservations, notifications, avis, dernière activité.
- ✅ **Le dashboard Admin n'est plus en données codées en dur** (`147` prestataires, `640` commandes,
  `2 440 000 FCFA`) : ces agrégats sont calculés depuis la base (correction du 17/11/2026).
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — le compteur « abonnements actifs » du Super Admin
  **exclut les abonnements échus** (filtre sur `fin`), même si la tâche planifiée d'expiration n'est
  pas encore passée.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — les compteurs ne sont plus calculés sur une collection
  tronquée : le nombre de rendez-vous à venir du dashboard professionnel et les compteurs du
  dashboard client utilisent une requête de comptage dédiée.

## 13. Abonnements professionnels (spec §22) ✅

- 4 offres : FREE, BASIC, PRO, PREMIUM. Demande d'abonnement par le prestataire, validation par le
  Super Admin, historique, calcul de la date d'expiration.
- ✅ La validation d'un abonnement est correctement protégée : `DB::transaction` + `lockForUpdate` +
  garde de statut (`SuperAdminAbonnementController.php:54-88`) — c'est le seul endroit du code avec une
  vraie protection contre la double validation. **C'est le modèle à reproduire ailleurs.**
- ⚠️ La souscription en double reste possible : les garde-fous d'`AbonnementController::store` utilisent
  des `exists()` **sans verrou** → deux souscriptions simultanées passent toutes deux.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **expiration automatique** : la commande
  `karimcut:expire-abonnements` (planifiée chaque jour à 00 h 15 dans `routes/console.php`) passe en
  `expire` les abonnements dont la date de fin est passée. En plus, les compteurs « actifs »
  excluent les abonnements échus même si la tâche n'a pas encore tourné.
- ⚠️ La commission n'est pas différenciée selon le plan (spec §21).
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **les quotas des plans sont appliqués** (offre gratuite :
  5 prestations maximum).

## 14. Commission plateforme (spec §21) ⚠️

- Taux global stocké dans `settings` (clé `commission_plateforme`, colonne `key` unique), modifiable par
  le Super Admin, appliqué au calcul du montant net. Défaut 5 %.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — le taux est stocké sous une **forme numérique canonique**
  (« 7.5 », « 5 », « 12.25 ») et relu par `Setting::numericFor()` ; plus de chaîne formatée ambiguë.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — **le taux est figé sur la commande** au moment de la
  réservation (`commandes.taux_commission`) : un changement du taux global ne réécrit plus
  l'historique financier.
- ✅ **Corrigé le 18/11/2026 (chantier 2)** — `commandes.commission_plateforme` et
  `commandes.montant_total` sont calculés **par le serveur** à la réservation : plus de divergence
  entre la commande et le paiement.
- ⚠️ Seule la commission **globale** existe : pas de commission par professionnel, par catégorie,
  par abonnement ni par campagne (spec §21).

## 15. Fonctionnalités du cahier des charges ❌ absentes

| Fonctionnalité | Spec | Remarque |
|---|---|---|
| Employés du salon | §8, §33 | aucun modèle, aucune table, aucun espace de connexion employé |
| Favoris client | §33 | absent (valeur codée en dur dans le dashboard) |
| Promotions | §26 | absent |
| Portefeuille & retraits | §29, §30 | absent (seule la table `paiements` existe) |
| Catégories de prestations | §6 | absent (`services` sans `category_id`) |
| Variantes de prestations | §7 | absent |
| Multi-salons | §27 | absent (relation 1:1 `prestataires_profiles`) |
| Fidélité / points | §25 | absent |
| WhatsApp | §39 | absent |
| Géolocalisation | §40 | absent (`latitude`/`longitude` non gérés) |
| Recherche intelligente / IA | §41 | absent |
| Analytics avancés | §42 | absent |
| Historique des statuts de commande | §33 | absent |
| Villes / quartiers référencés | §32 | chaînes libres |
| RBAC granulaire (permissions) | §18 | un simple champ `role` |
| Galerie de modèles de coiffure consultable | §12 | absent (seule la vitrine du salon existe) |
| Annulation / reprogrammation par le client | §10 | ✅ **présent depuis le 18/11/2026** (chantier 2) |

## 16. Interface et expérience utilisateur ✅ (refonte du 17/11/2026)

### Ce qui est en place

- **Design System v2** : 29 composants `Kc*` dans `resources/js/Components/` et un jeu de tokens
  Tailwind dédié (`kc-cream`, `kc-ink`, `kc-rose`, `kc-amber`, `kc-sand`, `kc-plum`, ombres, rayons,
  transitions, animations). Détail : `docs/ARCHITECTURE.md` §4.1.
- **Barre supérieure** (17/11/2026) : navigation horizontale en haut à partir de `xl` (panneau
  latéral en dessous), **cloche de notifications** et **menu profil** en haut à droite sur toutes
  les tailles d'écran. La barre latérale a été supprimée.
- **Mobile-first** : chaque tableau large existe en version `KcTable` (≥ `md`) **et** en version
  **carte** en dessous. Navigation mobile dans un `KcDrawer` latéral (fermeture `Échap`, focus restitué,
  défilement verrouillé).
- **Notifications unifiées** : `KcToaster` monté dans les trois layouts ; les bandeaux flash
  dupliqués ont été supprimés et les erreurs serveur sont de nouveau visibles.
- **États vides, états de chargement, confirmations** : chaque liste vide affiche un `KcEmptyState`,
  les zones en attente utilisent `KcSkeleton`, et les actions irréversibles exigent une
  confirmation explicite (aucun `window.confirm`).
- **Accessibilité** : `aria-current` sur la navigation active, `aria-label` sur les boutons
  icônes-seuls, `aria-expanded` / `aria-controls` sur les éléments repliables, `role="log"` sur la
  messagerie, focus visible partout, `prefers-reduced-motion` respecté.
- **Français** : dossier `lang/fr/` créé ; aucun texte anglais résiduel dans l'interface.
- **Aucune donnée inventée** : les notes, avis, statistiques et listes affichées proviennent de la
  base (voir §3, §9, §12).

### Points restant à traiter

| Constat | Emplacement |
|---|---|
| Les 12 composants Breeze d'origine (`ApplicationLogo`, `Checkbox`, `DangerButton`, `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `Modal`, `NavLink`, `PrimaryButton`, `ResponsiveNavLink`, `SecondaryButton`, `TextInput`) sont **redondants** avec le Design System v2 — leur suppression est proposée mais **non effectuée** (suppression = confirmation requise) | `resources/js/Components/` |
| Pages mortes contenant encore du marketing Laravel | `Pages/Welcome.vue` (577 l.), `Pages/Dashboard.vue` |
| Entrée Vite redondante par page (~30 chunks inutiles) — optimisation de build, sans gain à l'exécution | `resources/views/app.blade.php:15` |
| Dépendance `@tailwindcss/vite` inutilisée (embarque une 2ᵉ copie de Tailwind v4) — à retirer au chantier 5 | `package.json` |

> ✅ **Corrigé le 17/11/2026** : les deux formateurs de devise ne sont plus concurrents (rendu
> identique vérifié des deux côtés) et la barre de progression Inertia utilise la couleur de la
> marque (`#e11d48`).

### Pages sans route
`Pages/Welcome.vue` et `Pages/Dashboard.vue` ne sont rendues par aucune route (la route `/dashboard`
ne fait qu'une redirection selon le rôle). Elles sont **candidates à la suppression**, qui n'a pas été
effectuée (règle : ne rien supprimer sans confirmation).
