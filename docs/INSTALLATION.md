# Installation & déploiement — KARIM-CUT

## 1. Prérequis

| Outil | Version requise | Version vérifiée (16/11/2026) |
| --- | --- | --- |
| PHP | ≥ 8.2 (extensions : `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`) | 8.2.12 (ZTS, `C:\xampp\php`) |
| Composer | ≥ 2.x | 2.10.3 |
| Node.js | ≥ 20 | 22.21.0 |
| npm | ≥ 10 | 10.9.4 |
| MySQL / MariaDB | ≥ 8.0 / 10.4 | MariaDB 10.4.32 (XAMPP) |
| XAMPP | ≥ 8.x | installé (PHP + MariaDB) |

> ⚠️ PHP 8.2 est le minimum du projet (`composer.json` → `php: ^8.2`). Laravel 12 accepte PHP 8.2+.

## 2. Installation locale (Windows + XAMPP)

### 2.1 Démarrer XAMPP

Lancer **Apache** et **MySQL** depuis le panneau XAMPP. Le port MySQL par défaut est `3306`.

### 2.2 Variables d'environnement

Copier `.env.example` vers `.env`, puis adapter :

```dotenv
APP_NAME="KARIM CUT"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_LOCALE=fr
APP_TIMEZONE=Africa/Douala
APP_CURRENCY=XAF
APP_CURRENCY_SYMBOL=FCFA

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=karim_cut_db
DB_USERNAME=root
DB_PASSWORD=
```

> ⚠️ `.env.example` propose `DB_CONNECTION=sqlite` alors que l'environnement de développement réel
> utilise MySQL/XAMPP. **Aligner `.env.example` sur MySQL** (ou documenter les deux cas).
> Les identifiants `root` / mot de passe vide sont les valeurs par défaut de XAMPP : développement uniquement.

Créer la base :

```sql
CREATE DATABASE karim_cut_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2.3 Dépendances

```bash
composer install
npm install
```

### 2.4 Clé d'application et stockage

```bash
php artisan key:generate
php artisan storage:link     # indispensable : les photos de salon sont servies depuis /storage
```

### 2.5 Base de données

```bash
php artisan migrate
php artisan db:seed          # à vérifier : le seeder actuel ne crée qu'un seul utilisateur « client »
```

> ⚠️ **État actuel (16/11/2026)** : les migrations `160000`, `160100`, `160200`, `160300`, `160400`
> sont **vides**. `php artisan migrate` échoue et `migrate:fresh` **détruirait** le schéma existant.
> Ne pas lancer ces commandes tant que le chantier de restauration des migrations n'est pas terminé.
> Voir `docs/PROGRESS.md`.

### 2.6 Front

```bash
npm run dev      # Vite, rechargement à chaud
npm run build    # build de production → public/build
```

### 2.7 Lancer l'application

```bash
php artisan serve          # http://127.0.0.1:8000

# ou via Apache : pointer le DocumentRoot sur le dossier public/

