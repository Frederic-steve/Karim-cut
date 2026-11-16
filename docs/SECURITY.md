# Sécurité — KARIM-CUT

> Revue du 16/11/2026, complétée après le **chantier 0** (restauration de l'application).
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

### 2.2 Aucune `Policy` — contrôle d'accès par vérification ad hoc
Il n'existe **aucune** classe `Policy` dans `app/Policies/`. Les contrôles reposent sur des
`abort_unless(...)` manuels. **Ceux qui existent ont été relus un par un et sont corrects** :
- `MessagerieController::show` (ligne 67) et `store` (ligne 99) : l'utilisateur doit être le client
  ou le prestataire de la commande → pas d'IDOR.
- `ReviewController::store` (ligne 57) : `abort_unless($commande->client_id === $user->id, 403)`.
- `PaiementController::store` (ligne 92) : le demandeur doit être le client ou le prestataire.
- `PrestataireDashboardController` : passe par `$user->commandesPrestataire()->findOrFail(...)`,
  la relation portant le filtre → pas d'accès au commande d'un autre prestataire.

Le risque n'est donc pas un IDOR extant, mais **l'absence de garde-fou systémique** : chaque
nouvelle action doit être auditée à la main, et une omission passe inaperçue. La création de
`Policy` (CommandePolicy, PaiementPolicy, MessagePolicy, ReviewPolicy) est la réponse structurelle.
⚠️ Point relevé au passage : `ReviewController::index` propose de noter des commandes au statut
`confirmee` alors que la spec §15 n'autorise l'avis qu'après `terminee` ; et le vocabulaire de statuts
mélange français et anglais (`terminee` / `completed`, `payé` / `paye` / `paid`).

### 2.3 Rôle = chaîne libre
Aucune contrainte SQL (`CHECK`/`ENUM`) sur `users.role` : une valeur arbitraire est acceptée par la base.
De même pour `commandes.statut`, `paiements.statut`, `paiements.moyen_paiement`,
`prestataires_profiles.statut_validation`, `abonnements.offre`.

### 2.4 Le middleware `role` est « fail-open »
`app/Http/Middleware/RoleMiddleware.php:21` fait `Auth::user()->role ?? 'client'` : un compte dont le
rôle est `NULL` ou vide **passe** le contrôle `role:client`. Combiné au bug de mass-assignment
(§2.1), tout compte créé par l'inscription est traité comme un client. Un rôle absent ou inconnu
doit conduire à un 403, pas à un repli silencieux sur « client ».

### 2.5 La vérification d'email est inopérante — ✅ CORRIGÉ
`app/Models/User.php` : le contrat `MustVerifyEmail` était **commenté**, donc le middleware
`verified` appliqué aux groupes de routes (`routes/web.php:33`) **laissait passer tout utilisateur**
qui n'implémente pas ce contrat. La vérification d'email de la spec §17 n'était jamais appliquée,
alors que les routes de vérification existaient et que `ProfileController` testait déjà
`instanceof MustVerifyEmail`.
**Corrigé au chantier 0** : `User` implémente le contrat et utilise le trait `MustVerifyEmail`.
Les comptes existants sont déjà vérifiés (`email_verified_at` renseigné par la factory et le
seeder) ; les comptes créés par l'inscription devront désormais confirmer leur adresse.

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

### 2.7 `EnsureAccountIsActive` dépend du schéma
`app/Http/Middleware/EnsureAccountIsActive.php:15` teste `Schema::hasColumn('users', 'actif')` :
si la colonne n'existe pas (base mal migrée), **la suspension n'est jamais appliquée**.
Ce même `Schema::hasColumn` est appelé **à chaque requête HTTP** → une introspection du schéma MySQL
par requête, non mise en cache. À remplacer par une vérification mise en cache (ou une constante,
une fois la migration restaurée).

### 2.8 Session
`SESSION_ENCRYPT=false` et `SESSION_SECURE_COOKIE` non défini → à activer (`true`) derrière HTTPS en production.

### 2.9 Absence de limitation de débit (rate limiting)
Seuls la connexion (5 tentatives / minute / `email|ip`), la vérification d'email
(`throttle:6,1`) et la réinitialisation de mot de passe (60 s) sont limités.
**Sans `throttle`** : l'inscription, la réservation, la messagerie, le dépôt d'avis, l'enregistrement
d'un paiement et la souscription d'abonnement.
→ Créer des comptes en boucle (gonflement de la base, `users.email` unique contournable par changement
d'e-mail), spam de commandes (aggravé par l'absence de détection de conflit), spam de messages.
Recommandation : `throttle:5,1` sur l'inscription, `throttle:10,1` sur la réservation et le paiement,
`throttle:30,1` sur la messagerie.

### 2.10 En-têtes de sécurité et configuration serveur
- Aucun en-tête `Strict-Transport-Security`, `X-Frame-Options`, `X-Content-Type-Options` ou
  `Referrer-Policy` n'est ajouté (pas de middleware de sécurité HTTP).
- Aucune politique CSP : les pages chargent des polices externes (bunny.net) sans restriction.
- `config/inertia.php` n'est pas publié : `inertia.ssr.enabled` vaut `true` par défaut. Tant que
  `bootstrap/ssr/ssr.mjs` n'existe pas, le SSR n'est pas dispatché, donc rien ne casse — mais le jour
  où un bundle SSR est déposé sans serveur Node sur `127.0.0.1:13714`, **chaque requête Inertia
  tentera un POST HTTP vers ce port**. Publier `config/inertia.php` avec `ssr.enabled => false`.
- `barryvdh/laravel-debugbar` est en `require-dev` : ses routes `_debugbar/*` sont actives tant que
  les dépendances de développement sont installées. À exclure en production.

## 3. Paiements — validation serveur insuffisante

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
  enregistré — un second POST suffit à modifier l'historique financier. Aucune transaction, aucun
  verrou.
- **Écrasement du statut de la commande** : la ligne 113 fait `$commande->update(['statut' => 'confirmee'])`
  sans vérifier la transition → **une commande annulée par le prestataire peut repasser « confirmée »**
  parce qu'un paiement a été enregistré.
- Le contrôle d'accès de la ligne 92 autorise explicitement le **prestataire** à écrire le paiement de
  sa propre commande. La route étant placée sous `role:client`, il ne peut pas l'atteindre aujourd'hui,
  mais le contrôle est faux : il contredit le modèle « paiement au salon » de la spec §19, où le
  prestataire encaisse mais ne *constate* pas l'état « payé » de la plateforme.
- La commission est **recalculée à chaque paiement** depuis le réglage global courant : si le Super
  Admin modifie le taux entre deux commandes, les paiements antérieurs sont réécrits avec le nouveau
  taux. La commission doit être **figée sur la commande** au moment de la réservation.
- `commandes.commission_plateforme` est écrit en dur à `0` à la création
  (`ClientDashboardController.php:257`) → le montant de commission affiché sur la commande diverge de
  celui du paiement.

**Correctif attendu** : whitelist `statut` + `moyen_paiement` côté serveur, `reference` générée par le
serveur, statut « payé » positionné uniquement par un flux de paiement validé, refus de réécrire un
paiement existant, transaction + verrou, et vérification de la transition de statut de la commande
avant de la passer en `confirmee`.

## 4. Injection SQL

Aucun SQL brut ni `DB::raw` dans `app/`. Les requêtes passent par Eloquent et le query builder
avec paramètres liés. ✅

## 5. CSRF

Le middleware `VerifyCsrfToken` de Laravel est actif (groupe `web` par défaut). Les requêtes Inertia
passent par `axios` avec le jeton XSRF. ✅

⚠️ **Deux formulaires HTML natifs contournent Inertia et n'envoient pas de jeton valide** :
- `resources/js/Pages/Client/Avis.vue:35-36`
- `resources/js/Pages/Client/Notifications.vue:33-34`

Les deux lisent `$page.props.csrf`, propriété **jamais partagée** par
`app/Http/Middleware/HandleInertiaRequests.php:30-42` (qui ne partage que `auth` et `flash`) →
le champ `_token` est vide → **réponse 419 Token Mismatch**.
Ce n'est pas une faille (le CSRF protège correctement), mais deux fonctionnalités sont
**cassees** : « Publier l'avis » et « Marquer comme lu ». Correctif : passer par `useForm()` /
`router.post()`, ou partager `csrf` dans `HandleInertiaRequests`.

À vérifier en production : `SESSION_SECURE_COOKIE=true` + HTTPS.

## 6. XSS

- Inertia sérialise les props en JSON avec échappement ; Blade échappe par défaut (`{{ }}`).
- Deux usages de `v-html` existent : `Client/Rechercher.vue:79` et `SuperAdmin/Utilisateurs.vue:101`.
  Ils rendent les libellés de pagination fournis par Laravel → **non exploitables aujourd'hui**,
  mais c'est un point d'injection HTML non assaini : à remplacer par un rendu texte.
- Les commentaires d'avis et la bio sont stockés en clair et restitués en JSON : à afficher sans
  `v-html` (ce qui est déjà le cas).

## 7. Téléversements de fichiers

`app/Http/Controllers/PrestataireProfileController.php:65-101` :
- Validation `image`, `mimes:jpg,jpeg,png,webp`, `max:5120` (5 Mo) — ✅ correct.
- Stockage sur le disque `public` via `store()` → nom de fichier généré par Laravel (pas de nom
  d'origine) ✅.
- ⚠️ **Le type MIME réel n'est pas vérifié** (pas de `getimagesize`/`Image` inspection) : un fichier
  valide en apparence mais non-image pourrait être stocké.
- ⚠️ La suppression des fichiers est faite après coup (`deleteStoredPhoto`) — un échec d'écriture
  laisse des fichiers orphelins.
- ⚠️ Le dossier servi est `storage/app/public` exposé publiquement : les photos de salon sont
  publiques, ce qui est cohérent avec une vitrine, mais il n'y a pas de vérification que le fichier
  appartient bien au prestataire connecté lors de la suppression (le chemin vient du profil, donc
  maîtrisé).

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

## 9. Gestion des erreurs et journalisation

- `LOG_CHANNEL=stack`, `LOG_LEVEL=debug`.
- `bootstrap/app.php` ne configure **aucun** gestionnaire d'exception personnalisé : en production,
  les erreurs Laravel exposent la page d'erreur standard. À durcir (page d'erreur custom, rapport
  d'exceptions sans trace complète).
- Telescope est activé en local (`TELESCOPE_ENABLED` non défini → activé par défaut) : il enregistre
  les requêtes, les exceptions et les variables d'environnement. **À désactiver explicitement en
  production** (il est aussi accessible via `/telescope` si `TELESCOPE_ENABLED` est actif).

## 10. Performance et requêtes

- Pas de pagination sur les listes de paiements (`PaiementController::clientIndex` / `prestataireIndex`
  font `->get()` sur l'ensemble) → à paginer.
- `ReviewController::index` et `ClientDashboardController` font des `->get()` non paginés sur les
  commandes du client.
- Index manquants : voir `docs/DATABASE.md` §3.

## 11. Points à traiter en priorité

| # | Point | Gravité | Fichier | État |
|---|---|---|---|---|
| 1 | Modèles/migrations vides → application non fonctionnelle | **Bloquant** | `app/Models/*`, `database/migrations/*` | ✅ **corrigé (chantier 0)** |
| 2 | Statut de paiement piloté par le navigateur | **Critique** | `PaiementController.php:108` | à traiter |
| 3 | `role` absent du `$fillable` → rôles non attribués | **Critique** | `app/Models/User.php` | ✅ **corrigé (chantier 0)** |
| 4 | `PrestataireProfile` jamais créé à l'inscription (conséquence du #3) | **Critique** | `RegisteredUserController.php:53` | ✅ **corrigé (chantier 0)** |
| 5 | Vérification d'email inopérante (`MustVerifyEmail` commenté) | **Critique** | `app/Models/User.php` | ✅ **corrigé (chantier 0)** |
| 6 | Middleware `role` fail-open (`?? 'client'`) | Élevée | `RoleMiddleware.php:21` | à traiter |
| 7 | Paiement existant réécrit silencieusement + statut de commande annulée écrasée en `confirmee` | Élevée | `PaiementController.php:99,113` | à traiter |
| 8 | `frais_deplacement` sans plafond → débordement numérique | Élevée | `ClientDashboardController.php:233` | à traiter |
| 9 | Pas de `Policy` → contrôles d'accès non systématiques (les contrôles existants sont corrects) | Élevée | `app/Policies/` (absent) | à traiter |
| 10 | Aucun `throttle` sur inscription / réservation / messagerie / paiement / avis | Élevée | `routes/web.php`, `routes/auth.php` | à traiter |
| 11 | `EnsureAccountIsActive` : 1 requête introspection du schéma par requête HTTP | Moyenne | `EnsureAccountIsActive.php:15` | à traiter |
| 12 | Listes non paginées (paiements, commandes, avis, notifications) | Moyenne | `PaiementController.php:19` | à traiter |
| 13 | `SESSION_ENCRYPT=false`, `SESSION_SECURE_COOKIE` absent, `APP_DEBUG=true` | Moyenne | `.env` | à traiter |
| 14 | Telescope actif par défaut ; debugbar exposé si `require-dev` installé | Moyenne | `.env` / `config/telescope.php` | à traiter |
| 15 | `config/inertia.php` non publié → `ssr.enabled=true` par défaut | Moyenne | `config/inertia.php` (absent) | à traiter |
| 16 | Absence d'en-têtes de sécurité HTTP et de CSP | Moyenne | `bootstrap/app.php` | à traiter |
| 17 | Type MIME des images non vérifié (pas de ré-encodeur) | Moyenne | `PrestataireProfileController.php:65` | à traiter |
| 18 | Rôles/statuts sans contrainte en base | Faible | migrations | à traiter |
| 19 | `engine => null` sur MySQL (FK ignorées si MyISAM) | Faible | `config/database.php:61` | à traiter |
