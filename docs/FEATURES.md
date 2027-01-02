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

- 5 rôles : `client`, `prestataire`, **`employe`**, `admin`, `super_admin` — stockés dans `users.role`
  (chaîne libre, liste contrôlée par `User::ROLES`).
- Middleware `role:<rôle>` + redirection `/dashboard` selon le rôle.
- ✅ **21/11/2026 (chantier 4, vague 1b)** — le rôle `employe` a été ajouté (modèle, contrainte
  `chk_users_role`, espace de connexion, navigation). Détail : `docs/FEATURES.md` §18.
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
- ✅ **Ajouté le 26/11/2026** — **bouton « Réserver » sur les cartes de résultats et dans le tableau**
  de la recherche, ainsi que sur les cartes de professionnels recommandés du tableau de bord client.
  Le bouton n'est rendu que pour une session de rôle `client` (`auth.user.role`) : un visiteur non
  connecté ou un autre rôle passe par la fiche du professionnel. Voir §7.

## 4. Fiche prestataire / vitrine (spec §5) ✅

- `/professionnels/{prestataire}` : présentation du salon, prestations, galerie, avis.
- Espace `prestataire/profil` : édition de la fiche (nom du salon, type de profession, bio, téléphone,
  ville, quartier, adresse, acceptation des déplacements à domicile).
- Galerie : couverture + jusqu'à 8 photos, validation `image|mimes:jpg,jpeg,png,webp|max:5120`,
  stockage sur le disque `public` (`storage/prestataires/{id}/…`), suppression des fichiers orphelins.
- ✅ **Corrigé le 18/11/2026 (chantier 1)** — le **type MIME réel** des images est vérifié en plus de la
  validation Laravel : `verifierImages()` contrôle le MIME déclaré *et* la signature réelle du
  fichier (`getimagesize()`), et refuse tout fichier qui n'est pas un JPEG, PNG ou WebP valide.
- ✅ **Corrigé le 21/11/2026** — l'enregistrement de la fiche n'est plus refusé à tort
  (« champ nom du salon / type de profession / ville / déplacements à domicile est
  obligatoire » alors que la saisie était complète) : PHP n'analyse un corps
  `multipart/form-data` que pour les requêtes `POST`, et la fiche était envoyée en `PATCH`
  multipart — le serveur recevait donc une charge utile **vide**. Les envois passent désormais
  par `resources/js/utils/formulaire.js` : corps simple sans fichier, `POST` + `_method` avec
  fichier. Le formulaire vérifie aussi les champs obligatoires **avant** l'envoi (message sous
  chaque champ et résumé en tête de page), et la case « déplacements à domicile » n'est plus
  signalée comme manquante quand elle est simplement décochée.
- Statut de validation `en_attente` / `valide` — piloté par le Super Admin.
- ⚠️ Pas de traçabilité de la validation (pas de `validé_par` / `validé_le`).

## 5. Prestations / catalogue (spec §6, §7) ✅

- CRUD complet côté prestataire (`/prestataire/services`) : nom, description, prix, durée, type
  (`salon` / `domicile`).
- ✅ **Ajouté le 22/11/2026** — **illustration de la prestation** : chaque prestation peut porter une
  image (JPEG/PNG/WebP, 5 Mo maximum, facultative). Elle est téléversée depuis l'espace
  « Mes prestations » (aperçu local, remplacement, retrait explicite), stockée sur le disque `public`
  (`prestataires/{id}/prestations/{service_id}`), **supprimée du disque** quand elle est remplacée,
  retirée ou que la prestation est supprimée, et affichée avec la **description, le prix, le lieu et
  la durée** sur la fiche publique du professionnel, son aperçu privé et la page d'accueil
  (composant partagé `KcCartePrestation`). La base ne conserve que le chemin du fichier ; le type
  MIME est vérifié sur la signature réelle du fichier. Vérifié par
  `tests/Feature/IllustrationsPrestationTest.php` (7 cas).
- ✅ **Ajouté le 25/11/2026** — **catégorie et statut d'une prestation** : chaque prestation porte
  une catégorie (taxonomie globale gérée par le Super Admin) et un statut `actif` / `inactif`.
  Le formulaire de prestation du professionnel propose les catégories actives et un interrupteur
  « Proposer la prestation aux clients ». **Une prestation inactive reste dans le catalogue du
  professionnel** mais disparaît de toutes les surfaces clients (recherche publique, fiche du
  professionnel, page de réservation) et ne peut plus être réservée. Voir §23.
