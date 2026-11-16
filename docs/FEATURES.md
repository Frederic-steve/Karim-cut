# Fonctionnalités — KARIM-CUT

> État réel au 16/11/2026. Une fonctionnalité n'est listée comme **opérationnelle** que si elle a été
> exécutée et vérifiée. Les points « ⚠️ » signalent un état partiel ou un défaut connu.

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
- ⚠️ **La vérification d'email est inopérante** : le contrat `MustVerifyEmail` est commenté dans
  `app/Models/User.php:5`, donc le middleware `verified` laisse passer tout le monde (spec §17).
- ⚠️ Aucun `throttle` sur l'inscription.

## 2. Rôles et espaces (spec §18) ⚠️

- 4 rôles : `client`, `prestataire`, `admin`, `super_admin` — stockés dans `users.role` (chaîne libre).
- Middleware `role:<rôle>` + redirection `/dashboard` selon le rôle.
- ⚠️ **Le champ `users.role` n'est pas dans le `$fillable` de `User`** → l'inscription ignore silencieusement
  le rôle demandé (`RegisteredUserController`).
- ⚠️ **Conséquence en chaîne** : `RegisteredUserController.php:53` teste `$user->role === 'prestataire'`,
  ce qui est toujours faux → **le `PrestataireProfile` n'est jamais créé à l'inscription** → un
  prestataire inscrit est invisible dans la recherche et a un tableau de bord vide.
- ⚠️ Le middleware `role` est « fail-open » (`?? 'client'`) : un rôle absent est traité comme `client`.
- ⚠️ Aucun modèle `Policy` : les contrôles d'accès sont des vérifications inline (`abort_unless(...)`).
  Les contrôles existants ont été relus un par un et sont corrects.
- ⚠️ Le rôle `admin` (ADMIN_SALON de la spec §18) est un **stub sans aucune fonctionnalité réelle**.

## 3. Recherche de professionnels (spec §11) ⚠️

- Page publique `/professionnels` : filtres (catégorie, ville, quartier, prix, note, recherche texte),
  pagination, tri.
- ⚠️ Les `LIKE '%terme%'` en joker frontal rendent la recherche non indexable.
- ⚠️ La note moyenne et le nombre de favoris sont affichés **en dur** (`'4.9'`, `'08'`) au lieu d'être
  calculés depuis les avis réels.

## 4. Fiche prestataire / vitrine (spec §5) ✅

- `/professionnels/{prestataire}` : présentation du salon, prestations, galerie, avis.
- Espace `prestataire/profil` : édition de la fiche (nom du salon, type de profession, bio, téléphone,
  ville, quartier, adresse, acceptation des déplacements à domicile).
- Galerie : couverture + jusqu'à 8 photos, validation `image|mimes:jpg,jpeg,png,webp|max:5120`,
  stockage sur le disque `public` (`storage/prestataires/{id}/…`), suppression des fichiers orphelins.
- Statut de validation `en_attente` / `valide` — piloté par le Super Admin.
- ⚠️ Pas de traçabilité de la validation (pas de `validé_par` / `validé_le`).

## 5. Prestations / catalogue (spec §6, §7) ⚠️

- CRUD complet côté prestataire (`/prestataire/services`) : nom, description, prix, durée, type
  (`salon` / `domicile`).
- ⚠️ Pas de catégories, pas de variantes de prestation, pas de rattachement à un employé.
- ⚠️ **Les quotas des plans d'abonnement ne sont pas appliqués** : le plan FREE annonce « jusqu'à 5
  prestations » (`config/abonnements.php`) mais `storeService` ne vérifie aucun quota.

## 6. Disponibilités / planning (spec §9) ⚠️

- Planning hebdomadaire par jour (`jour_semaine`, `ouvert`, `heure_debut`, `heure_fin`),
  contrainte d'unicité `(prestataire_id, jour_semaine)`.
- ⚠️ Granularité hebdomadaire uniquement : pas de dates précises, pas de congés, pas de créneaux d'occupation.
- ⚠️ **Le planning n'est jamais lu au moment de réserver** : il est purement décoratif.

## 7. Réservation (spec §13, §14) ⚠️

- Parcours client : recherche → fiche → formulaire (lieu de prestation, adresse, frais de
  déplacement) → création de commande.
- Le prestataire peut confirmer ou refuser une demande (`en_attente` → `confirmee` / `annulee`),
  avec une garde de concurrence correcte (`abort_unless($commande->statut === 'en_attente', 409)`).
- ⚠️ **Aucune détection de conflit de créneau** (§14) : aucun contrôle de chevauchement avec les
  réservations existantes, aucune transaction, aucun verrou. Deux clients peuvent réserver le même créneau.
- ⚠️ **Le planning du prestataire n'est jamais lu au moment de réserver** : un client peut réserver un
  jour où le salon est fermé.
