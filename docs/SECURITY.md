# Sécurité — KARIM-CUT

> Revue du 16/11/2026, complétée après le **chantier 0** (restauration de l'application), le
> **chantier 1** (sécurité et corrections de fond, 18/11/2026) et le **chantier 2** (fiabilité
> fonctionnelle, 18/11/2026).
> Les éléments sont classés par gravité décroissante. Les correctifs appliqués sont signalés
> par ✅ ; les autres restent à traiter — voir `docs/PROGRESS.md` et `docs/DEVELOPMENT_PLAN.md`.

## 1. Application fonctionnelle depuis le chantier 0

L'application ne démarrait pas (4 modèles Eloquent et 5 migrations vides → `Class "App\Models\Commande"
not found`). **Les 9 fichiers ont été reconstitués** le 16/11/2026 à partir du schéma MySQL réel ;
la suite de tests est verte (47/47). La surface d'attaque est de nouveau effective : les défauts
ci-dessous sont donc à traiter en priorité.

## 2. Défauts d'authentification et d'autorisation

### 2.1 Le rôle n'est pas enregistré à l'inscription — ✅ CORRIGÉ

`app/Http/Controllers/Auth/RegisteredUserController.php:46-51` crée l'utilisateur avec
`User::create([... 'role' => $request->input('account_type') ...])`, mais
`app/Models/User.php` ne déclarait `role` dans son `$fillable` → `role` était **silencieusement
ignoré** et tous les comptes créés avaient `role = null`.
**Corrigé au chantier 0** : `role`, `phone` et `adresse` sont dans le `$fillable`, et le modèle
expose `role`/`actif` par défaut. Vérifié par `tests/Feature/MarketplaceUserFlowsTest.php`.

### 2.2 Aucune `Policy` — contrôle d'accès par vérification ad hoc — ✅ CORRIGÉ (chantier 1)

Il n'existe **aucune** classe `Policy` dans `app/Policies/`. Les contrôles reposent sur des
`abort_unless(...)` manuels. **Ceux qui existent ont été relus un par un et sont corrects** :

- `MessagerieController::show` (ligne 67) et `store` (ligne 99) : l'utilisateur doit être le client
  ou le prestataire de la commande → pas d'IDOR.
- `ReviewController::store` (ligne 57) : `abort_unless($commande->client_id === $user->id, 403)`.
- `PaiementController::store` (ligne 92) : le demandeur doit être le client ou le prestataire.
- `PrestataireDashboardController` : passe par `$user->commandesPrestataire()->findOrFail(...)`,
  la relation portant le filtre → pas d'accès au commande d'un autre prestataire.

Le risque n'était donc pas un IDOR existant, mais **l'absence de garde-fou systémique** : chaque
nouvelle action devait être auditée à la main, et une omission passait inaperçue.
**Corrigé au chantier 1** : `CommandePolicy`, `PaiementPolicy`, `MessagePolicy` et `ReviewPolicy`
ont été créées ; `Controller` utilise `AuthorizesRequests` ; les contrôleurs délèguent désormais à
`$this->authorize(...)`. Les règles n'ont pas été relâchées : les mêmes cas sont couverts, avec un
refus explicite en cas de conflit d'état (409 pour une commande déjà traitée).

⚠️ Point toujours relevé : `ReviewController::index` propose de noter des commandes au statut
`confirmee` alors que la spec §15 n'autorise l'avis qu'après `terminee`.
✅ **Corrigé le 18/11/2026 (chantier 2)** sur le vocabulaire : les statuts sont désormais des
constantes (`Commande::STATUTS`, `Paiement::STATUTS`, `Abonnement::STATUTS`) et la lecture accepte
encore les anciennes variantes pour l'historique (`Paiement::STATUTS_PAYES` = `payé` / `paye` /
`paid`, `completed` pour les avis), mais **seule la forme canonique est écrite**.

### 2.3 Rôle = chaîne libre — ✅ CORRIGÉ (chantier 2)

Aucune contrainte SQL (`CHECK`/`ENUM`) sur `users.role` : une valeur arbitraire était acceptée par la
base. De même pour `commandes.statut`, `paiements.statut`, `paiements.moyen_paiement`,
`prestataires_profiles.statut_validation`, `abonnements.offre`.
**Partiellement atténué au chantier 1** : le middleware `role` refuse (403) tout rôle absent ou
inconnu de `User::ROLES`, donc une valeur arbitraire ne donnait **plus accès à aucun espace**.
**Corrigé au chantier 2** : la migration `2026_11_18_110000_add_check_constraints.php` ajoute **4
contraintes `CHECK`** au niveau du SGBD :

| Contrainte | Valeurs autorisées |
| --- | --- |
| `chk_users_role` | `client`, `prestataire`, `admin`, `super_admin` |
| `chk_commandes_statut` | `en_attente`, `confirmee`, `refusee`, `annulee`, `terminee`, `no_show` |
| `chk_paiements_statut` | `en_attente`, `payé` |
| `chk_abonnements_statut` | `en_attente`, `actif`, `refuse`, `expire` |

Ces contraintes **ne modifient aucune donnée** : si des lignes existantes violent la nomenclature,
la contrainte est postposée et un avertissement est journalisé. Elles s'appliquent à
MySQL/MariaDB ; SQLite (base de test) ne permet pas d'ajouter une contrainte CHECK à une table
existante — les mêmes règles y sont vérifiées au niveau applicatif.
⚠️ Restent sans contrainte : `paiements.moyen_paiement` (whitelist applicative
`Paiement::MOYENS_PAIEMENT`), `prestataires_profiles.statut_validation` et `abonnements.offre`.

### 2.4 Le middleware `role` est « fail-open » — ✅ CORRIGÉ (chantier 1)

`app/Http/Middleware/RoleMiddleware.php:21` faisait `Auth::user()->role ?? 'client'` : un compte dont le
rôle est `NULL` ou vide **passait** le contrôle `role:client`. Combiné au bug de mass-assignment
(§2.1), tout compte créé par l'inscription était traité comme un client. Un rôle absent ou inconnu
devait conduire à un 403, pas à un repli silencieux sur « client ».
**Corrigé au chantier 1** : le middleware refuse (403) tout rôle absent ou absent de `User::ROLES`
(`Compte sans rôle valide.`). Vérifié par `tests/Feature/SecurityHardeningTest.php`.

### 2.5 La vérification d'email est inopérante — ✅ CORRIGÉ

`app/Models/User.php` : le contrat `MustVerifyEmail` était **commenté**, donc le middleware
`verified` appliqué aux groupes de routes (`routes/web.php:33`) **laissait passer tout utilisateur**
qui n'implémente pas ce contrat. La vérification d'email de la spec §17 n'était jamais appliquée,
alors que les routes de vérification existaient et que `ProfileController` testait déjà
`instanceof MustVerifyEmail`.
**Corrigé au chantier 0** : `User` implémente le contrat et utilise le trait `MustVerifyEmail`.
Les comptes existants sont déjà vérifiés (`email_verified_at` renseigné par la factory et le
seeder) ; les comptes créés par l'inscription devront désormais confirmer leur adresse.

**Mise à jour du 29/12/2026.** Le lien reste un lien **signé** et **limité dans le temps**
(60 minutes), avec 6 tentatives par minute au plus. Le renvoi n'annonce plus un envoi qui a
échoué : l'erreur est affichée et journalisée. Un changement d'adresse dans le profil remet la
vérification à zéro **et** renvoie un lien. Le diagnostic de configuration n'est montré qu'en
environnement local, sans aucun identifiant ; la commande `karimcut:tester-email` n'affiche
jamais ni l'identifiant ni le mot de passe SMTP.

### 2.6 Le profil prestataire n'est jamais créé à l'inscription — ✅ CORRIGÉ

`app/Http/Controllers/Auth/RegisteredUserController.php:46-60` :

```php
$user = User::create([... 'role' => $request->input('account_type') ...]);
if ($user->role === 'prestataire') {   // toujours false : 'role' a été ignoré (§2.1)
    PrestataireProfile::create([...]);
}
```

Double bug enchaîné : le rôle était perdu à la création (§2.1), donc le test était faux, donc **le
`PrestataireProfile` n'était jamais créé**. Un prestataire inscrit se retrouvait sans profil →
**invisible dans la recherche**, tableau de bord vide.
**Corrigé au chantier 0** (conséquence directe du §2.1). Vérifié par
`tests/Feature/MarketplaceUserFlowsTest.php` : le profil du prestataire est bien créé avec son
`type_professionnel` et son `accepte_domicile`.

### 2.7 `EnsureAccountIsActive` dépend du schéma — ✅ CORRIGÉ (chantier 1)

`app/Http/Middleware/EnsureAccountIsActive.php:15` testait `Schema::hasColumn('users', 'actif')` :
si la colonne n'existe pas (base mal migrée), **la suspension n'était jamais appliquée**.
Ce même `Schema::hasColumn` était appelé **à chaque requête HTTP** → une introspection du schéma MySQL
par requête, non mise en cache.
**Corrigé au chantier 1** : le contrôle est désormais `$request->user()->actif === false` (la colonne
existe, restaurée au chantier 0) — aucune introspection du schéma en requête.

### 2.8 Session — ✅ CORRIGÉ (chantier 1)

`SESSION_ENCRYPT=false` et `SESSION_SECURE_COOKIE` non défini.
**Corrigé au chantier 1** : `config/session.php` lit désormais `SESSION_ENCRYPT` et
`SESSION_SECURE_COOKIE`, tous deux **à `true` en production** et à `false`/`null` ailleurs (le cookie
`secure` est ignoré par les navigateurs en HTTP : l'activer en local empêcherait toute connexion et
casserait les tests). Les deux variables sont documentées dans `.env.example`.

### 2.9 Absence de limitation de débit (rate limiting) — ✅ CORRIGÉ (chantier 1)

Seuls la connexion (5 tentatives / minute / `email|ip`), la vérification d'e-mail
(`throttle:6,1`) et la réinitialisation de mot de passe (60 s) étaient limités.
**Sans `throttle`** : l'inscription, la réservation, la messagerie, le dépôt d'avis, l'enregistrement
d'un paiement et la souscription d'abonnement.
→ Créer des comptes en boucle (gonflement de la base, `users.email` unique contournable par changement
d'e-mail), spam de commandes (aggravé par l'absence de détection de conflit), spam de messages.
**Corrigé au chantier 1** :

| Route | Limite |
| --- | --- |
| Inscription (`routes/auth.php`) | `throttle:5,1` |
| Connexion (`routes/auth.php`) | `throttle:5,1` |
| Réservation | `throttle:10,1` |
| Dépôt d'avis | `throttle:10,1` |
| Enregistrement d'un paiement | `throttle:10,1` |
| Messagerie (client et prestataire) | `throttle:20,1` |
| Abonnements | `throttle:5,1` |

### 2.10 En-têtes de sécurité et configuration serveur — ✅ CORRIGÉ (chantier 1)

- Aucun en-tête `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options` ou
  `Referrer-Policy` n'était ajouté (pas de middleware de sécurité HTTP).
- Aucune politique CSP : les pages chargeaient des polices externes (bunny.net) sans restriction.
- `config/inertia.php` n'était pas publié : `inertia.ssr.enabled` valait `true` par défaut. Tant que
  `bootstrap/ssr/ssr.mjs` n'existait pas, le SSR n'était pas dispatché, donc rien ne cassait — mais le
  jour où un bundle SSR aurait été déposé sans serveur Node sur `127.0.0.1:13714`, **chaque requête
  Inertia aurait tenté un POST HTTP vers ce port**.
**Corrigé au chantier 1** : `app/Http/Middleware/SecurityHeaders.php` (groupe `web`) pose
`X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
`Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (geolocation, microphone,
camera et payment interdits) et une **politique CSP** (`default-src 'self'`, `base-uri 'self'`,
`object-src 'none'`, `frame-ancestors 'none'`, `form-action 'self'`, `style-src`/`font-src` limités
à bunny.net, `img-src` limité à `self`/data/blob/Unsplash). `Strict-Transport-Security` n'est posé que
sur une connexion TLS.
La CSP est construite **conditionnellement** : les navigateurs ignorent une directive en double (la
première gagne), il fallait donc composer les valeurs au lieu de les concaténer — en local,
`script-src` et `connect-src` autorisent le serveur de développement Vite.
`config/inertia.php` est publié **en complet** (le fichier de l'application remplace la config du
paquet) avec `ssr.enabled => false`.
⚠️ Reste à faire : `barryvdh/laravel-debugbar` est en `require-dev` : ses routes `_debugbar/*` sont
actives tant que les dépendances de développement sont installées. À exclure en production.

### 2.11 Déconnexion — l'historique du navigateur réaffiche le compte connecté — ✅ CORRIGÉ (26/11/2026)

La déconnexion invalidait bien la session côté serveur (`Auth::logout()`,
`session()->invalidate()`, `regenerateToken()`), mais la réponse renvoyée au navigateur était une
**redirection SPA** (`302`). Le client Inertia conserve la page quittée en mémoire dans
`window.history.state` (avec les props `auth.user`) et la restaure au « Précédent » **sans aucune
requête au serveur**, donc sans revérifier la session : le compte connecté réapparaissait à
l'écran.
**Corrigé le 26/11/2026** :

- la déconnexion renvoie une **réponse Inertia « location visit »** (`409` + `X-Inertia-Location`) :
  le client recharge la page en entier, ce qui détruit l'état d'historique ; le retour arrière
  suivant repasse par le serveur, qui redirige vers `/login` (les requêtes non-Inertia restent
  en redirection `302` classique) ;
- `SecurityHeaders` pose `Cache-Control: no-store, no-cache, must-revalidate, private` sur les
  réponses **authentifiées** : le document HTML du compte ne peut plus être conservé par le
  cache HTTP ni par le « bfcache » (les pages publiques ne sont pas concernées) ;
- `resources/js/app.js` recharge la page si un document authentifié est restauré depuis le
  « bfcache » (`pageshow` + `event.persisted`) ;
- la suppression du compte (`ProfileController::destroy()`) et le blocage d'un compte suspendu
  (`EnsureAccountIsActive`), qui invalident la session eux aussi, sont traités de la même façon.

## 3. Paiements — validation serveur insuffisante — ✅ CORRIGÉ (chantier 1)

`app/Http/Controllers/PaiementController.php:99-111` :

```php
'moyen_paiement' => $request->input('moyen_paiement', 'mobile_money'),
'statut'         => $request->input('statut', 'payé'),
'reference'      => $request->input('reference', 'KC-' . $commande->id),
```

- Le **statut** du paiement vient du navigateur : un client peut envoyer `statut=payé` sans payer.
  La spec §31 l'interdit explicitement (« ne jamais faire confiance uniquement aux données envoyées
  par le navigateur »).
- `reference` est également injectable, tout comme `moyen_paiement` (`virement`, `cash`, …).
- La commande est alors passée en `confirmee` (ligne 113) et le prestataire voit un revenu encaissé.
- **Réécriture d'un paiement existant** : `Paiement::updateOrCreate(['commande_id' => …])`
  (ligne 99) réécrit silencieusement montant, commission, statut et référence d'un paiement déjà
  enregistré — un second POST suffisait à modifier l'historique financier. Aucune transaction, aucun
  verrou.
- **Écrasement du statut de la commande** : la ligne 113 faisait `$commande->update(['statut' => 'confirmee'])`
  sans vérifier la transition → **une commande annulée par le prestataire pouvait repasser « confirmée »**
  parce qu'un paiement a été enregistré.
- Le contrôle d'accès de la ligne 92 autorisait explicitement le **prestataire** à écrire le paiement de
  sa propre commande. La route étant placée sous `role:client`, il ne pouvait pas l'atteindre, mais le
  contrôle était faux : il contredit le modèle « paiement au salon » de la spec §19, où le
  prestataire encaisse mais ne *constate* pas l'état « payé » de la plateforme.

**Corrigé au chantier 1** :

- le contrôleur n'accepte plus que `moyen_paiement`, validé contre la whitelist
  `Paiement::MOYENS_PAIEMENT` ; le statut (`Paiement::STATUT_PAYE`), la `reference`
  (`KC-######-XXXXXXXX`) et les montants (commission calculée depuis le réglage global) sont produits
  par le serveur ;
- l'écriture est encadrée par une **transaction** et un **`lockForUpdate()`** sur la commande ;
- un paiement déjà enregistré **n'est jamais réécrit** (message d'erreur explicite à l'utilisateur) ;
- une commande annulée **n'est pas payable** (`Commande::peutEtrePayee()`) et son statut n'est pas
  écrasé ; les transitions autorisées sont formalisées dans `Commande::TRANSITIONS` ;
- l'accès est contrôlé par `PaiementPolicy::create()` (participant à la commande).

✅ **Corrigé au chantier 2** :

- la commission est **figée sur la commande** au moment de la réservation
  (`commandes.taux_commission`) : le paiement utilise ce taux, pas le réglage global courant. Si le
  Super Admin modifie le taux entre deux commandes, les paiements antérieurs ne sont plus
  réécrits ;
- `commandes.commission_plateforme` et `commandes.montant_total` sont **calculés par le serveur** à la
  réservation → plus de divergence entre la commande et le paiement ;
- **une commande ne peut porter qu'un seul paiement** : garantie par un **index unique** sur
  `paiements.commande_id` (au niveau du SGBD, en plus de la vérification applicative).

✅ **Tranché le 12/12/2026** : l'autorisation au prestataire d'écrire le paiement de sa propre
commande est **ouverte, mais par un chemin dédié et encadré** — voir § 3 ter. Le point d'entrée
`PaiementController::store()` reste réservé au client ; le professionnel passe par
`PaiementController::storePrestataire()`, qui recalcule tout côté serveur et applique une politique
distincte (`PaiementPolicy::encaisser()`).

### 3 bis. Collecteur de la plateforme — montants imposés par le client — ✅ CORRIGÉ (vague C, 23/11/2026)

Le parcours « payer sur le numéro de la plateforme » (point 5 de la demande en six points) introduit
un second point d'entrée sur l'écriture d'un paiement. `CollecteurPaiementController::store()`
n'accepte que trois champs :

```php
'canal' => ['required', Rule::in(array_column($canaux, 'value'))],
'reference_transaction' => ['required', 'string', 'min:4', 'max:120'],
'confirmation' => ['accepted'],
```

Invariants garantis :

- **Le client ne saisit ni montant, ni commission, ni net, ni statut, ni référence interne** : la
  répartition est intégralement recalculée par le serveur à partir du **taux figé sur la commande**
  (`App\Support\CommissionPlateforme::repartition()`). Un `montant=1` ou un `commission=0` envoyés
  par le navigateur sont **ignorés** (test dédié).
- **Le statut** (`Paiement::STATUT_PAYE`), la **référence interne** (`KC-######-XXXXXXXX`) et la
  **référence de reversement** (`RV-######-XXXXXX`) sont générés par le serveur.
- **Le canal est validé contre la liste des canaux réellement configurés** : un canal dont le
  numéro de collecte n'est pas renseigné dans les réglages n'est **pas proposé** et n'est **pas
  accepté** (`Rule::in`). Sans aucun numéro configuré, le parcours est refusé.
- **Seul le client de la commande** peut la régler (`$commande->client_id === Auth::id()`, en plus
  du middleware `role:client`) : la commande d'un tiers renvoie un **403**, en lecture comme en
  écriture.
- **Écriture encadrée par une transaction et un `lockForUpdate()`** sur la commande : deux
  déclarations simultanées ne peuvent pas créer deux paiements (l'index unique sur
  `paiements.commande_id` reste la garantie de fond).
- **Une commande déjà payée n'est jamais réécrite** ; **une commande annulée n'est pas payable**
  (`Commande::peutEtrePayee()`) ; son statut n'est pas écrasé hors transition autorisée.
- **La référence de transaction opérateur est obligatoire** (4 à 120 caractères) : elle est
  conservée en base (`paiements.reference_transaction`) pour le rapprochement avec le relevé du
  compte collecteur. Elle ne porte aucune valeur de contrôle.
- **Le reversement est un ordre, pas un transfert** : le Super Admin doit **marquer** le virement
  « viré » lui-même. Un reversement déjà viré **n'est jamais réécrit**, et un reversement **sans
  numéro de destination** est refusé tant que l'administration ne l'a pas renseigné.
- **Les notifications ne font jamais échouer l'action métier** : un SMTP en panne est journalisé
  (`App\Support\Notificateur`), l'écriture du paiement reste valide.

⚠️ **Reste à trancher** : la **confirmation du transfert** repose sur la seule déclaration du
client. Les API marchandes MTN / Orange Money n'étant pas connectées, un client peut déclarer un
règlement qu'il n'a pas effectué : le Super Admin doit rapprocher la référence déclarée du relevé
du compte collecteur avant d'exécuter le virement.

## 3 ter. Encaissement au salon par le professionnel, promotions et relances — ✅ CORRIGÉ (12/12/2026)

La vague du 12/12/2026 ouvre trois nouveaux points d'entrée. Les trois respectent la même règle
de la spec §31 : **le navigateur propose, le serveur calcule**.

### Encaissement au salon par le professionnel

`POST /prestataire/commandes/{commande}/paiement` (`PaiementController::storePrestataire()`) :

- **Le seul champ accepté** est `moyen_paiement`, validé contre la liste blanche serveur
  (`Paiement::MOYENS_PAIEMENT`). Ni le montant, ni la commission, ni le net, ni le statut, ni la
  référence, ni le canal ne sont acceptés du navigateur : ils sont produits par le serveur.
- **Le canal est forcé à `direct`** : l'argent n'a jamais transité par la plateforme, donc
  **aucune commission n'est prélevée** (spec §19, Modèle A).
- **L'accès** est contrôlé par `PaiementPolicy::encaisser()` : seul le professionnel concerné peut
  encaisser, et seulement si la commande est **encore payable**. Un autre professionnel, un client,
  ou un visiteur reçoit un **403**.
- **Transaction et `lockForUpdate()`** sur la commande : deux encaissements simultanés ne peuvent
  pas créer deux paiements (l'index unique sur `paiements.commande_id` reste la garantie de fond).
- Une commande déjà payée n'est **jamais réécrite** ; une commande annulée n'est pas payable ; son
  statut n'est écrasé que s'il s'agit d'une transition autorisée.
- La route est **limitée en débit** (`throttle:10,1`).

### Promotions

- Le client n'envoie qu'un `promotion_id` ou un `promotion_code`. Il **n'envoie jamais** de
  remise, de montant total ou de montant de commande : `App\Support\PromotionApplicabilite`
  réévalue **toutes** les règles côté serveur (activité, prestation, période, nouveau client,
  anniversaire, heures creuses, plafonds) et `App\Support\ReservationBooking` recalcule la remise,
  plafonnée au prix de la prestation. Un `remise=4500` et un `montant_total=0` envoyés par le
  navigateur sont **ignorés** (test dédié).
- Une promotion **d'un autre professionnel** est refusée, de même qu'une promotion **inactive**.
- Les plafonds global et par client sont vérifiés contre les **usages réels** (`promotion_usages`).
- Le code de promotion est **unique par professionnel** (index unique en base) : la recherche est
  insensible à la casse, mais un code ne peut pas être deviné pour un autre salon.
- Un professionnel ne peut ni lire, ni modifier, ni supprimer la promotion d'un autre : le contrôle
  est fait sur la relation de propriété côté serveur.

### Relances de rendez-vous

- Le professionnel ne peut relancer que **sa** réservation (`$user->commandesPrestataire()`).
- Seules les réservations **encore ouvertes** et **à venir** sont relançables ; une prestation
  honorée, refusée ou annulée renvoie un **409**.
- **Un seul rappel par commande et par jour**, garanti côté serveur
  (`Relance::whereDate('created_at', today())`) — le bouton n'est qu'un reflet de cette règle.
- Le **message libre** est borné à 300 caractères ; la date, la prestation, le prix et le salon
  viennent de la réservation, jamais du navigateur.
- La route est **limitée en débit** (`throttle:20,1`).

### Actions d'abonnement

- Les formules proposées viennent de `config('abonnements.plans')` : le navigateur ne peut pas
  proposer un prix, et le montant est **recalculé par le serveur** au changement de formule.
- Le nombre de mois d'une prolongation est validé côté serveur (entier, 1 à 24).
- Seuls un abonnement **actif** ou **échu** peuvent être modifiés ; une demande **en attente** passe
  par la validation ou le refus.

## 3 bis. Réservation — conflits et autorisations — ✅ CORRIGÉ (chantier 2)

- **Double réservation** : deux clients pouvaient prendre le même créneau (aucune transaction, aucun
  verrou, planning jamais lu). **Corrigé** : `App\Support\ReservationBooking` vérifie le jour ouvert
  et la capacité de la journée, écrit en transaction et **verrouille la fiche du professionnel**
  (`lockForUpdate()` sur `users`) — un verrou sur la commande à créer n'aurait rien sérialisé.
- **Annulation / reprogrammation par le client** : ces actions n'existaient pas ; ajoutées le
  18/11/2026 avec deux routes **client** (`commandes.annuler`, `commandes.reprogrammer`) autorisées par
  `CommandePolicy::cancel()` / `::reschedule()`. La Policy vérifie **deux** conditions : la commande
  appartient bien au client, et elle n'est ni terminée, ni annulée, ni refusée. Un client ne peut donc
  pas annuler la commande d'autrui (403) ni annuler une prestation déjà réalisée (403). La
  reprogrammation applique les **mêmes** règles de planning que la création.
- **Cycle de vie** : `Commande::TRANSITIONS` formalise les transitions ; une transition non autorisée
  répond **409** (conflit d'état), pas 403.

## 4. Injection SQL

Aucun SQL brut ni `DB::raw` dans `app/`. Les requêtes passent par Eloquent et le query builder
avec paramètres liés. ✅

## 5. CSRF

Le middleware `VerifyCsrfToken` de Laravel est actif (groupe `web` par défaut). Les requêtes Inertia
passent par `axios` avec le jeton XSRF. ✅

✅ **Corrigé le 17/11/2026** — les deux formulaires HTML natifs qui contournaient Inertia et
n'envoyaient pas de jeton valide ont été supprimés :

- `resources/js/Pages/Client/Avis.vue` → soumission via `useForm()` / `router.post()`
- `resources/js/Pages/Client/Notifications.vue` → idem

Les deux lisaient `$page.props.csrf`, propriété **jamais partagée** par
`app/Http/Middleware/HandleInertiaRequests.php` (qui ne partage que `auth` et `flash`) →
le champ `_token` était vide → **réponse 419 Token Mismatch**. Les deux fonctionnalités
(« Publier l'avis », « Marquer comme lu ») étaient cassées.

À vérifier en production : `SESSION_SECURE_COOKIE=true` + HTTPS.

✅ **22/12/2026** — une seule route est exclue de la vérification CSRF :
`POST /paiements/mobile-money/notification`. Elle reçoit les confirmations envoyées par le
serveur du fournisseur Mobile Money, qui n'a pas de session. Elle est protégée autrement :

- elle répond **404** tant que le paiement automatique n'est pas activé ;
- la **signature** de chaque confirmation est vérifiée par la passerelle ; une confirmation non
  authentique est refusée (**403**) ;
- le **montant reçu** doit être égal au prix enregistré, sinon rien n'est activé et l'écart est
  journalisé ;
- le traitement est **idempotent** (paiement relu sous verrou) : une confirmation reçue deux fois
  n'active l'abonnement qu'une fois ;
- débit limité à 60 requêtes par minute.

### 5 bis. Messagerie et appels (02/01/2027)

- Toute opération passe par `MessagePolicy` (participants de la réservation) ; modification
  réservée à l'auteur et limitée dans le temps ; appels : seuls les deux participants agissent
  sur l'appel et sa signalisation.
- Fichiers : type réel (`mimetypes`, finfo) **et** extension contrôlés, taille limitée, image
  relue par `getimagesize`, nom aléatoire et extension déduite du contenu, disque privé,
  servis avec `X-Content-Type-Options: nosniff` aux seuls participants (403 sinon).
- Canaux temps réel privés, autorisés côté serveur (`routes/channels.php`), site et API.
- API Android : jetons Sanctum révocables, limitation de débit sur la connexion, l'envoi, la
  modification et les appels ; compte actif et e-mail vérifié exigés.
- `Permissions-Policy` : le micro passe de `()` à `(self)` (le site lui-même seulement), la CSP
  ajoute `media-src 'self' blob:` et le seul serveur Reverb configuré dans `connect-src`.
- `TrimStrings` ne s'applique pas aux champs `donnees.sdp` et `donnees.candidate` de la
  signalisation WebRTC (un retour à la ligne final y est obligatoire).
- Notification du navigateur sans le contenu du message.

## 6. XSS

- Inertia sérialise les props en JSON avec échappement ; Blade échappe par défaut (`{{ }}`).
- ✅ **Corrigé le 17/11/2026** — les deux usages de `v-html` (`Client/Rechercher.vue`,
  `SuperAdmin/Utilisateurs.vue`) ont été supprimés et remplacés par un rendu texte. Vérification :
  **0 occurrence** de `v-html` dans `resources/js`.
- Les commentaires d'avis et la bio sont stockés en clair et restitués en JSON : à afficher sans
  `v-html` (ce qui est le cas).

## 7. Téléversements de fichiers

`app/Http/Controllers/PrestataireProfileController.php:65-101` :

- Validation `image`, `mimes:jpg,jpeg,png,webp`, `max:5120` (5 Mo) — ✅ correct.
- Stockage sur le disque `public` via `store()` → nom de fichier généré par Laravel (pas de nom
  d'origine) ✅.
- ✅ **Corrigé au chantier 1 — le type MIME réel est vérifié** : `verifierImages()` contrôle à la fois
  le MIME déclaré et la **signature réelle** du fichier (`getimagesize()`), et refuse tout fichier
  qui n'est pas une image JPEG, PNG ou WebP. `getMimeType()` seul ne suffisait pas : il renvoie le
  type *déclaré*, pas le contenu réel.
- ⚠️ La suppression des fichiers est faite après coup (`deleteStoredPhoto`) — un échec d'écriture
  laisse des fichiers orphelins.
- ⚠️ Le dossier servi est `storage/app/public` exposé publiquement : les photos de salon sont
  publiques, ce qui est cohérent avec une vitrine, mais il n'y a pas de vérification que le fichier
  appartient bien au prestataire connecté lors de la suppression (le chemin vient du profil, donc
  maîtrisé).
- ⚠️ Pas de ré-encodage des images (redimensionnement, retrait des métadonnées EXIF) : un fichier
  volumineux ou porteur de métadonnées est stocké tel quel. **Chantier 4.**

## 8. Protection des informations confidentielles

- `.env` est bien ignoré par Git (`.gitignore` ligne `.env`). ✅
- ⚠️ `.env` en local utilise MySQL `root` avec un mot de passe vide (défaut XAMPP). Acceptable en
  développement, **interdit en production**.
- ⚠️ `config/database.php` code en dur le fallback `root` / mot de passe vide.
- `APP_DEBUG=true` dans `.env` local → ne jamais activer en production (fuite de stack traces,
  variables d'environnement).
- `User::$hidden` contient `password` et `remember_token`. ✅
- Modèles `Commande`, `Service`, `PrestataireProfile` et `Setting` reconstitués au chantier 0 :
  aucun n'expose de donnée sensible en sérialisation (les relations exposent les utilisateurs
  concernés, dont `password` et `remember_token` restent masqués au niveau `User`).
- ✅ **Corrigé le 20/11/2026** — **variables d'environnement non injectées dans l'environnement du
  processus** : `bootstrap/app.php` appelle `Env::disablePutenv()`. Sous Apache XAMPP
  (`mpm_winnt`, 150 threads dans un seul processus), le bloc d'environnement est **partagé** entre
  les threads ; `putenv` y écrivait les variables de `.env` et `phpdotenv` ne réécrit jamais une
  variable déjà définie. Résultat observé : `APP_KEY` **absente par intermittence** → **HTTP 500**
  pour des utilisateurs réels. Les variables restent dans `$_ENV` / `$_SERVER`, seul endroit où
  Laravel les lit. Vérification : 100 requêtes concurrentes → **100 × 200** (avant : 97 × 200 /
  3 × 500).
- ✅ **21/11/2026 (chantier 4, vague 1b)** — **comptes d'employés** : le compte de connexion d'un
  employé est créé **par le professionnel**, qui fixe lui-même le mot de passe initial. L'application
  **n'affiche, ne journalise et ne génère aucun mot de passe** ; aucun secret n'est exposé dans les
  props Inertia. L'adresse e-mail du compte est **privée** : elle n'apparaît que dans l'espace
  professionnel du salon concerné, jamais sur une page publique.
- ✅ **21/11/2026 (chantier 4, vague 1b)** — **isolation des espaces** : une fiche d'employé n'est
  accessible qu'au salon qui l'emploie (`findOrFail` sur les employés du prestataire connecté →
  **404** sur une fiche étrangère) ; un client est **403** sur l'espace employé ; un employé ne
  voit et ne modifie que les réservations qui lui sont **confiées** (vérification de
  `employee_id` + de l'assignation du compte). Le rôle `employe` est **fail-closed** comme les
  autres (`User::ROLES`), et la contrainte `chk_users_role` aligne le SGBD sur la liste des rôles.
- ✅ **23/11/2026 — préférence de thème** : la préférence clair / sombre est stockée dans
  `localStorage` sous la clé `kc-theme`. Elle ne contient **aucune donnée sensible** (un seul mot :
  `light` ou `dark`), n'est **pas transmise au serveur** et n'est **pas rattachée au compte
  utilisateur** : elle est propre à l'appareil et au navigateur. Le script de restauration de
  `resources/views/app.blade.php` est encadré par un `try/catch` : si le stockage est indisponible
  (navigation privée, quota atteint), le thème clair reste la valeur par défaut sans erreur.

## 9. Gestion des erreurs et journalisation — ✅ CORRIGÉ (chantier 1)

- `LOG_CHANNEL=stack`, `LOG_LEVEL=debug`.
- `bootstrap/app.php` ne configurait **aucun** gestionnaire d'exception personnalisé : en production,
  les erreurs Laravel exposaient la page d'erreur standard. À durcir (page d'erreur custom, rapport
  d'exceptions sans trace complète).
- **Corrigé au chantier 1** : un gestionnaire d'exceptions personnalisé est configuré. Hors
  environnement `local`, une exception non gérée est **journalisée** (`Log::error`) puis servie sous
  forme de page générique sans trace d'exécution (`resources/views/errors/generic.blade.php`), ou en
  JSON si l'appelant attend du JSON. Les exceptions HTTP, de validation, d'authentification et
  d'autorisation sont laissées au traitement natif de Laravel (une 403 ne doit pas devenir une 500).
  En environnement `local`, le rendu par défaut de Laravel est conservé.
- Telescope est activé en local (`TELESCOPE_ENABLED` non défini → activé par défaut) : il enregistre
  les requêtes, les exceptions et les variables d'environnement. **À désactiver explicitement en
  production** (`TELESCOPE_ENABLED=false` est désormais documenté dans `.env.example`) — il est aussi
  accessible via `/telescope` si `TELESCOPE_ENABLED` est actif.

## 10. Performance et requêtes — ✅ CORRIGÉ (chantier 2)

- ✅ **Corrigé le 18/11/2026** — les listes de paiements (`PaiementController::clientIndex` /
  `prestataireIndex`), de commandes (`ClientDashboardController::commandes`) et d'avis
  (`ReviewController::index`) sont **paginées** (10 par page ; 5 pour les commandes évaluables).
- ✅ **Corrigé le 18/11/2026** — les **statistiques** du professionnel (encaissements, commissions)
  ne portent plus sur la page affichée mais sur l'ensemble des paiements (requêtes dédiées).
- ✅ **Corrigé le 18/11/2026** — les compteurs (rendez-vous à venir, abonnements actifs) ne sont plus
  calculés sur une collection tronquée.
- ✅ **Corrigé le 18/11/2026** — **20 index** ont été ajoutés sur les colonnes réellement filtrées
  (rôles, planning du professionnel, historique du client, détection de conflits, listes de
  paiements et d'avis), dont l'**index unique** sur `paiements.commande_id`. Détail :
  `docs/DATABASE.md` §3.
- ✅ **Corrigé le 18/11/2026** — les **contraintes `CHECK`** garantissent qu'aucun statut hors
  nomenclature n'entre en base. Détail : `docs/DATABASE.md` §4.

## 11. Points à traiter en priorité

| # | Point | Gravité | Fichier | État |
| --- | --- | --- | --- | --- |
| 1 | Modèles/migrations vides → application non fonctionnelle | **Bloquant** | `app/Models/*`, `database/migrations/*` | ✅ **corrigé (chantier 0)** |
| 2 | Statut de paiement piloté par le navigateur | **Critique** | `PaiementController.php` | ✅ **corrigé (chantier 1)** |
| 3 | `role` absent du `$fillable` → rôles non attribués | **Critique** | `app/Models/User.php` | ✅ **corrigé (chantier 0)** |
| 4 | `PrestataireProfile` jamais créé à l'inscription (conséquence du #3) | **Critique** | `RegisteredUserController.php` | ✅ **corrigé (chantier 0)** |
| 5 | Vérification d'email inopérante (`MustVerifyEmail` commenté) | **Critique** | `app/Models/User.php` | ✅ **corrigé (chantier 0)** |
| 6 | Middleware `role` fail-open (`?? 'client'`) | Élevée | `RoleMiddleware.php` | ✅ **corrigé (chantier 1)** |
| 7 | Paiement existant réécrit silencieusement + statut de commande annulée écrasée en `confirmee` | Élevée | `PaiementController.php` | ✅ **corrigé (chantier 1)** |
| 8 | `frais_deplacement` sans plafond → débordement numérique | Élevée | `ClientDashboardController.php` | ✅ **corrigé (chantier 1)** |
| 9 | Pas de `Policy` → contrôles d'accès non systématiques (les contrôles existants sont corrects) | Élevée | `app/Policies/` | ✅ **corrigé (chantier 1)** — 4 Policies créées |
| 10 | Aucun `throttle` sur inscription / réservation / messagerie / paiement / avis | Élevée | `routes/web.php`, `routes/auth.php` | ✅ **corrigé (chantier 1)** |
| 11 | `EnsureAccountIsActive` : 1 requête introspection du schéma par requête HTTP | Moyenne | `EnsureAccountIsActive.php` | ✅ **corrigé (chantier 1)** |
| 12 | Listes non paginées (paiements, commandes, avis, notifications) | Moyenne | `PaiementController.php` | ✅ **corrigé (chantier 2)** — pagination 10/page (5/page pour les commandes évaluables) |
| 13 | `SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE` absent, `APP_DEBUG=true` | Moyenne | `config/session.php`, `.env` | ✅ **corrigé (chantier 1)** — à passer à `true` dans l'environnement de production |
| 14 | Telescope actif par défaut ; debugbar exposé si `require-dev` installé | Moyenne | `.env` / `config/telescope.php` | partiellement corrigé — `TELESCOPE_ENABLED=false` documenté ; debugbar reste à exclure en production |
| 15 | `config/inertia.php` non publié → `ssr.enabled=true` par défaut | Moyenne | `config/inertia.php` | ✅ **corrigé (chantier 1)** |
| 16 | Absence d'en-têtes de sécurité HTTP et de CSP | Moyenne | `app/Http/Middleware/SecurityHeaders.php` | ✅ **corrigé (chantier 1)** |
| 17 | Type MIME des images non vérifié (pas de ré-encodeur) | Moyenne | `PrestataireProfileController.php` | ✅ **corrigé (chantier 1)** pour le type réel — reste le ré-encodage (chantier 4) |
| 18 | Rôles/statuts sans contrainte en base | Faible | migrations | ✅ **corrigé (chantier 2)** — 4 contraintes `CHECK` (`users.role`, `commandes.statut`, `paiements.statut`, `abonnements.statut`) |
| 19 | `engine => null` sur MySQL (FK ignorées si MyISAM) | Faible | `config/database.php` | ✅ **corrigé (chantier 1)** — `InnoDB` forcé |
| 20 | Double réservation possible sur le même créneau (aucun verrou, planning ignoré) | **Élevée** | `ClientDashboardController.php` | ✅ **corrigé (chantier 2)** — `ReservationBooking` (transaction + verrou + capacité de la journée) |
| 21 | Commission recalculée à chaque paiement depuis le taux global courant | Élevée | `PaiementController.php` | ✅ **corrigé (chantier 2)** — taux figé sur la commande |
| 22 | Un client peut annuler une prestation non terminée ou la commande d'autrui | Moyenne | `routes/web.php` | ✅ **corrigé (chantier 2)** — `CommandePolicy::cancel()` / `::reschedule()` |
| 23 | Quotas des offres d'abonnement non appliqués | Moyenne | `PrestataireDashboardController.php` | ✅ **corrigé (chantier 2)** — `PlanLimites` (offre gratuite : 5 prestations) |
| 24 | Abonnements échus restant `actif` en base | Moyenne | `app/Console/Commands/ExpireAbonnements.php` | ✅ **corrigé (chantier 2)** — tâche planifiée quotidienne + filtre à la lecture |
| 25 | Déconnexion : le bouton « Précédent » du navigateur réaffiche le compte connecté | Moyenne | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` | ✅ **corrigé (26/11/2026)** — rechargement complet imposé + `no-store` sur les réponses authentifiées |
| 26 | Remise de promotion et montants de commande acceptables depuis le navigateur | **Critique** | `ReservationBooking.php`, `PromotionApplicabilite.php` | ✅ **prévenu dès la conception (12/12/2026)** — la remise est **recalculée côté serveur**, plafonnée au prix de la prestation ; le navigateur n'envoie qu'un `promotion_id` ou un `promotion_code` |
| 27 | Promotion d'un autre professionnel applicable par forge de l'identifiant | Élevée | `PrestatairePromotionController.php` | ✅ **prévenu dès la conception (12/12/2026)** — la promotion est re-scopée au professionnel de la commande avant toute évaluation |
| 28 | Encaissement par le professionnel sans contrôle d'accès ni verrou | Élevée | `PaiementController.php` | ✅ **prévenu dès la conception (12/12/2026)** — `PaiementPolicy::encaisser()` + transaction + `lockForUpdate()` + canal forcé à `direct` |
| 29 | Relance possible sur une prestation honorée ou déjà relancée | Moyenne | `PrestataireRelanceController.php` | ✅ **prévenu dès la conception (12/12/2026)** — seuls les rendez-vous **encore ouverts et à venir** sont relançables, **un rappel par commande et par jour** |
| 30 | Changement de formule d'abonnement avec un prix imposé par le navigateur | Élevée | `SuperAdminAbonnementController.php` | ✅ **prévenu dès la conception (12/12/2026)** — formules issues de `config('abonnements.plans')`, montant recalculé par le serveur, période bornée (1 à 24 mois) |