- ✅ **Ajouté le 25/11/2026** — **variantes de prestation** : une prestation peut proposer
  plusieurs variantes (taille, longueur, complexité), chacune avec son propre prix et sa propre
  durée. Le professionnel gère les variantes de ses seules prestations depuis la page
  « Mes prestations ». Voir §23.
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
- ✅ **Ajouté le 26/11/2026** — **le bouton « Réserver » est proposé partout où un client peut
  réserver** : recherche (`/professionnels`, version cartes et version tableau), tableau de bord
  client (professionnels recommandés) et fiche du professionnel. Le parcours complet
  *fiche → formulaire → commande* a été **vérifié par test d'intégration** (`tests/Feature/
  PaiementEspecesTest.php`, `test_le_parcours_de_reservation_est_accessible_par_un_client`).
  Le serveur a toujours appliqué ses règles : jour ouvert, place disponible, montant et commission
  recalculés côté serveur.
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
- ✅ **Ajouté le 23/11/2026 (vague C, point 5)** — **paiement via le collecteur de la plateforme** :
  le client règle sur le numéro Orange Money / MTN MoMo de la plateforme, déclare son transfert avec
  la **référence de sa transaction opérateur**, et la plateforme **prélève sa commission** et
  **prépare le reversement du net** vers le compte du professionnel (table `virements`, statut
  `a_virer` → `vire`). Voir §20.
- ✅ **Ajouté le 26/11/2026** — **règlement au salon (espèces) déclarable par le client** : bouton
  **« Payé au salon »** dans « Mes commandes » (version tableau et version mobile), précédé d'une
  **confirmation explicite** (modale). Il appelle la route existante
  `POST client/commandes.paiement.store` avec le moyen `especes` : la commande passe en
  `confirmee`, la commission est calculée par le serveur à partir du **taux figé** sur la commande,
  et le paiement est enregistré avec le **canal `direct`** (l'argent est resté chez le professionnel).
  Vérifié par `tests/Feature/PaiementEspecesTest.php`.
- ✅ **Ajouté le 26/11/2026** — **le canal de paiement est affiché** dans la liste des paiements
  (« Via la plateforme » / « Direct ») : le Super Admin distingue d'un coup d'œil ce qui est passé
  par la plateforme de ce qui a été réglé sur place.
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

## 10. Messagerie en temps réel (refonte du 02/01/2027) ✅

Une conversation par réservation, entre son client et son professionnel. Le site web et
l'application Android utilisent **le même backend** (`App\Support\Messagerie\Messagerie`,
`MessagerieApiController`, `AppelController`) et les mêmes données.

### 10.1 Interface (`Pages/Messagerie/Index.vue`)

- Deux colonnes inspirées de WhatsApp Web : conversations à gauche (photo, nom, prestation,
  dernier message, heure, non lus, épinglage, recherche), fil à droite (en-tête avec présence
  « En ligne », séparateurs de date, bulles différenciées, zone de saisie). Sur téléphone, la
  conversation s'ouvre en plein écran avec un bouton de retour.
- Historique par pages de 30, chargé en remontant ; défilement automatique seulement si
  l'utilisateur est en bas (sinon bouton « nouveaux messages »).
- Envoi optimiste avec anti-doublon (`client_uuid`), barre de progression des fichiers,
  état d'échec et bouton « Réessayer ».

### 10.2 Coches d'envoi et de lecture

- Horloge : envoi en cours ; une coche : accepté par le serveur ; deux coches bleues : lu
  (`messages.lu_le`, heure de lecture dans le libellé accessible).
- Un message n'est marqué lu que lorsque la conversation est **affichée et la page visible**
  (`POST …/lu`), jamais à la simple connexion ni à l'affichage de la liste.

### 10.3 Modification

- Menu de la bulle → « Modifier » → zone de texte, « Enregistrer » / « Annuler » (Entrée,
  Échap) ; mention « Modifié » (`messages.modifie_le`).
- Seul l'auteur, seulement un message texte, pendant `MESSAGERIE_MODIFICATION_MINUTES`
  (15 par défaut) : contrôlé par le serveur (`Message::modifiablePar()`).

### 10.4 Photos, vidéos, messages vocaux

| Type | Formats acceptés | Limites (configurables, `config/messagerie.php`) |
| --- | --- | --- |
| Photos | JPEG, PNG, WebP | 6 par envoi, 8 Mo chacune |
| Vidéo | MP4, WebM, MOV | 30 Mo, 3 min |
| Vocal | WebM/Opus, Ogg, MP4/AAC, MP3 | 10 Mo, 5 min |

- Aperçu et retrait avant envoi ; visionneuse plein écran (zoom, précédente/suivante,
  téléchargement) ; lecteur vidéo intégré, chargé seulement quand il devient visible ; lecteur
  vocal avec progression et durée.
- Vocal enregistré dans le navigateur (`MediaRecorder`) sur appui explicite, pré-écoute,
  annulation ; message clair si le navigateur ou le micro ne le permettent pas.
- Fichiers sur le disque **privé** (`storage/app/private/messagerie/{commande}`), nom
  aléatoire, extension déduite du type réel ; servis par `GET …/pieces/{id}` aux seuls
  participants (lecture partielle pour l'audio et la vidéo).

### 10.5 Appels audio (WebRTC)

- Bouton d'appel dans l'en-tête ; écran d'appel sur toutes les pages (`KcAppelAudio`) :
  appel sortant, appel entrant avec sonnerie, décrocher, refuser, raccrocher, couper le micro,
  durée, reconnexion automatique pendant 15 s après une coupure.
- Laravel authentifie, autorise, garde l'état (`appels` : sonne, en_cours, termine, refuse,
  manque) et relaie la signalisation (offre, réponse, candidats ICE) sur le canal privé de
  l'interlocuteur ; le son passe directement entre les deux appareils.
- Appels manqués : notification de l'appelé et trace dans le fil. Nettoyage des appels
  abandonnés : `karimcut:nettoyer-appels` (chaque minute, via le planificateur).
- STUN public par défaut ; TURN configurable (voir `docs/INSTALLATION.md` §2.10).

### 10.6 Temps réel et notifications

- Laravel Reverb : canaux privés `conversation.{commande}` (messages, modifications,
  lectures), `utilisateur.{id}` (activité, appels) et présence `en-ligne.{commande}`,
  autorisés dans `routes/channels.php`. Sans Reverb, la page s'actualise toutes les 5 s et
  les appels sont désactivés.
- Notification interne (cloche) pour chaque message ; notification du navigateur si
  l'utilisateur l'autorise, **sans le contenu du message** (« Vous avez reçu un message de … »).

### 10.7 API pour l'application Android (`routes/api.php`, préfixe `/api/v1`)

Authentification : `POST /api/v1/connexion` (`email`, `password`, `appareil`) renvoie un
`jeton` Sanctum, à envoyer ensuite en `Authorization: Bearer <jeton>`. Compte actif et adresse
e-mail vérifiée exigés. `POST /api/v1/deconnexion` révoque le jeton ; `GET /api/v1/moi`.

| Méthode | Chemin (`/api/v1/messagerie…`) | Rôle |
| --- | --- | --- |
| GET | `/limites` | Formats et tailles acceptés |
| GET | `/conversations?q=` | Conversations (épinglées d'abord) |
| GET | `/conversations/{commande}/messages?avant={id}` | Historique par pages de 30, appels |
| POST | `/conversations/{commande}/messages` | Envoi (multipart : `contenu`, `images[]`, `video`, `audio`, `duree`, `client_uuid`) |
| PATCH | `/messages/{message}` | Modification (`contenu`) |
| POST | `/conversations/{commande}/lu` | Marquer comme lus les messages reçus |
| POST | `/conversations/{commande}/epingle` | Épingler (`epinglee` : booléen) |
| GET | `/pieces/{piece}` | Fichier (`?telecharger=1` pour l'enregistrer) |
| GET | `/appels/configuration` | Serveurs STUN/TURN |
| GET | `/appels/en-cours` | Appel en cours ou entrant |
| POST | `/conversations/{commande}/appels` | Lancer un appel (409 si occupé) |
| POST | `/appels/{appel}/accepter` · `/refuser` · `/raccrocher` | États de l'appel |
| POST | `/appels/{appel}/signal` | Signalisation (`type` : offre, reponse, candidat ; `donnees`) |

Temps réel pour Android : client Pusher vers Reverb (`REVERB_HOST`, `REVERB_PORT`,
`REVERB_APP_KEY`), autorisation des canaux privés par `POST /api/v1/broadcasting/auth` avec le
jeton. Événements : `message.envoye`, `message.modifie`, `messages.lus`,
`conversation.activite`, `appel.entrant`, `appel.accepte`, `appel.signal`, `appel.termine`.
Les dates sont en ISO 8601.

### 10.8 Limites assumées

- Aucune application Android n'est présente dans le dépôt : l'API est prête et testée (jeton,
  messages, fichiers, canaux), l'interopérabilité réelle reste à vérifier avec l'application.
- Durée des vidéos et des vocaux : mesurée par le client (aucun outil d'analyse vidéo sur le
  serveur) ; la taille et le type réel sont, eux, contrôlés par le serveur.
- Pas de suppression de message ni de miniature générée côté serveur.
- Appels : sans serveur TURN, certains réseaux (4G, box restrictives) ne se connecteront pas.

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
- ✅ **Ajouté le 23/11/2026 — notifications Super Admin ↔ professionnel** (interne **et** e-mail) :
  - **Inscription d'un professionnel** → notification au Super Admin
    (`NouveauProfessionnelNotification`) avec un lien vers sa fiche ; l'écouteur
    `App\Listeners\NotifierSuperAdmins` écoute l'événement `Registered` (découverte automatique
    des écouteurs Laravel — pas d'enregistrement explicite, qui aurait enrôlé l'écouteur **deux
    fois**).
  - **Validation ou refus** → notification au professionnel
    (`PrestataireValidationNotification`), lien vers son dashboard.
  - Les envois sont **tolérants aux pannes SMTP** : `App\Support\Notificateur` journalise l'échec
    (`Log::warning`) sans faire échouer l'action métier, et `User::sendEmailVerificationNotification()`
    fait de même pour l'e-mail de vérification du compte.
  - ⚠️ L'e-mail n'est réellement expédié que si le SMTP est configuré : le transport par défaut de
    `config/mail.php` est `log`. La notification **interne** (cloche) fonctionne toujours.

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
- ✅ **Ajouté le 26/11/2026** — **les KPI financiers du Super Admin sont séparés par canal** :
  *Montant encaissé par la plateforme*, *Commissions encaissées* (canal `collecteur`) et
  *Commissions à recouvrer* (canal `direct`). Avant, une commission due sur un règlement en espèces
  était comptée comme de l'argent en banque. Aucune statistique n'est inventée : chaque valeur est
  la somme réelle des lignes de la table `paiements`.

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
- ✅ **Ajouté le 23/11/2026** — **suivi des commissions par le Super Admin** : page
  `/super-admin/paiements` (montant encaissé, commissions perçues, net reversé, nombre de
  transactions, ventilation mensuelle, filtres référence / statut / moyen de paiement).
- ✅ **Ajouté le 23/11/2026** — **coordonnées de collecte de la plateforme** : page
  `/super-admin/reglages` où le Super Admin saisit son **numéro Orange Money** et son **numéro MTN
  Mobile Money** (plus l'e-mail d'administration de la plateforme). Les valeurs sont stockées dans
  la table `settings` via `App\Support\ReglagesPlateforme` — **aucune migration nécessaire**.
- ✅ **Ajouté le 23/11/2026 (vague C, point 5)** — la commission est **prélevée automatiquement** au
  moment du paiement via le collecteur : la répartition (montant / commission / net) est calculée par
  `App\Support\CommissionPlateforme` à partir du taux figé sur la commande, et le **net est
  préparé en reversement** (table `virements`).
- ⚠️ Le **retrait des commissions reste manuel** : aucun lien avec les **API marchandes MTN ou
  Orange** n'est établi. La plateforme ne déclenche aucun transfert automatique ; le Super Admin
  encaisse sur son numéro puis reverse au professionnel. Le reversement est **préparé
  automatiquement** (montant, commission, destination, référence) mais **exécuté manuellement**,
  puis tracé (`a_virer` → `vire`).

## 15. Fonctionnalités du cahier des charges ❌ absentes

| Fonctionnalité | Spec | Remarque |
| --- | --- | --- |
| Portefeuille & retraits | §29, §30 | absent (seule la table `paiements` existe) |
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

> `promotions` n'y figure plus : la fonctionnalité est **présente depuis le 12/12/2026** (voir §29).
> `categories` et `service_variants` y figurent encore par erreur : ces deux tables existent
> depuis le 25/11/2026 (voir §23).

## 16. Interface et expérience utilisateur ✅ (refontes du 17/11/2026 et de décembre 2026)

> **Refonte de décembre 2026.** L'identité, la navigation et toutes les pages ont été reprises :
> palettes Ivory Luxury et Obsidian Luxury, barre latérale groupée, barre du bas sur mobile, cartes
> photo, pages d'erreur à la marque. Les points ci-dessous qui citent la palette rose et prune ou la
> navigation horizontale décrivent la version précédente. Références à la racine du dépôt :
> `DESIGN_SYSTEM_KARIM_CUT.md`, `KARIM_CUT_UI_UX_AUDIT.md`, `KARIM_CUT_CHANGELOG.md` et
> `KARIM_CUT_TEST_REPORT.md`.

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
| --- | --- |
| ~~Les 12 composants Breeze d'origine (`ApplicationLogo`, `Checkbox`, `DangerButton`, `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `NavLink`, `PrimaryButton`, `ResponsiveNavLink`, `SecondaryButton`, `TextInput`) sont redondants avec le Design System v2~~ | ✅ supprimés le 18/11/2026 — `Modal.vue` et les trois partiels de `Profile/` sont **conservés** car importés par `Profile/Edit.vue` |
| ~~Pages mortes contenant encore du marketing Laravel~~ | ✅ `Pages/Welcome.vue` et `Pages/Dashboard.vue` supprimés le 18/11/2026 |
| ~~Entrée Vite redondante par page (~30 chunks inutiles)~~ | ✅ corrigé le 18/11/2026 : `app.blade.php` ne charge plus que `resources/js/app.js`, qui résout les pages via `import.meta.glob('./Pages/**/*.vue')` |
| ~~Dépendance `@tailwindcss/vite` inutilisée (embarque une 2ᵉ copie de Tailwind v4)~~ | ✅ désinstallée le 18/11/2026 |