- ⚠️ **Pas de choix d'heure ni d'employé** (§13) : le formulaire ne demande qu'une date.
- ⚠️ `service_id` est validé mais **jamais enregistré** sur la commande (seul `nom_service` est stocké
  en texte) → impossible de recalculer le montant côté serveur ni de mesurer la durée d'un créneau.
- ⚠️ **Le cycle de statuts est rompu** (§15) : aucun chemin ne mène à `terminee` — le prestataire ne
  peut pas marquer une prestation comme terminée. `no_show` et `refusee` n'existent pas.
- ⚠️ **Le client ne peut ni annuler ni reprogrammer** sa commande (§10) : aucune route client pour ça.
- ⚠️ La commande est créée avec `commission_plateforme` en dur à `0`, alors que le paiement recalcule
  la commission → les deux montants divergent.
- ⚠️ Le compteur « Réservations » du dashboard client plafonne à 4 (la requête fait `take(4)` puis
  `count()`) et affiche donc un total faux.

## 8. Paiements (spec §19, §20) ⚠️

- Enregistrement d'un paiement sur une commande (moyen, référence), calcul de la commission plateforme
  et du montant net, mise à jour du statut de la commande en `confirmee`.
- Moyens prévus au code : `cash`, `mobile_money`, `transfert` (spec §20 : MTN MoMo, Orange Money, virement).
- ⚠️ **Le statut et la référence du paiement sont pris directement dans la requête** (aucune validation) :
  un client peut déclarer un paiement « payé » sans effectuer de paiement.
- ⚠️ **Un paiement existant est réécrit silencieusement** (`updateOrCreate`) : montant, commission,
  statut et référence sont modifiables par un simple second POST.
- ⚠️ **Le statut de la commande est écrasé sans vérifier la transition** : une commande annulée par
  le prestataire peut repasser « confirmée » parce qu'un paiement a été enregistré.
- ⚠️ La commission est recalculée à chaque paiement depuis le taux global courant → un changement de
  taux réécrit l'historique financier.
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
- ⚠️ La note moyenne n'est jamais calculée : elle est affichée en dur (`'4.9'`).

## 10. Messagerie (spec — messagerie liée aux commandes) ✅

- Fil de discussion rattaché à une commande, pour le client et le prestataire concernés.
- Compteur de messages non lus, marquage « lu », lecture par les participants uniquement.
- ⚠️ Le fil se rafraîchit toutes les 8 s par `router.reload` inconditionnel (`Messagerie/Show.vue:24-28`) :
  aucun garde `document.hidden`, aucune pause pendant la saisie d'un message.
- ⚠️ Le `limit(1)` placé dans un eager load (`MessagerieController.php:35`) n'est pas garanti par parent
  sur MySQL → risque de n'afficher qu'un seul message pour toutes les conversations.

## 11. Notifications (spec §16) ⚠️

- Table `notifications` (morph), centre de notifications côté client, marquage comme lu.
- ⚠️ **Le bouton « Marquer comme lu » ne fonctionne pas** : même défaut CSRF que les avis
  (`Client/Notifications.vue:33-34` → 419).
- ⚠️ **Le panneau de notifications du dashboard client reste vide** : `Client/Dashboard.vue` déclare
  `defineProps({ stats, commandes, prestataires })` mais lit `props.notifications`, qui n'est donc
  jamais défini, alors que le contrôleur envoie bien la donnée (`ClientDashboardController.php:80`).
- ⚠️ Une seule notification existe (`NewReviewNotification`). Manquent : confirmation de réservation,
  rappel de rendez-vous, annulation, nouveau message, paiement reçu, abonnement en cours d'expiration.
- ⚠️ Pas de notifications côté prestataire ni Super Admin, pas de diffusion programmée, pas
  d'intégration WhatsApp (spec §39).

## 12. Dashboards (spec §35, §36, §37) ⚠️

- Dashboard Super Admin : KPI réels (clients, prestataires, en attente de validation, commandes du mois,
  encaissements, commissions), gestion de la commission, validation des professionnels, gestion des
  abonnements, liste des utilisateurs avec suspension/activation.
- Dashboard prestataire : rendez-vous à venir, catalogue, demandes en attente, revenus nets.
- Dashboard client : réservations, notifications, avis, dernière activité.
- ⚠️ **Le dashboard Admin est entièrement en données codées en dur** (`147` prestataires, `640` commandes,
  `2 440 000 FCFA`) : ce sont des maquettes, pas des chiffres réels.