```

Pour le développement complet (serveur + file d'attente + logs + Vite) :

```bash
composer dev
```

### 2.8 Collecteur de paiements de la plateforme (optionnel)

Le parcours « payer sur le numéro de la plateforme » (point 5 de la demande Super Admin) n'est
**actif que si un numéro de collecte est configuré**. Aucun numéro n'est livré par défaut, et
aucune migration n'est nécessaire : les réglages vivent dans la table `settings` (clé / valeur).

Réglages à renseigner dans `/super-admin/reglages` (Super Admin) :

| Clé `settings.key` | Rôle |
| --- | --- |
| `numero_orange_money` | numéro Orange Money de la plateforme (collecteur) |
| `numero_mtn_momo` | numéro MTN MoMo de la plateforme (collecteur) |
| `commission_plateforme` | taux de commission en pourcentage (utilisé si la commande n'en fige pas) |

Les clés sont définies par `App\Support\ReglagesPlateforme` et modifiables depuis
`/super-admin/reglages`.

Tant qu'aucun numéro n'est renseigné, un canal n'est pas proposé au client et la tentative de
paiement via le collecteur est refusée avec un message explicite.

Pour vérifier la configuration sans l'afficher dans un canal public :

```bash
php artisan tinker --execute="echo count(App\Support\CollecteurPlateforme::canaux()) . ' canal(s) collecte(s) configure(s)';"
```

⚠️ Le reversement vers le professionnel est **préparé automatiquement** mais **exécuté
manuellement** par le Super Admin depuis `/super-admin/reversements` : les API marchandes
MTN / Orange Money ne sont pas connectées. Voir `docs/FEATURES.md` §20.

### 2.8 bis Envoi des e-mails (vérification d'adresse, notifications)

Par défaut, `MAIL_MAILER=log` : **aucun e-mail ne part**, chaque message est écrit dans
`storage/logs/laravel.log`. C'est pourquoi l'e-mail de vérification n'arrive pas. En
développement, la page « Vérifiez votre adresse » l'indique par un encadré.

Pour recevoir réellement les e-mails, renseigner un serveur SMTP dans `.env` (exemple avec un
compte Gmail et un **mot de passe d'application**, jamais le mot de passe du compte) :

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=adresse@gmail.com
MAIL_PASSWORD=mot-de-passe-d-application
MAIL_FROM_ADDRESS=adresse@gmail.com
MAIL_FROM_NAME="KARIM CUT"
```

Autres services possibles : Brevo, Mailgun, Amazon SES, ou l'hébergeur du domaine. Pour tester
sans envoyer de vrais e-mails, Mailpit (`MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`) intercepte les
messages dans une interface web locale.

Le mot de passe d'application Gmail (16 lettres) s'affiche en quatre groupes : le coller **sans
les espaces**, sinon `.env` devient illisible et l'application s'arrête. Il n'est proposé que si la
validation en deux étapes est activée avec une autre méthode qu'une clé d'accès seule.

Puis vider le cache de configuration et tester l'envoi :

```bash
php artisan config:clear
php artisan karimcut:tester-email votre-adresse@exemple.com
```

La commande affiche le mode d'envoi et le serveur utilisés (jamais l'identifiant ni le mot de
passe) et l'erreur exacte en cas d'échec. Le lien de vérification est valable 60 minutes
(`config/auth.php`, `verification.expire`) ; il se renvoie depuis la page de vérification.

### 2.10 Messagerie en temps réel et appels audio

1. Dépendances (déjà dans `composer.json` et `package.json`) : `laravel/reverb`,
   `laravel-echo`, `pusher-js`. Après un `git pull` : `composer install` et `npm install`.