> ✅ **Corrigé le 17/11/2026** : les deux formateurs de devise ne sont plus concurrents (rendu
> identique vérifié des deux côtés) et la barre de progression Inertia utilise la couleur de la
> marque (`#e11d48`).
>
> ✅ **Corrigé le 19/11/2026** : la page d'accueil s'affichait en blanc — la CSP interdisait
> `http://[::1]:5173` (littéral IPv6 non valide comme source CSP). Le serveur Vite est désormais
> forcé sur `127.0.0.1` (`vite.config.js`) et la CSP n'accepte plus que `localhost` et
> `127.0.0.1`. Détail : `docs/PROGRESS.md`.

### Pages sans route

Aucune : après le ménage du 18/11/2026, **toutes** les pages `resources/js/Pages/` sont rendues par
une route (vérifié par recherche des imports orphelins).

## 17. Favoris du client (spec §33) ✅ (chantier 4, vague 1a — 19/11/2026)

- **Donnée** : table `favorites` (`user_id`, `prestataire_id`, `timestamps`), index **unique
  `(user_id, prestataire_id)`** — un professionnel ne peut être mis en favori qu'une fois par
  client. Modèle `App\Models\Favorite`, relations `User::favoris()` et `User::favorisRecus()`.
  Détail du schéma : `docs/DATABASE.md` §1.
- **Routes** (espace client, middleware `auth` + `role:client`) :
  - `GET /client/favoris` — page « Mes favoris » (`Client/Favoris`), pagination 12 par page ;
  - `POST /client/favoris/{prestataire}` — ajout (`throttle:20,1`) ;
  - `DELETE /client/favoris/{prestataire}` — retrait.