- ⚠️ Le compteur « abonnements actifs » du Super Admin compte les abonnements **expirés** comme actifs
  (aucune tâche planifiée d'expiration, aucun filtre sur `fin`).
- ⚠️ Les compteurs du dashboard client plafonnent à 4 (`take(4)` puis `count()`).

## 13. Abonnements professionnels (spec §22) ✅

- 4 offres : FREE, BASIC, PRO, PREMIUM. Demande d'abonnement par le prestataire, validation par le
  Super Admin, historique, calcul de la date d'expiration.
- ✅ La validation d'un abonnement est correctement protégée : `DB::transaction` + `lockForUpdate` +
  garde de statut (`SuperAdminAbonnementController.php:54-88`) — c'est le seul endroit du code avec une
  vraie protection contre la double validation. **C'est le modèle à reproduire ailleurs.**
- ⚠️ La souscription en double reste possible : les garde-fous d'`AbonnementController::store` utilisent
  des `exists()` **sans verrou** → deux souscriptions simultanées passent toutes deux.
- ⚠️ Aucune tâche planifiée d'expiration : le statut `expire` n'est écrit que lors d'une activation
  concurrente ; un abonnement dont `fin` est passé reste `actif` en base.
- ⚠️ La commission n'est pas différenciée selon le plan (spec §21).
- ⚠️ Les quotas des plans ne sont pas appliqués.

## 14. Commission plateforme (spec §21) ⚠️

- Taux global stocké dans `settings` (clé `commission_plateforme`, colonne `key` unique), modifiable par
  le Super Admin, appliqué au calcul du montant net. Défaut 5 %.
- ⚠️ Stocké en texte formaté (`"5.00"`) au lieu d'une valeur numérique.
- ⚠️ Recalculée à chaque paiement → réécriture de l'historique financier.
- ⚠️ `commandes.commission_plateforme` est écrit en dur à `0` à la réservation → divergence avec le paiement.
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
| Annulation / reprogrammation par le client | §10 | absent |

## 16. Interface et expérience utilisateur

### Ce qui est cohérent
- L'identité KARIM CUT (rose / ambre / pierre, badge « K », typographie `font-black` + `tracking-[0.1…0.2em]`)
  est bien tenue sur les surfaces publiques et le parcours de réservation : `Home.vue`,
  `PublicLayout.vue`, `GuestLayout.vue`, `Client/Rechercher.vue`, `Client/PrestataireProfil.vue`,
  `Client/Reservation.vue`.
- Un seul système d'icônes (`lucide-vue-next`), avec `aria-hidden` sur les icônes décoratives.
- Grammaire de cartes et de boutons cohérente sur les pages client/prestataire.

### Points à corriger
| Constat | Emplacement |
|---|---|
| Deux produits cohabitent : identité KARIM CUT + **Breeze par défaut** (composants `indigo/gray`, logo Laravel, anglais) | les 13 composants de `resources/js/Components/` sont ceux de Breeze ; le logo Laravel s'affiche pour les clients/admins |
| Navigation brandée (sidebar) **réservée au rôle prestataire** ; clients/admins/super-admins n'ont qu'un lien « Dashboard » | `AuthenticatedLayout.vue:13,33` |
| Pages Breeze restées **en anglais** | `Auth/ForgotPassword`, `Auth/ResetPassword`, `Auth/ConfirmPassword`, `Auth/VerifyEmail`, `Profile/Edit` + 3 partials |
| **Aucun dossier `lang/`** → tous les messages de validation serveur sont en anglais dans une interface française | `config/app.php:81` |
| `flash.error` partagé mais **jamais affiché** ; les erreurs 422 des `router.patch` sont invisibles | 8 pages |
| Deux formateurs de devise concurrents (espace U+202F côté JS vs espace côté PHP) et symbole « FCFA » codé en dur côté client | `resources/js/utils/currency.js` vs `app/Support/CurrencyFormatter.php` |
| Pages mortes contenant encore du marketing Laravel | `Pages/Welcome.vue` (577 l.), `Pages/Dashboard.vue` |
| Entrée Vite redondante par page (~30 chunks inutiles) | `resources/views/app.blade.php:15` |
| Accessibilité : `aria-label` absent sur les boutons icônes seuls, contraste des étoiles `text-amber-500` insuffisant, `v-html` sur les libellés de pagination | `Client/Commandes.vue:36`, `Prestataire/Services.vue:108`, `SuperAdmin/Dashboard.vue:145`, `Client/Rechercher.vue:79` |
| États vides manquants sur plusieurs cartes | `Client/Commandes.vue:27`, `Admin/Commandes.vue:31`, `Prestataire/Dashboard.vue:32` |
| Barre de progression Inertia d'une couleur hors charte (`#4B5563`) | `resources/js/app.js:25` |
| Fuite mémoire : `URL.createObjectURL` appelé dans le template | `Prestataire/Profile.vue:118` |

### Pages sans route
`Pages/Welcome.vue` et `Pages/Dashboard.vue` ne sont rendues par aucune route (la route `/dashboard`
ne fait qu'une redirection selon le rôle).