2. Migrations : `php artisan migrate` (messagerie, appels, jetons de l'API).
3. `.env` : `BROADCAST_CONNECTION=reverb` et les variables `REVERB_*` / `VITE_REVERB_*` (voir
   `.env.example` ; `REVERB_APP_KEY` et `REVERB_APP_SECRET` sont des chaînes aléatoires). Après
   toute modification des `VITE_*`, recompiler : `npm run build`.
4. Lancer, en plus de `npm run dev` : le serveur temps réel `php artisan reverb:start` et le
   planificateur `php artisan schedule:work` (nettoyage des appels abandonnés, expiration des
   abonnements). En production : un service (Supervisor) pour chacun.
5. Fichiers : `upload_max_filesize` et `post_max_size` de `php.ini` doivent dépasser la taille
   maximale d'une vidéo (30 Mo par défaut ; XAMPP : 40 Mo).
6. Micro (vocaux, appels) : les navigateurs ne l'autorisent qu'en **HTTPS** ou sur
   `localhost`/`127.0.0.1`. En production, servir le site et Reverb en HTTPS/WSS.
7. Appels sur réseaux mobiles : installer un serveur **TURN**, par exemple coturn sur un VPS
   (`apt install coturn`, activer `lt-cred-mech`, un utilisateur et un mot de passe, ports
   3478 UDP/TCP et 49152-65535 UDP ouverts), puis renseigner `WEBRTC_TURN_URLS`
   (`turn:turn.exemple.com:3478`), `WEBRTC_TURN_USERNAME`, `WEBRTC_TURN_CREDENTIAL`. Sans TURN,
   les appels fonctionnent sur un même réseau et sur la plupart des connexions fixes.
8. Diagnostic des appels : dans la console du navigateur,
   `localStorage.setItem('kc-debug-appel', '1')`, puis recharger la page.

### 2.9 Mode sombre / clair (aucune configuration)

Le thème clair / sombre est **livré et fonctionnel sans réglage** : ni migration, ni variable
d'environnement, ni clé de configuration à ajouter.

- La préférence est stockée dans le **navigateur** (`localStorage`, clé `kc-theme`) : elle n'est ni
  synchronisée entre appareils, ni rattachée au compte utilisateur. Effacer les données de site
  restaure le thème clair.
- Au premier affichage, l'application suit la **préférence du système**
  (`prefers-color-scheme`). La bascule est disponible dans la barre supérieure (espace connecté),
  dans l'en-tête public, sur l'écran de connexion et sur la page d'accueil.
- La restauration se fait **avant le premier rendu** : il n'y a pas de « flash » clair en thème
  sombre. Si le stockage du navigateur est indisponible, le thème clair s'applique par défaut, sans
  erreur.

> Après une modification de `resources/css/app.css` ou de `tailwind.config.js`, relancer
> `npm run build` (ou `npm run dev`) : les variables CSS du thème sombre ne sont prises en compte
> qu'au build.

## 3. Tests

```bash
php artisan test                       # suite complète
php artisan test --filter=ReviewFlowTest
vendor/bin/pint --test                 # style de code (Laravel Pint)
```

- Les tests s'exécutent sur **SQLite `:memory:`** (`phpunit.xml`) et **ne touchent jamais** la base
  de développement.
- ✅ **État actuel** : **47 tests / 230 assertions verts** (12 s), après restauration des 5 migrations
  et des 4 modèles Eloquent qui étaient vides (chantier 0 du 16/11/2026, voir `docs/PROGRESS.md`).

## 4. Déploiement en production

1. `composer install --no-dev --optimize-autoloader`
2. `npm ci && npm run build`
3. `.env` de production :
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://…`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
   - `TELESCOPE_ENABLED=false` (Telescope ne doit pas être exposé)
   - identifiants MySQL dédiés (pas `root` sans mot de passe)
4. `php artisan migrate --force` — **après sauvegarde** et vérification au `--pretend`.
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. `php artisan storage:link`
7. Le répertoire `storage/` et `bootstrap/cache/` doivent être accessibles en écriture par le serveur web.
8. HTTPS obligatoire (Laravel trustworthy proxy si derrière un reverse proxy).

### Sauvegarde de la base (obligatoire avant toute migration)

```bash
mysqldump -u root -p karim_cut_db > karim_cut_db_AAAA-MM-JJ.sql
```

## 5. Diagnostic

| Symptôme | Cause probable | Vérification |
| --- | --- | --- |
| `Error: Class "App\Models\Commande" not found` | modèle vide | `Get-ChildItem app\Models -File \| ? Length -eq 0` |
| `Class "AddRoleAndContactFieldsToUsersTable" not found` | migration vide | idem sur `database\migrations` |
| 419 Token Mismatch | formulaire `<form>` natif sans `_token` | `resources/js/Pages/Client/Avis.vue` |
| Images 404 | lien de stockage manquant | `php artisan storage:link` |
| CSS sans styles | build CSS absent | `npm run build` |
| 403 sur `/dashboard` | `users.role` non renseigné | `SELECT role, COUNT(*) FROM users GROUP BY role;` |