- **Règles serveur** : un client ne peut mettre en favori qu'un **professionnel validé**
  (`role = prestataire` **et** `statut_validation = valide`) ; toute autre cible renvoie un **404**
  (l'existence du compte ne doit pas être devinée). L'ajout est **idempotent** (`firstOrCreate`).
  Un visiteur est renvoyé vers la connexion, un professionnel vers un **403**.
- **Interface** : bouton cœur (`aria-pressed`) sur la fiche publique du professionnel
  (`Client/PrestataireProfil.vue`, alimenté par `est_favori`), page « Mes favoris » listant photo,
  note moyenne et adresse, et entrée « Mes favoris » dans la navigation client.
- **Tests** : `tests/Feature/FavorisTest.php` — 10 cas (ajout, idempotence, retrait, isolation entre
  clients, rejet des non-professionnels et des professionnels non validés, redirection des
  visiteurs, 403 des professionnels, contenu de la page Inertia, bascule `est_favori`).
- **Limites assumées** : pas de compteur de favoris affiché publiquement, pas de notification au
  professionnel, pas de partage de liste. Le retrait est définitif (pas d'historique).

## 18. Employés du salon (spec §8, §13, §18) ✅ (chantier 4, vague 1b — 21/11/2026)

### 18.1 Données

- Tables `employees` et `employee_services` (pivot des prestations autorisées), colonne
  `commandes.employee_id` — détail du schéma : `docs/DATABASE.md` §1.
- Modèle `App\Models\Employee` : `statut` (`actif`/`inactif`), relations `prestataire()`, `user()`,
  `services()`, `commandes()`. Méthode `estAutorisePour()` : un employé **sans** restriction
  déclarée est autorisé à **toutes** les prestations du salon (le pivot est un filtre, pas une
  liste blanche).
- Rôle applicatif **`employe`** ajouté à `User::ROLES` et à la contrainte `chk_users_role`
  (MySQL/MariaDB). `Commande::employee_id` a été ajouté à la liste des colonnes remplissables.

### 18.2 Espace professionnel — gestion des employés

- **Routes** (middleware `auth` + `role:prestataire`) :
  - `GET /prestataire/employes` — page « Mes employés » (`Prestataire/Employes`) ;
  - `POST /prestataire/employes` — création ;
  - `PATCH /prestataire/employes/{employe}` — modification ;
  - `DELETE /prestataire/employes/{employe}` — suppression.
- **Règles serveur** : la fiche appartient au salon connecté (`findOrFail` sur les employés du
  prestataire → **404** sur une fiche étrangère) ; les prestations cochées doivent appartenir au
  catalogue du salon ; la photo est contrôlée par son **type MIME réel** (JPEG, PNG, WebP) et non
  par sa seule extension ; un compte de connexion n'est créé que si une adresse e-mail est fournie
  (mot de passe obligatoire dans ce cas, sinon erreur explicite).
- **Suppression** : un employé qui a déjà des réservations **n'est pas supprimé** — le salon le
  passe en `inactif`, ce qui préserve l'historique. Le compte de connexion associé est supprimé
  avec la fiche.
- **Compte de connexion** : le professionnel crée le compte de l'employé (rôle `employe`, compte
  vérifié, aucun mot de passe généré ni affiché par l'application). L'adresse e-mail reste
  personnelle : elle n'est jamais affichée publiquement.

### 18.3 Choix de l'employé dans la réservation (spec §13)

- Le parcours client compte désormais une étape **« Employé »** entre « Prestation » et « Date »
  (`Client/Reservation.vue`, `KcStepper` adaptatif : l'étape n'apparaît que si le salon propose des
  employés autorisés pour la prestation choisie).
- **Règles serveur** (`ClientDashboardController::storeReservation`) : l'employé choisi doit
  appartenir au salon, être **actif** et être **autorisé** sur la prestation ; sinon la
  réservation est refusée avec une erreur sur le champ `employee_id`. La commande porte
  `employee_id`.
- **Capacité de la journée** (`ReservationPlanning`) : la capacité du salon vaut désormais
  `capacité d'un employé × nombre d'employés actifs`, ce qui permet de servir plusieurs clients
  **en parallèle** ; parallèlement, l'agenda d'un employé ne peut pas dépasser la capacité d'une
  seule personne. Un salon sans employé conserve le comportement historique (une personne à la
  fois).

### 18.4 Espace employé (spec §18)

- **Routes** (middleware `auth` + `role:employe`) :
  - `GET /employe/dashboard` — agenda du jour et des sept jours à venir (`Employe/Dashboard`) ;
  - `GET /employe/commandes` — toutes les réservations confiées (`Employe/Commandes`) ;
  - `PATCH /employe/commandes/{commande}` — mise à jour du statut.
- **Règles serveur** : l'employé ne voit et ne modifie que les réservations qui lui sont
  **confiées** (`employee_id` = sa fiche) ; un compte sans fiche est renvoyé vers son profil avec
  un message explicite. Il peut poser `confirmee`, `terminee` et `no_show` ; le **refus** et
  l'**annulation** restent des décisions du professionnel ou du client. Les transitions non
  autorisées renvoient un **409**, comme pour le professionnel.
- **Autorisations** (`CommandePolicy`) : `view` accepte l'employé assigné ; `updateStatut` est
  réservé au professionnel ; `updateStatut` côté employé est ajouté et vérifie à la fois
  l'assignation et le statut visé.
- **Navigation** : entrée « Employés » dans l'espace professionnel, navigation dédiée
  (« Mon agenda », « Mes réservations ») dans l'espace employé, libellé et badge de rôle
  « Employé » (`resources/js/utils/role.js`), redirection de connexion vers `employe.dashboard`.
- **Tests** : `tests/Feature/EmployesTest.php` — **23 cas** (création, prestations autorisées,
  création du compte, e-mail déjà utilisé, suppression protégée par l'historique, isolation entre
  salons, 403 des clients, proposition des employés actifs, réservation avec employé, refus d'un
  employé étranger / non autorisé / inactif, capacité en parallèle, agenda et statuts de
  l'espace employé, redirection après connexion).

### 18.5 Limites assumées

- Le planning **par employé** (horaires et jours disponibles propres à chaque collaborateur) n'est
  pas encore implémenté : l'employé travaille dans les horaires du salon. La spec §8 les prévoit.
- La suppression d'un employé avec historique se fait par le passage en `inactif` (pas de
  suppression physique), pour ne pas perdre le rattachement des réservations passées.
- Pas de permissions granulaires : le rôle `employe` reste un rôle unique, pas un RBAC complet
  (spec §18).
- L'employé ne gère ni la messagerie, ni les paiements, ni le catalogue : son espace est limité à
  l'agenda et aux statuts des réservations qui lui sont confiées.

## 19. Espace Super Admin — fiche, paiements, réglages (23/11/2026) ✅ (vague A)

> Complète les points 1, 2, 3 et 6 de la demande en six points du responsable. Les points **4**
> (mode sombre / clair) et **5** (paiement client via le numéro de la plateforme) **ne sont pas
> implémentés**.

### 19.1 Fiche du professionnel consultée avant validation (point 1)

- **Page `/super-admin/professionnels/{id}`** (`SuperAdmin/Professionnel.vue`) : identité (avatar,
  e-mail, téléphone, vérification, activation), localisation, présentation, galerie, prestations
  (prix et durée), avis et note moyenne, réservations récentes, employés, **activité financière**
  (commandes, paiements, montant encaissé, net reversé, commission générée) et **points à
  compléter** (informations manquantes : quartier, prestations, photo de vitrine…).
- Les boutons **« Valider le profil » / « Refuser le profil »** vivent **sur la fiche**, jamais sur
  la liste ni sur le tableau de bord. Le refus exige une confirmation explicite.
- Le tableau de bord ne propose plus qu'un lien **« Consulter la fiche »** : la validation ne peut
  plus se faire sans avoir vu le dossier.
- Garde-fous : un compte qui n'est pas de rôle `prestataire` ou qui n'a pas de profil professionnel
  renvoie un **404** ; un utilisateur non `super_admin` reçoit un **403**.

### 19.2 Menus de gestion (point 2)

- **Navigation Super Admin** : Tableau de bord, **Professionnels**, **Paiements**, **Réglages**,
  Utilisateurs, Abonnements.
- **`/super-admin/paiements`** : suivi des encaissements et des commissions (§14).
- **`/super-admin/reglages`** : numéro Orange Money, numéro MTN MoMo, e-mail d'administration et
  taux de commission.
- **`/super-admin/professionnels`** : liste filtrable par recherche et par statut, avec compteurs.

### 19.3 Tableau de bord refait dans la charte graphique (point 3)

- `SuperAdmin/Dashboard.vue` réécrit avec le Design System v2 : six KPI (`KcStat`), section
  « Profils à vérifier », encarts « Commission plateforme » et « Coordonnées de collecte », dernier
  tableau des paiements encaissés, réservations de la plateforme. Le tableau de bord ne valide plus
  aucun compte directement.

### 19.4 Limites assumées

- Le **mode sombre / clair** (point 4) n'est pas implémenté : l'application reste en thème clair.
- Le **paiement client par le numéro de la plateforme** (point 5) est implémenté dans la **vague C**
  (voir §20) : la commission est prélevée automatiquement et le reversement est préparé et tracé,
  mais **son exécution reste manuelle** (aucune API marchande MTN / Orange n'est connectée).
- Les **e-mails** de notification ne partent que si le SMTP est configuré (transport par défaut :
  `log`) ; les notifications internes sont, elles, toujours créées.
- La fiche porte sur le compte `users` de rôle `prestataire` : un compte sans profil professionnel
  n'a pas de fiche.

## 20. Collecteur de paiements de la plateforme (23/11/2026) ✅ (vague C — point 5)

> Point 5 de la demande en six points : « Pour les clients devrait payer un service ou un
> prestataire via le numéro de la plateforme qui soustrait sa commission et envoyer le reste dans le
> compte du professionnel automatique et à l'instant de la transaction. »

### 20.1 Parcours client

- **Page `/client/commandes/{id}/paiement/collecteur`** (`Client/Paiement.vue`) : récapitulatif de
  la commande (montant, taux de commission, commission prélevée, net reversé au professionnel),
  choix du **canal de collecte**, **affichage en grand du numéro** de la plateforme vers lequel
  transférer, saisie de la **référence de la transaction opérateur** et case de confirmation.
- **Bouton « Payer »** sur `/client/commandes`, affiché uniquement pour une commande **payable et
  sans paiement** (drapeaux `payable` et `paiement_existe` calculés par le serveur).
- **Canaux proposés** : seuls les canaux dont le numéro est **effectivement configuré** dans
  `/super-admin/reglages` sont proposés. Sans numéro renseigné, le parcours n'est pas disponible.
- Le client ne saisit **ni montant, ni commission, ni statut, ni référence interne** : tout est
  produit par le serveur.

### 20.2 Commission et reversement

- **Commission prélevée automatiquement** à l'instant de la transaction, à partir du **taux figé sur
  la commande** (`App\Support\CommissionPlateforme`).
- **Reversement préparé automatiquement** : à la même instant, une ligne `virements` porte le
  **montant net**, la **commission prélevée**, le **compte Mobile Money de destination** (numéro du
  salon prioritaire, sinon celui du compte) et une **référence** générée par la plateforme.
- **Deux statuts** : `a_virer` (ordre de transfert émis, argent pas encore envoyé) et `vire`
  (transfert effectué et daté).
- Le professionnel voit le **statut du reversement** dans ses paiements (« À virer » / « Viré »).

### 20.3 Espace Super Admin — file des reversements

- **Page `/super-admin/reversements`** (`SuperAdmin/Reversements.vue`) : montants **à virer**,
  **déjà virés**, **commissions perçues**, filtre par statut, tableau (référence, professionnel,
  montant net, commission, destination, statut, date) et cartes mobiles.
- **Action « Marquer viré »** : le numéro Mobile Money de destination peut être **saisi ou corrigé**
  au moment du virement. Un professionnel **sans numéro connu** n'est donc pas bloqué.
- Un reversement **déjà viré n'est jamais réécrit** (message d'erreur explicite).

### 20.4 Notifications

- `ReversementEnAttenteNotification` → **professionnel** (le net est dû).
- `CollecteurPaiementNotification` → **Super Admin** (la file « à virer » doit être traitée).
- `ReversementEffectueNotification` → **professionnel** (le transfert a été exécuté).

### 20.5 Limites assumées

- Les **API marchandes MTN / Orange Money ne sont pas connectées** : le client transfère
  lui-même sur le numéro de la plateforme, et le reversement est **préparé automatiquement mais
  exécuté manuellement** par l'administration, puis **tracé**. Ce n'est **pas** un virement Mobile
  Money automatique.
- Un professionnel **sans numéro Mobile Money connu** ne bloque pas le paiement : le reversement
  reste « à virer » et l'administration complète la destination au moment du virement.
- Le canal proposé au client dépend des **réglages** : sans numéro renseigné dans
  `/super-admin/reglages`, le parcours par le collecteur n'est pas disponible.

## 21. Mode sombre / clair (23/11/2026) ✅ (vague B — point 4)

- **Bascule accessible partout** — `KcThemeToggle.vue` (bouton d'une seule icône : soleil quand le
  thème est sombre, lune quand il est clair) est présent dans la barre supérieure de l'espace
  connecté, dans l'en-tête public, sur l'écran de connexion et sur la page d'accueil. Son
  `aria-label` décrit l'action (« Activer le thème sombre ») et non l'état, et son `title` reprend
  le même libellé.
- **Persistance sur l'appareil** — la préférence est enregistrée dans `localStorage` sous la clé
  `kc-theme`, par `resources/js/utils/theme.js` (`applyTheme()`, `toggleTheme()`). La source unique
  de l'état est ce module ; aucun composant ne gère sa propre couleur de fond.
- **Aucun flash au chargement** — un script inline de `resources/views/app.blade.php` lit la
  préférence enregistrée (avec repli sur `prefers-color-scheme`) et pose la classe `dark` sur
  `<html>` **avant le premier rendu**. La page ne s'affiche donc jamais brièvement en clair.
- **Jetons sémantiques plutôt que variantes `dark:`** — les couleurs des surfaces, textes,
  bordures et états ne sont plus écrites en dur dans les composants : chacune utilise un jeton
  (`bg-kc-surface`, `text-kc-text-muted`, `border-kc-border`, `bg-kc-accent-soft`…). La valeur
  réelle est une **variable CSS** (triplet RGB) déclarée une fois pour le thème clair (`:root`) et
  une fois pour le thème sombre (`.dark`) dans `resources/css/app.css`, exposée par
  `tailwind.config.js` en `darkMode: 'class'`. **75 fichiers Vue** ont été repris sur cette base.
- **Couleurs de marque** — depuis décembre 2026, l'or est un jeton qui suit le thème ; le rose,
  l'ambre et la prune d'origine ne sont plus utilisés.
- **Surfaces toujours sombres** — bandeau et pied de page de l'accueil, panneau latéral de l'écran
  de connexion, voiles des tiroirs et des modales, carte de synthèse d'une réservation : ces
  surfaces conservent volontairement leurs couleurs littérales, afin de rester lisibles quel que
  soit le thème.

### 21.1 Limites assumées

- La préférence est **strictement locale au navigateur** : elle n'est ni rattachée au compte
  utilisateur, ni synchronisée entre appareils.
- Le thème s'applique **côté client** ; la couleur de fond déclarée par le serveur reste claire.
  Sans conséquence : les pages sont rendues par Vue.
- Aucun réglage supplémentaire n'est nécessaire : il n'y a **ni migration, ni variable
  d'environnement, ni clé de configuration** à ajouter.

## 22. Internationalisation FR / EN (24/11/2026) ✅

- **Deux langues réelles** — le français (langue par défaut) et l'anglais. Le choix est proposé
  dans la barre supérieure et dans le menu profil, mémorisé dans un **cookie chiffré** `kc-locale`
  (`App\Http\Middleware\SetLocale`, `App\Http\Controllers\LocaleController`) : il est donc conservé
  d'une session à l'autre et disponible dès la première requête. La liste des langues est
  centralisée dans `config('app.locales')`.
- **Un seul jeu de fichiers pour le serveur et le front** — `lang/{fr,en}/ui.php` (libellés
  partagés) et `lang/{fr,en}/pages/<domaine>.php` (libellés par domaine : `admin`, `auth`,
  `client`, `employe`, `home`, `messagerie`, `notifications`, `prestataire`, `superadmin`).
  `App\Support\Translations` les fusionne et les partage aux pages Inertia (`HandleInertiaRequests`).
  Le serveur lit `trans('ui.…')`, le front lit `t('pages.…')` : **une divergence est impossible**.
- **Libellés métier traduits côté serveur** — `App\Support\Libelle` produit les statuts de
  commande, les statuts de validation, les métiers, les moyens de paiement, les statistiques, les
  jours et les lieux **dans la langue active**. Les contrôleurs renvoient le libellé déjà traduit ;
  aucun contrôleur ne compare des chaînes françaises, et le front n'affiche plus de libellé métier
  en dur.
- **Statuts centralisés côté front** — `resources/js/utils/statut.js` (`statutLabel()`,
  `statutVariant()`) lit le même dictionnaire ; les badges de statut sont identiques dans toutes les
  pages et dans les deux langues.
- **Notifications retraduites à la lecture** — chaque notification est enregistrée en français
  **avec** sa clé de traduction et ses paramètres (`title_key`, `message_key`, `params`) ;
  `App\Support\NotificationFeed` la retraduit dans la langue du lecteur au moment de l'affichage.
  **Aucune ligne de base de données n'est réécrite** et aucune migration n'a été nécessaire.
- **Formats adaptés, devise conservée** — les dates et les nombres suivent la locale
  (`fr-CM` / `en-GB`) ; **la devise reste le franc CFA** dans les deux langues
  (`App\Support\CurrencyFormatter`).
- **Données utilisateur jamais traduites** — un nom de salon, un avis ou un message de messagerie
  restent dans la langue de leur auteur : seuls les libellés d'interface sont traduits.
- **Parité vérifiée automatiquement** — `tests/Feature/LocaleTest.php` contrôle que `lang/fr` et
  `lang/en` contiennent les mêmes fichiers et les mêmes clés.
- **Documentation de la refonte** — `KARIM_CUT_UI_UX_DOCUMENTATION.md` (racine du dépôt) décrit
  l'interface livrée : identité visuelle, thème, système de composants, navigation,
  internationalisation, tableaux de bord, responsive, micro-animations, règles d'usage,
  vérification et limites connues.

### 22.1 Limites assumées

- Les **notifications créées avant** l'introduction des clés de traduction restent affichées dans
  leur langue d'origine (français). Elles ne sont pas réécrites en base : seule la lecture est
  traduite.
- Aucune **troisième langue** n'est prévue : le ajout en impose une dans `config('app.locales')`,
  un dossier `lang/<locale>/` et les clés correspondantes dans `lang/en/` (parité vérifiée par les
  tests).
- L'**anglais** est une traduction fonctionnelle, pas une relecture éditoriale native : la
  terminologie métier reste celle du cahier des charges.

## 23. Catégories et variantes de prestations (25/11/2026) ✅ (chantier 4, vague 1c — spec §6, §7)

### 23.1 Catégories (taxonomie globale)

- **Espace Super Admin** — page `/super-admin/categories` (`SuperAdmin/Categories.vue`) : création,
  édition, activation / désactivation, suppression, avec le nombre de prestations rattachées.
  La **taxonomie est globale à la plateforme** : elle est créée et maintenue par le Super Admin,
  puis proposée aux professionnels dans leur formulaire de prestation.
- **Règles** — le nom d'une catégorie est **unique** ; une catégorie **désactivée** reste lisible
  mais n'est plus proposée dans les formulaires ; **une catégorie porteuse de prestations ne peut
  pas être supprimée** (la désactivation est proposée à la place), afin qu'aucune prestation ne
  perde sa catégorie sans décision explicite.
- **Filtre public** — la recherche de professionnels accepte un filtre `categorie` ; seules les
  catégories **actives** y sont proposées.

### 23.2 Statut d'une prestation

- Chaque prestation porte un statut `actif` (défaut) ou `inactif`, réglable par le professionnel.
- **Une prestation inactive reste dans le catalogue du professionnel** (elle y est comptée et
  administrable) mais **disparaît de toutes les surfaces clients** : recherche publique, fiche du
  professionnel, page de réservation. Elle ne peut plus être réservée (le serveur refuse la
  réservation).

### 23.3 Variantes de prestation

- **Espace professionnel** — depuis « Mes prestations », chaque prestation affiche le nombre de
  ses variantes et ouvre leur gestion dans une modale : ajout, modification (nom, description,
  prix, durée, activation), suppression.
- **Isolation** — un professionnel ne manages que les variantes de **ses propres prestations** :
  toute tentative sur une prestation d'autrui renvoie un **404**.
- **Unicité** — deux variantes d'une même prestation ne peuvent pas porter le même nom (la
  contrainte est aussi portée par la base : unique `(service_id, nom)`). Le même nom peut être
  réutilisé sur une autre prestation.
- **Réservation** — le client choisit la variante **active** de la prestation retenue. **Le serveur
  recalcule tout** : le prix et la durée retenus sont ceux de la variante, jamais ceux envoyés par
  le navigateur. Une variante inactive ou étrangère à la prestation fait échouer la réservation.
- **Historique** — la variante retenue est **figée** sur la commande (`service_variant_id` et
  `nom_variante`) : l'historique reste lisible même si la variante est ensuite renommée ou
  supprimée ; la référence devient alors nulle, le libellé figé demeure.

### 23.4 Limites assumées

- **Le nom et la description d'une catégorie ne sont pas traduits** : ce sont des données saisies
  par l'administration, pas des libellés d'interface. Les libellés qui les entourent le sont.
- **La migration du 25/11/2026 a été appliquée sur la base de développement** :
  `php artisan migrate --force` → *Ran*. La commande est additive, aucune donnée existante n'a
  été modifiée ni supprimée.
- **L'estimation affichée au client peut différer du montant enregistré** si le professionnel
  modifie la variante entre l'affichage et la confirmation : le serveur fait foi.
- Une prestation **inactive** n'apparaît plus sur la fiche publique du professionnel : elle n'est
  plus proposée, mais elle reste gérable dans l'espace professionnel.

## 24. Réservation et règlement au salon (26/11/2026) ✅

> Trois points signalés par le responsable : « je ne peux pas faire une réservation, aucun bouton
> d'actions », « aucun bouton de paiement », et « si le client paie en cash, comment le Super Admin
> récupère-t-il son pourcentage ? ».

### 24.1 Le bouton « Réserver » manquait

- **Cause réelle** : le bouton « Réserver » n'existait que sur la **fiche** du professionnel
  (`Client/PrestataireProfil.vue`) et n'était rendu que pour une session de rôle `client`. Sur les
  **listes** — résultats de recherche et « prestataires recommandés » du tableau de bord client —
  les services étaient affichés mais **aucun bouton d'action** ne l'était : il fallait ouvrir la
  fiche. Le parcours serveur, lui, fonctionnait déjà.
- **Correctif** : un bouton « Réserver » est désormais rendu sur les **cartes de résultats** et dans
  le **tableau** de la recherche, et sur les cartes de professionnels recommandés du tableau de bord
  client. Le bouton est conditionné par `auth.user.role === 'client'` : un visiteur non connecté ou
  un autre rôle n'aboutit pas à une route interdite, il passe par la fiche.

### 24.2 Le règlement au salon déclaré par le client

- **Bouton « Payé au salon »** dans « Mes commandes » (tableau et version mobile), **précédé d'une
  confirmation** (modale). Il appelle la route existante `POST client/commandes.paiement.store`
  avec le moyen `especes`.
- Le serveur reste maître : statut `payé`, référence et montants sont produits par le serveur, la
  commission utilise le **taux figé** sur la commande, la commande passe en `confirmee` et
  **un seul paiement** peut être rattaché à une commande (index unique en base).
- Le paiement créé porte le **canal `direct`** : l'argent est resté chez le professionnel, il
  n'a jamais transité par la plateforme.

### 24.3 La commission quand le client paie en espèces

- **Ce que la plateforme encaisse et ce qu'elle doit recouvrer ne se confondent plus** :
  - canal `collecteur` (le client a transféré sur le numéro de la plateforme) → la commission est
    **encaissée**, le net est **préparé en reversement** vers le professionnel (table `virements`) ;
  - canal `direct` (règlement au salon) → **aucune commission** depuis le 12/12/2026
    (Modèle A, voir §25). Entre le 26/11 et le 12/12/2026, elle était calculée et affichée comme due.
- **Avant**, les écrans du Super Admin additionnaient la commission de **tous** les paiements : une
  commission due sur un règlement en espèces apparaissait comme de l'argent en banque. Les
  agrégats sont désormais **séparés par canal** sur `/super-admin/paiements` (« Commissions
  encaissées » / « Règlements au salon » depuis le 12/12/2026) et sur le tableau de bord Super Admin.
- Le **net à reverser** ne compte que le canal `collecteur` : sur un règlement direct, la plateforme
  n'a jamais détenu la somme, elle ne peut donc pas la reverser.
- **Aucune statistique inventée** : chaque valeur est la somme réelle des lignes de `paiements`,
  filtrées sur `statut` et sur `canal`.

### 24.4 Limites assumées

- **Aucune commission n'est prélevée sur un règlement en espèces.** La question laissée ouverte ici
  le 26/11/2026 a été tranchée le 12/12/2026 : le cahier des charges (spec §19, **Modèle A —
  paiement au salon**) est appliqué, le revenu de la plateforme provient des **abonnements** (§25).
- Le **règlement en espèces reste déclaratif** : le client déclare avoir payé, aucune somme n'est
  comptée ou photographiée.
- Aucune donnée existante n'a été modifiée : les agrégats ont changé, pas les lignes.

## 25. Revenus réels du professionnel et encaissement au salon (12/12/2026) ✅ (vague 1)

> Première étape de la commande du responsable : « corriger d'abord le revenu affiché au
> professionnel et lui donner le bouton d'encaissement cash ».

### 25.1 Le revenu affiché était sous-estimé

- **Cause réelle** : le revenu du professionnel était calculé par
  `SUM(montant_net)` sur **tous** ses paiements. Or le `montant_net` est le montant **après
  commission**. Sur un règlement au salon (canal `direct`), l'argent n'a jamais transité par la
  plateforme : le professionnel a reçu la **totalité** du montant. Additionner les deux canaux
  sous-estimait donc son revenu, et d'autant plus que la commission du canal direct n'est
  aujourd'hui **plus prélevée** (voir §26).
- **Correctif** : la classe `App\Support\RevenusProfessionnel` centralise la mesure :
  - `calculer(int $prestataireId)` → revenus totaux, part `direct`, part `collecteur`, commission
    réellement prélevée, nombre d'encaissements ;
  - `revenuPaiement(Paiement $p)` → le revenu d'un règlement donné ;
  - `commissionApplicable(Paiement $p)` → la commission réellement encaissée par la plateforme.
- Les écrans du professionnel (« Mes revenus », tableau de bord, « Mes paiements ») et les écrans
  d'administration s'appuient désormais sur cette source unique. **Aucune statistique inventée** :
  chaque valeur est une somme réelle de lignes de `paiements`.
- Les paiements dont le `canal` est **nul** (lignes antérieures à l'ajout du canal) sont traités
  comme des règlements directs, de la même manière que dans l'espace d'administration.

### 25.2 Le bouton d'encaissement cash

- Une nouvelle route `POST /prestataire/commandes/{commande}/paiement`
  (`prestataire.commandes.paiement.store`) permet au **professionnel** de déclarer le règlement
  qu'il a encaissé au salon (espèces ou Mobile Money versé directement au salon).
- Le bouton n'est proposé que si la commande est **payable** et **sans paiement déjà posé** ; il
  est désactivé dans le cas contraire.
- **Le serveur reste maître** : le moyen de paiement est validé contre la liste blanche serveur
  (`Paiement::MOYENS_PAIEMENT`), le montant est **recalculé** côté serveur, la référence est
  générée par le serveur, le statut `payé` est décidé par lui, et le canal est forcé à `direct`.
  La commande passe en `confirmée` si elle était encore en attente ; un statut déjà avancé n'est
  pas écrasé.
- La commande est relue **sous verrou** dans la transaction : deux encaissements simultanés ne
  peuvent pas créer deux lignes de paiement.
- L'opération est protégée par la **politique** `PaiementPolicy::encaisser()` : seul le
  professionnel concerné peut encaisser le règlement de sa commande, et seulement si elle est
  encore payable.
- Le **client** est prévenu par la notification `CashPaymentRecordedNotification` que son
  règlement a été enregistré.

### 25.3 Limites assumées

- Le règlement cash reste **déclaratif** : aucune somme n'est comptée ni photographiée.
- Le professionnel ne peut pas encaisser une commande déjà payée, ni une commande annulée ou
  terminée.
- Aucun montant envoyé par le navigateur n'est pris en compte : le serveur recalcule tout.

## 26. Commission sur canal direct — décision Modèle A (12/12/2026) ✅ (vague 2)

> Deuxième étape de la commande du responsable : « trancher le sort de la commission sur canal
> direct ».

### 26.1 La décision

- Le cahier des charges (spec §19, **Modèle A — paiement au salon**) prévoit que la plateforme
  **ne prélève aucune commission** sur un règlement effectué au salon, et que son propre revenu
  provient des **abonnements** des professionnels (spec §22).
- Le code applique désormais cette règle : `CommissionPlateforme::repartition(Commande $commande,
  string $canal)` prend désormais le canal en compte.
  - canal `collecteur` (l'argent transite par le numéro de la plateforme) → la commission est
    **prélevée** sur le montant total et le net est **préparé en reversement** ;
  - canal `direct` (règlement au salon) → la commission est **nulle**.
- Le taux reste **figé sur la commande** au moment de la réservation : l'historique financier ne
  bouge pas. Une commande antérieure sans taux figé utilise le taux global du moment.

### 26.2 Ce que cela change dans les écrans

- Les commissions **dues mais jamais encaissées** disparaissent des écrans d'administration :
  elles n'existent plus sur un nouveau règlement direct.
- Les agrégats du Super Admin sont renommés pour dire ce qu'ils mesurent :
  - « Commissions encaissées » (canal `collecteur`) ;
  - « Règlements au salon » — le **volume** encaissé directement par les professionnels, sur
    lequel la plateforme ne prélève rien (ce n'est plus une « commission à recouvrer »).
- Le **net à reverser** ne compte que le canal `collecteur` : sur un règlement direct, la
  plateforme n'a jamais détenu la somme.
- Les lignes de paiement affichent la commission **réellement prélevée**
  (`RevenusProfessionnel::commissionApplicable()`) et le **revenu du professionnel**
  (`RevenusProfessionnel::revenuPaiement()`).

### 26.3 Limites assumées

- **Aucune ligne de paiement existante n'a été modifiée** : les anciens règlements directs
  conservent la commission historique qu'ils portaient ; elle est simplement **affichée et
  comptée** comme non encaissée, jamais comme de l'argent en banque.
- Aucun recouvrement automatique n'est mis en place : la plateforme ne prélève rien sur ce
  canal, elle n'a donc rien à recouvrer.
- Le reversement du canal `collecteur` reste **manuel** (aucun lien avec les API marchandes MTN
  ou Orange) : le reversement est préparé puis exécuté à la main.

## 27. Actions sur les abonnements : prolonger, changer de formule (12/12/2026) ✅ (vague 3)

> Troisième étape de la commande du responsable : « les actions d'abonnement manquantes
> (prolonger, changer de formule) ».

### 27.1 Prolonger un abonnement

- Nouvelle route `PATCH /super-admin/abonnements/{abonnement}/prolonger`
  (`superadmin.abonnements.prolonger`) : l'administration ajoute un nombre de mois (de 1 à 24)
  à la période de couverture d'un abonnement.
- Un abonnement **échu** est **renouvelé** : la nouvelle période commence à la date du jour. Un
  abonnement **actif** est **prolongé** à partir de sa date de fin.
- Le **prix ne change pas** : c'est celui de la formule qui a été validée. Le revenu mensuel
  affiché reste donc exact.
- L'offre **gratuite** n'a pas de limite de temps : elle n'est pas prolongeable.
- Une demande **en attente** passe d'abord par la validation ou le refus : la prolongation ne
  s'applique qu'à un abonnement déjà arbitré.

### 27.2 Changer de formule

- Nouvelle route `PATCH /super-admin/abonnements/{abonnement}/formule`
  (`superadmin.abonnements.formule`) : l'administration bascule l'abonnement vers une autre
  formule.
- Les formules proposées viennent de la **configuration serveur** (`config('abonnements.plans')`) :
  le navigateur ne peut pas proposer un prix, et le montant est **recalculé par le serveur**.
- La période **repart de la date du jour** et l'abonnement repasse en `actif`.
- Un professionnel n'a qu'**une formule active à la fois** : les autres abonnements actifs du
  même compte sont clos au moment du changement.
- Choisir la formule déjà active est refusé avec un message explicite.

### 27.3 Ce qui a été ajouté à l'interface

- La page « Abonnements » de l'espace Super Admin affiche désormais, pour chaque ligne, la
  période (`début` / `fin`), la formule en clair, et **deux actions** quand elles sont possibles :
  « Prolonger » et « Changer de formule ».
- Le professionnel concerné est prévenu par la notification `AbonnementModifieNotification` (un
  type par action : prolongation ou changement de formule).

### 27.4 Limites assumées

- La prolongation porte sur la **période**, pas sur le prix : une remise commerciale ne se
  règle pas depuis cet écran.
- Aucun encaissement n'est déclenché : prolonger ou changer de formule est une décision
  commerciale **gratuite** de la plateforme, elle ne génère pas de ligne de paiement.
- La limite de 24 mois par prolongation est posée par le serveur.

### 27.5 Prix et durée des formules (22/12/2026)

| Formule | Prix | Durée |
| --- | --- | --- |
| Découverte | Gratuit | Sans limite |
| Essentiel | 3 000 FCFA | 1 mois |
| Pro | 5 000 FCFA | 1 mois |
| Premium | 10 000 FCFA | 1 mois |

- Prix fixés dans `config/abonnements.php` le 22/12/2026, à la demande du responsable
  (auparavant 5 000, 10 000 et 20 000 FCFA). Les abonnements existants gardent le prix déjà payé.
- Une formule payante dure **un mois à partir de son activation** ; la date de fin est enregistrée
  dans `abonnements.fin`. La tâche planifiée `karimcut:expire-abonnements` (chaque jour à 00:15)
  passe les formules échues en « expiré » ; le professionnel retrouve alors les quotas de l'offre
  Découverte. Le Super Admin peut prolonger (§27.1) ou changer de formule (§27.2).
- L'échéance et les jours restants sont affichés au professionnel (page Abonnement, tableau de
  bord) et au Super Admin (colonne « Période »).

## 28. Relances de rendez-vous (12/12/2026) ✅ (vague 4a)

> Quatrième étape de la commande du responsable : « les relances et les promotions, qui sont des
> pans entiers à construire ».

### 28.1 Le périmètre

- Nouvelle page **« Relances »** (`/prestataire/relances`, `Prestataire/Relances.vue`) : le
  professionnel voit ses réservations **encore ouvertes et à venir**, avec un bouton « Relancer »
  pour chacune, et l'historique de ses rappels.
- Le bouton « Relancer » est aussi disponible **directement sur la liste des commandes** du
  professionnel.

### 28.2 Ce que la plateforme compose

- **La plateforme est l'unique source du message** : date du rendez-vous, prestation, prix et
  salon sont repris de la réservation. Le professionnel peut **compléter** le texte (300
  caractères maximum), il ne peut ni choisir le rendez-vous ni son montant.
- Le message est **archivé** dans la table `relances` : l'historique reste lisible même si la
  commande change ensuite.
- Le client reçoit une notification `RappelRendezVousNotification`.

### 28.3 Les garde-fous

- Seul le professionnel concerné peut relancer **sa** réservation.
- Seules les réservations **encore ouvertes** (`en_attente` ou `confirmée`) et **à venir** sont
  relançables : une prestation honorée, refusée ou annulée n'a plus rien à rappeler.
- **Un seul rappel par commande et par jour** : le bouton est désactivé dans la journée, et le
  serveur refuse une seconde relance le même jour.
- Le message libre est donné **tel quel** : une donnée saisie par un utilisateur n'est jamais
  traduite.

### 28.4 Limites assumées

- La relance est **déclarative** : elle part par la notification interne de la plateforme, aucun
  envoi SMS, e-mail ou WhatsApp externe n'est branché.
- L'historique affiché est limité aux **20 derniers** rappels.

## 29. Promotions (12/12/2026) ✅ (vague 4b)

> Spec §26. Les promotions sont un pan entier : elles sont construites **de bout en bout**, du
> catalogue du professionnel jusqu'à la remise appliquée sur la réservation.

### 29.1 Les sept mécanismes

Le professionnel choisit parmi sept types de promotion :

| Type | Effet | Conditions |
| --- | --- | --- |
| `reduction_pourcentage` | Pourcentage sur le prix de la prestation | Valeur en pourcentage |
| `reduction_fixe` | Montant fixe en FCFA | Valeur en montant |
| `prestation_offerte` | La prestation est offerte | Prestation obligatoire |
| `promotion_periode` | Réduction sur une période donnée | Dates de début et de fin obligatoires |
| `offre_nouveau_client` | Réduction pour un premier client | Aucune visite préalable |
| `offre_anniversaire` | Réduction pour un client fidèle | Mois et jour du premier rendez-vous |
| `offre_heures_creuses` | Réduction sur des heures creuses | Jours et plage horaire |

- L'**unité** de la valeur est stockée avec elle (`unite_valeur` = `pourcentage` ou `montant`) :
  un même champ ne porte jamais « 20 % » et « 2 000 FCFA » à la fois.
- Une promotion peut viser **une prestation** ou **tout le catalogue** du professionnel.

### 29.2 Le moteur de règles est côté serveur

- La classe `App\Support\PromotionApplicabilite` porte **toutes** les règles : activité,
  prestation, période, premier client, anniversaire, heures creuses, plafonds global et par
  client. Chaque refus porte une **raison** explicite, affichée au client.
- La remise est **toujours recalculée par le serveur** (spec §31) : le navigateur n'envoie qu'un
  `promotion_id` ou un `promotion_code`. Un client qui forge une `remise` ou un `montant_total`
  dans sa requête voit ses valeurs **ignorées**.
- La remise est **plafonnée au prix de la prestation** : elle ne peut pas rendre le total
  négatif.
- La commission plateforme est calculée sur le **montant réduit** : le canal `collecteur` et le
  canal `direct` restent cohérents entre eux.

### 29.3 Les plafonds et la traçabilité

- `max_utilisations` (plafond global) et `max_utilisations_par_client` (plafond par client) sont
  vérifiés **au moment de la réservation**, contre les usages réels.
- Chaque réservation qui applique une promotion écrit une ligne dans `promotion_usages` : c'est
  ce qui permet de compter les usages, de mesurer l'effet réel d'une promotion et d'afficher la
  remise totale accordée au professionnel.
- La commande conserve `promotion_id` et `remise` : le montant total explique **pourquoi** il est
  inférieur au prix du catalogue, sans jamais être recalculé à la lecture.

### 29.4 Côté professionnel

- Nouvelle page **« Promotions »** (`/prestataire/promotions`, `Prestataire/Promotions.vue`) :
  création, modification, activation/désactivation et suppression, avec quatre indicateurs
  (promotions actives, total, utilisations, remise accordée).
- Le code de promotion est **unique par professionnel**.
- **Politique de suppression** : une promotion **déjà utilisée** est **désactivée**, jamais
  supprimée — l'historique des réservations doit rester lisible. Seule une promotion inutilisée
  est supprimée définitivement.
- Un professionnel ne peut ni voir ni modifier la promotion d'un autre : le contrôle est fait
  côté serveur.
- La **création** d'une promotion prévient les clients du professionnel
  (`PromotionNotification`).

### 29.5 Côté client

- La page de réservation affiche les promotions **applicables** du salon, recalculées par le
  serveur à chaque changement de prestation ou de date, via la route
  `GET /prestataires/{prestataire}/promotions` (`client.prestataire.promotions`).
- Le client peut appliquer une promotion d'un clic, ou saisir un **code**. Un code inconnu ou non
  applicable affiche un message explicite ; la recherche est **insensible à la casse**.
- La remise estimée est affichée dans le récapitulatif du total. Tant qu'aucune prestation n'est
  choisie, aucune remise ne peut être calculée : le serveur renvoie alors `0` et l'interface
  n'affiche aucun montant.
- **La réservation reste possible sans promotion** : un échec de chargement de la liste n'empêche
  jamais de réserver.

### 29.6 Limites assumées

- **« Anniversaire »** : la table `users` ne porte pas de date de naissance. L'éligibilité se
  base donc sur le **mois et le jour du premier rendez-vous** du client chez ce professionnel —
  des données réelles, sans modification du schéma.
- **« Heures creuses »** : le formulaire de réservation ne demande qu'une date (le rendez-vous est
  placé à l'heure d'ouverture du salon). L'éligibilité repose donc sur la **liste de jours** et
  sur le **chevauchement** entre la plage horaire de la promotion et l'heure d'ouverture du
  salon : c'est une approximation documentée.
- Le **plafond par client** est vérifié sur les usages déjà enregistrés, pas sur une table de
  fidélité : il n'existe pas de système de points (spec §25, absent).
- Les règles sont évaluées à la **réservation** : une promotion créée après une réservation
  ne s'applique pas rétroactivement à cette réservation.

## 30. Paiement d'abonnement par Mobile Money (22/12/2026) ⏳ préparé, désactivé

> Demande : « lorsqu'il choisit MTN, on lui demande son numéro ; il lance le paiement, qui se
> verse sur le compte du Super Admin, et son abonnement s'active automatiquement après réception
> du paiement ».

### 30.1 Ce qui fonctionne aujourd'hui (parcours manuel, amélioré)

- La page Abonnement affiche les **numéros Mobile Money de la plateforme** (réglages du Super
  Admin) et le montant exact à envoyer, puis demande la référence du transfert.
- Le Super Admin vérifie la réception et active la formule (même règle qu'avant).

### 30.2 Ce qui est prêt, désactivé par défaut

- Choix de l'opérateur (MTN MoMo, Orange Money) et saisie du numéro (9 chiffres camerounais) ;
  la plateforme demande le paiement au fournisseur, qui envoie une invite sur le téléphone.
- L'abonnement est activé **uniquement** à la réception de la confirmation du fournisseur
  (`POST /paiements/mobile-money/notification`), jamais sur la parole du navigateur. Le montant
  vient du serveur, la confirmation est signée et traitée une seule fois. Le professionnel est
  prévenu par notification.
- Si le fournisseur refuse la demande, elle est retirée et le professionnel peut recommencer.
- Code : `App\Contracts\PasserelleMobileMoney`, `App\Support\MobileMoney\MobileMoney`,
  `PaiementAbonnementController`, `App\Support\ActivationAbonnement` (règle d'activation
  partagée avec la validation du Super Admin), table `paiements_abonnement`, 10 tests
  (`PaiementAbonnementTest`).

### 30.3 Pour l'activer

1. Ouvrir un compte marchand chez un agrégateur (MTN MoMo API, Orange Money Web Payment, CinetPay,
   Campay, Notch Pay…). L'argent arrive sur le **compte marchand**, pas sur un numéro personnel ;
   l'agrégateur le reverse ensuite selon son contrat.
2. Écrire la classe de passerelle du fournisseur choisi et la déclarer dans
   `config/mobile_money.php` (`passerelles`).
3. Renseigner `MOBILE_MONEY_ACTIF=true`, `MOBILE_MONEY_FOURNISSEUR` et les clés dans `.env`.

### 30.4 Limites assumées

- Aucune passerelle réelle n'est livrée : aucun fournisseur n'a été choisi.
- Une demande restée sans confirmation garde l'abonnement « en attente » ; le Super Admin peut
  la refuser.
