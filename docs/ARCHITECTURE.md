# Architecture technique — KARIM-CUT

> État au 18/11/2026 (chantier 2 terminé). Ce document décrit l'architecture **réelle** du code,
> pas celle rêvée.
> Voir `docs/PROGRESS.md` pour l'avancement et `docs/DEVELOPMENT_PLAN.md` pour la suite.

## 1. Vue d'ensemble

```text
Navigateur (SPA Vue 3)
        │  Inertia 2 (JSON + props, pas d'API REST publique)
        ▼
Laravel 12 (routes/web.php)
        │
        ├─ Middleware : auth → verified → role:<rôle> → EnsureAccountIsActive
        │     + SecurityHeaders (groupe `web` : en-têtes HTTP + CSP)
        │
        ├─ Contrôleurs (app/Http/Controllers)
        │     ClientDashboardController, PrestataireDashboardController,
        │     PrestataireProfileController, PaiementController, ReviewController,
        │     MessagerieController, NotificationController, AbonnementController,
        │     AdminDashboardController, SuperAdminDashboardController,
        │     SuperAdminAbonnementController, SuperAdminUserController,
        │     SuperAdminCategorieController, ServiceVariantController
        │
        ├─ Policies (app/Policies) — discovered automatiquement par Laravel
        │     CommandePolicy, PaiementPolicy, MessagePolicy, ReviewPolicy
        │
        ├─ Support applicatif (app/Support) — règles métier hors des contrôleurs
        │     ReservationBooking, ReservationPlanning, PlanLimites,
        │     NotificationFeed, Libelle, NoteAvis, PrestataireFiche, CurrencyFormatter
        │
        ├─ Tâches planifiées (routes/console.php)
        │     karimcut:expire-abonnements — quotidien à 00 h 15
        │
        ├─ Modèles Eloquent (app/Models)
        │     User, Commande, Service, PrestataireProfile, Paiement, Review,
        │     Message, Disponibilite, Abonnement, Setting
        │
        └─ MySQL / MariaDB 10.4 (XAMPP) — base `karim_cut_db` (moteur InnoDB)
```

## 2. Stack technique (versions vérifiées le 16/11/2026)

| Composant | Version installée | Cible / commentaire |
| --- | --- | --- |
| PHP | 8.2.12 (ZTS, `C:\xampp\php`) | 8.2 minimum (`composer.json` : `php: ^8.2`) |
| Laravel | 12.69.3 | Patch 12.72.0 disponible |
| Inertia | `inertiajs/inertia-laravel` 2.0.28 | v3 dispo mais **majeure**, non recommandée sans migration |
| Inertia Vue | `@inertiajs/vue3` 2.3.28 | 3.x dispo (majeure) |
| Vue | 3.5.43 | — |
| Vite | 7.3.7 | 8.x dispo (majeure) |
| Tailwind CSS | **3.4.19** (via PostCSS) | 4.x dispo, **migration non triviale** (voir §6) |
| Node | v22.21.0 / npm 10.9.4 | — |
| Composer | 2.10.3 | — |
| PHPUnit | 11.5.56 | — |
| Pest | 3.8.7 (installé, **inerte** : la suite de tests est en **PHPUnit** — pas de `tests/Pest.php`, aucune extension Pest dans `phpunit.xml`) | — |

## 3. Organisation des espaces (rôles)

| Espace | Middleware | Routes | Contrôleur principal |
| --- | --- | --- | --- |
| Public | — | `/`, `/professionnels`, `/professionnels/{id}` | `ClientDashboardController` |
| Client | `auth`, `verified`, `role:client` | `/client/*` | `ClientDashboardController` |
| Prestataire | `auth`, `verified`, `role:prestataire` | `/prestataire/*` | `PrestataireDashboardController`, `PrestataireProfileController`, `EmployeController`, `ServiceVariantController` |
| Employé | `auth`, `role:employe` | `/employe/*` | `EmployeDashboardController` |
| Admin salon | `auth`, `verified`, `role:admin` | `/admin/*` | `AdminDashboardController` |
| Super Admin | `auth`, `verified`, `role:super_admin` | `/super-admin/*` | `SuperAdminDashboardController`, `SuperAdminProfessionnelController`, `SuperAdminPaiementController`, `SuperAdminReglageController`, `SuperAdminCategorieController` |

- La redirection après connexion est faite par la route `/dashboard` (`routes/web.php:34`), qui aiguille selon `Auth::user()->role`.
- Le rôle est stocké dans `users.role` (chaîne libre : `client`, `prestataire`, `employe`, `admin`, `super_admin`).
- Le middleware `role:<rôle>` est **fail-closed** : un rôle absent ou inconnu de `User::ROLES` est refusé (403).
- `EnsureAccountIsActive` déconnecte les comptes suspendus (`users.actif = 0`).
- `SecurityHeaders` (groupe `web`) ajoute les en-têtes de sécurité HTTP et la politique CSP.
- Les règles d'accès sont portées par les **Policies** (`app/Policies`), discoverables automatiquement
  par Laravel ; `Controller` utilise `AuthorizesRequests` et les contrôleurs délèguent via
  `$this->authorize(...)`.
- **Routes Super Admin** (`routes/web.php`, préfixe `/super-admin`, middleware
  `auth` + `role:super_admin`) : `dashboard`, `professionnels.index`, `professionnels.show`,
  `professionnels.validation`, `paiements`, `commission.update`, `reglages`, `reglages.update`,
  `abonnements`, `utilisateurs`.

## 4. Frontend

- Inertia 2 + Vue 3, pages dans `resources/js/Pages/**` (≈ 40 pages).
- Résolution des pages par glob (`resources/js/app.js`) : `resolvePageComponent('./Pages/${name}.vue', import.meta.glob('./Pages/**/*.vue'))`.
- Layouts : `PublicLayout`, `GuestLayout`, `AuthenticatedLayout`.
- Icônes : `lucide-vue-next` (source unique pour toute l'interface).
- Formatage monnaie centralisé : `resources/js/utils/currency.js` + `App\Support\CurrencyFormatter` (FCFA, 0 décimale, séparateur ` `). Les deux implémentations produisent un rendu **identique** (vérifié) ; `Intl.NumberFormat('fr-CM')` utilise l'espace fine insécable U+202F, elle est remplacée par une espace ordinaire côté client.
- Formatage des notes centralisé : `resources/js/utils/note.js` (`noteNumerique()`, `noteAffichee()`).
- Libellés de rôle centralisés : `resources/js/utils/role.js` (`roleLabel()`, `roleBadge()`, `roleHomeRoute()`).
- Notifications éphémères : `resources/js/utils/toaster.js` (`pushToast()`, `dismissToast()`).
- **Thème clair / sombre** : `resources/js/utils/theme.js` est la source unique de l'état et de la
  bascule (`theme`, `toggleTheme()`, `applyTheme()`, `initTheme()`, clé de stockage `kc-theme`).
  Le composant d'interface est `resources/js/Components/KcThemeToggle.vue` (variante `inverted`
  pour les surfaces toujours sombres). La préférence est **restaurée avant le premier rendu** par
  un script inline de `resources/views/app.blade.php`, et `resources/js/app.js` appelle
  `initTheme()` au démarrage. Les couleurs des composants ne sont pas écrites en dur : elles
  passent par des **jetons sémantiques** dont la valeur est un triplet RGB déclaré dans `:root`
  et dans `.dark` (`tailwind.config.js` en `darkMode: 'class'`). Détail : §4.1.1 et §6 point 18.
- **Internationalisation** : `resources/js/utils/i18n.js` (`t()`, `tc()`, `formatNumber()`,
  `formatDate()`, `formattingLocale()`) est la source unique de la traduction côté client ;
  `resources/js/utils/statut.js` (`statutLabel()`, `statutVariant()`) porte les statuts métier.
  Les deux lisent le dictionnaire partagé `translations`, injecté par `HandleInertiaRequests`.
  Détail : §4.1.2.
- Envoi des formulaires : `resources/js/utils/formulaire.js` (`soumettreFormulaire()`) — **source
  unique** des envois de l'espace prestataire. Contrainte PHP : un corps
  `multipart/form-data` n'est analysé que pour une requête `POST`. Le helper envoie donc un
  corps simple quand aucun fichier n'est sélectionné, et un `POST` avec le champ `_method`
  (method spoofing Laravel) quand un fichier l'est ; la méthode réelle est respectée par le
  serveur. Voir le point 13 de la section 6.
- Props partagées par `HandleInertiaRequests` : `auth.user`, `flash.success` / `flash.error`, `errors`
  (422) et **`notificationsSummary`** (`unread` + 5 dernières notifications réelles, table
  `notifications`). La prop est présente pour tous les rôles, y compris les visiteurs (à 0).
  La mise en forme et le tri sont délégués à `App\Support\NotificationFeed` (source unique, partagée
  avec la page « Centre de notifications »).
- Notifications (canal `database`) : `App\Notifications\KcNotification` est la classe de base
  (format normalisé `title` / `message` / `type` / `url` / `sent_at`) ; les notifications métier
  en héritent — `ReservationRequestedNotification` (→ professionnel),
  `ReservationStatusNotification` (→ client), `NewMessageNotification` (→ interlocuteur d'un
  message, dans les deux sens), `PaymentRecordedNotification` (→ professionnel),
  `NewReviewNotification`, `PrestataireValidationNotification` (→ professionnel, canal `mail`
  activé) et `NouveauProfessionnelNotification` (→ Super Admin, canal `mail` activé).
  La classe de base accepte un **second canal `mail` optionnel** (`$avecEmail`) : les
  notifications existantes restent sur le canal `database` seul.
- Build : `npm run dev` (Vite) / `npm run build` → `public/build`.
- Présentation d'une prestation : `resources/js/Components/KcCartePrestation.vue` — **source unique**
  de l'affichage d'une prestation (illustration, description, prix, lieu, durée). Elle est utilisée
  sur la fiche publique, l'aperçu privé du professionnel et la page d'accueil.
- Images téléversées : disque `public`, dossier `prestataires/{id}/prestations/{service_id}` pour les
  illustrations de prestation (`prestataires/{id}/couverture` et `prestataires/{id}/galerie` pour la
  vitrine du salon). La base ne stocke que le **chemin relatif** ; l'URL publique est calculée à
  l'affichage par `App\Support\ImageFichier::url()`.
- Les **12 composants Breeze** restés en anglais (`ApplicationLogo`, `Checkbox`, `DangerButton`,
  `Dropdown`, `DropdownLink`, `InputError`, `InputLabel`, `NavLink`, `PrimaryButton`,
  `ResponsiveNavLink`, `SecondaryButton`, `TextInput`) ont été **supprimés le 18/11/2026** : aucun
  n'était importé, le Design System v2 (`Kc*`) les remplace. Les 3 partials de
  `Pages/Profile/Partials/` sont **conservés** (importés par `Profile/Edit.vue` et
  `DeleteUserForm.vue`). `Components/Modal.vue` a été **supprimé le 25/11/2026** : il n'était
  importé nulle part et `KcModal` le remplace dans tous les usages (build Vite revérifié).

### 4.1 Design System KARIM-CUT (v3, décembre 2026)

> Référence complète : `DESIGN_SYSTEM_KARIM_CUT.md` à la racine du dépôt.

L'interface est bâtie sur un **Design System** explicite plutôt que sur des styles page par page.
Le socle est dans `tailwind.config.js` (tokens) + `resources/js/Components/Kc*.vue` (composants) ;
`resources/css/app.css` porte les utilitaires transverses.

**Tokens Tailwind** (`theme.extend`) :

| Famille | Tokens |
| --- | --- |
| Couleurs | Palette `kc-*` adossée aux variables `--kc-*` (fonds, textes, bordures, or, états) ; aucune couleur littérale de marque |
| Typographie | `font-display` (Fraunces, titres), `font-sans` (Inter, interface), `text-2xs` ; les deux polices sont servies depuis `public/fonts/` |
| Ombres | `shadow-xs`, `shadow-card`, `shadow-raised`, `shadow-floating`, `shadow-premium` |
| Rayons | `rounded-lg` (standard), `rounded-2xl`, `rounded-4xl` (mise en avant) |
| Transitions | `duration-fast` (120 ms), `duration-base` (180 ms), `duration-slow` (280 ms), `ease-brand`, `ease-out` |
| Z-index | `z-nav` (30), `z-dropdown` (50), `z-modal` (60), `z-toast` (70) |
| Animations | `animate-fade-in`, `animate-fade-up`, `animate-fade-in-down`, `animate-scale-in`, `animate-slide-in-left` |

**Utilitaires CSS** (`resources/css/app.css`) : `.kc-link`, `.kc-eyebrow`, `.kc-label`,
`.kc-control`, `.kc-icon-button`, `.kc-popover`, `.kc-comb`, `.kc-skeleton`, `.kc-skip-link` + une règle globale `prefers-reduced-motion` qui neutralise les
animations pour les utilisateurs qui le demandent.

**Composants** (`resources/js/Components/Kc*.vue`) :

| Catégorie | Composants |
| --- | --- |
| Navigation | `KcSidebar`, `KcNavList`, `KcBottomNav`, `KcGlobalSearch`, `KcTooltip` |
| Catalogue | `KcMedia`, `KcSalonCard`, `KcCartePrestation`, `KcFicheSalon` |
| Structure | `KcCard`, `KcPageHeader`, `KcStat`, `KcEmptyState`, `KcBreadcrumb`, `KcTabs`, `KcStepper` |
| Données | `KcTable`, `KcPagination`, `KcRating`, `KcAvatar`, `KcBadge`, `KcProgress`, `KcSkeleton` |
| Formulaires | `KcField`, `KcInput`, `KcSelect`, `KcTextarea`, `KcCheckbox`, `KcSwitch` |
| Actions | `KcButton`, `KcDrawer`, `KcAlert`, `KcToast`, `KcToaster`, `KcLogo`, `KcMonogram` |
| Barre supérieure | `KcNotificationBell` (cloche + compteur de non-lus), `KcUserMenu` (avatar, rôle, profil, déconnexion) |
| Retours globaux | `KcValidationErrors` (récapitulatif des erreurs 422) |

**Navigation** : dans l'espace connecté, barre latérale groupée et réductible à partir de `lg`
(1 024 px) ; en dessous, barre du bas (`KcBottomNav`) et panneau `KcDrawer` pour les autres
entrées. Recherche, notifications, langue, thème et profil sont dans la barre supérieure. Les menus
se ferment au clic extérieur et à la touche `Échap`, et rendent le focus au bouton déclencheur.

Règles d'usage :

- Les notifications passent par **`KcToaster`**, monté une seule fois par layout
  (`AuthenticatedLayout`, `PublicLayout`, `GuestLayout`). Il lit `flash.success` / `flash.error`
  partagés par `HandleInertiaRequests`. Aucune page ne redéploie son propre bandeau flash.
  Pour notifier depuis une page, on appelle `pushToast(variant, texte)`
  (`resources/js/utils/toaster.js`) : l'état est partagé au niveau du module, la page n'a pas à
  remonter jusqu'au `KcToaster`.
- Les **erreurs de validation 422** sont affichées par `KcValidationErrors`, monté dans
  `AuthenticatedLayout` et `PublicLayout` : elles ne peuvent plus être invisibles.
- Les tableaux larges existent en **deux versions** : `KcTable` à partir de `md`, et une version
  **carte** en dessous (`md:hidden` / `hidden md:block`) — le mobile n'est jamais une table compressée.
- Les actions irréversibles passent par une **confirmation explicite** (état local + `KcAlert`),
  jamais par `window.confirm`.
- Les notes affichées proviennent de `App\Support\NoteAvis` ; le backend renvoie un format français
  (« 4,9 ») → la conversion est centralisée dans `resources/js/utils/note.js`
  (`noteNumerique()` / `noteAffichee()`), utilisée par `KcRating` et par les pages.

### 4.1.1 Mode sombre / clair (23/11/2026)

Le thème n'est pas implémenté par des variantes `dark:` écrites à la main dans les 75 composants et
pages Vue, mais par un **système de jetons sémantiques** : un seul endroit déclare les valeurs, et
chaque surface ne cite qu'un jeton.

**Trois couches :**

| Couche | Emplacement | Rôle |
| --- | --- | --- |
| Déclaration des valeurs | `resources/css/app.css` | Les triplets RGB sont déclarés une fois dans `:root` (thème clair) et une fois dans `.dark` (thème sombre) : `--kc-bg`, `--kc-surface`, `--kc-border`, `--kc-text`, `--kc-accent`, `--kc-inverse`… |
| Exposition à Tailwind | `tailwind.config.js` | `darkMode: 'class'` ; la palette `kc.*` expose chaque variable via `rgb(var(--kc-x) / <alpha-value>)` — le motif `<alpha-value>` **conserve les modificateurs d'opacité** (`bg-kc-surface/90`) |
| Application | `resources/js/utils/theme.js` + `KcThemeToggle.vue` | `applyTheme()` bascule la classe `dark` sur `<html>`, fixe `style.colorScheme` et persiste la préférence ; `toggleTheme()` est l'action exposée au composant |

**Familles de jetons** : `surface` / `surface-2` / `surface-3` / `surface-4` (plans), `border` /
`border-soft` / `border-strong` (traits), `text` / `text-strong` / `text-body` / `text-muted` /
`text-subtle` / `text-faint` (poids typographiques), `accent` / `accent-strong` / `accent-soft` /
`accent-border`, `success` / `warning` (états, chacun avec ses trois declinaisons), `inverse` /
`inverse-text` / `inverse-hover` (surfaces pleines inversées : un bouton « sombre » devient clair en
thème sombre au lieu de disparaître), `focus` (anneau de focus).

Depuis la refonte de décembre 2026, les couleurs de marque sont elles aussi des jetons : l'or
(`accent`) change de valeur avec le thème. Le contour des champs (`field`) et l'aplat destructif
(`danger-solid`) ont leur propre jeton.

⚠️ **Attention** : la palette `kc` ne comporte **pas** de clé `bg`. Les classes `bg-kc-bg` et
`ring-offset-kc-bg` ne sont pas générées : le fond de page s'écrit `bg-kc-cream` (valeur
`--kc-bg`) et l'anneau de focus `ring-offset-kc-cream`.

**Restauration sans flash** : `resources/views/app.blade.php` pose la classe `dark` sur `<html>`
**avant le premier rendu** (script inline lisant `localStorage['kc-theme']`, avec repli sur
`prefers-color-scheme`). `resources/js/app.js` se contente ensuite de relire l'état du DOM.

**Surfaces toujours sombres** : poser la classe `dark` sur un fragment le passe en palette
obsidienne, quel que soit le thème de la page.

### 4.1.2 Internationalisation FR / EN (24/11/2026)

L'interface parle **deux langues** : le français (langue par défaut de la plateforme) et l'anglais.
La traduction n'est pas un simple `{{ __('...') }}` dispersé : c'est une **architecture à quatre
couches**, où un même jeu de fichiers alimente le serveur **et** le front.

**Les fichiers.** `lang/{fr,en}/ui.php` porte les libellés partagés (navigation, actions, statuts,
pagination, thème, langue, notifications) ; `lang/{fr,en}/pages/<domaine>.php` porte les libellés
propres à un domaine (`admin`, `auth`, `client`, `employe`, `home`, `messagerie`, `notifications`,
`prestataire`, `superadmin`). Un fichier par domaine permet de faire évoluer une page sans toucher
aux autres.

**La fusion.** `App\Support\Translations::for($locale)` charge `ui.php` puis fusionne chaque
`pages/*.php` sous la sous-clé `pages.<nom>`. Le serveur lit alors `trans('ui.libelles.<clé>')` et
le front lit `t('pages.<domaine>.<clé>')` — **sur les mêmes fichiers**, ce qui rend toute divergence
impossible par construction.

**La couche serveur.** `App\Support\Libelle` produit les libellés **métier** (statuts de commande,
statuts de validation, métiers, moyens de paiement, statistiques, jours, lieux) dans la langue
active : les contrôleurs renvoient le libellé déjà traduit et le front l'affiche tel quel. Aucun
contrôleur ne compare des chaînes françaises.

**La couche front.** `resources/js/utils/i18n.js` expose `t()`, `tc()` (pluriel), `formatNumber()`,
`formatDate()` et `formattingLocale()` (`fr-CM` / `en-GB`). Les **statuts** passent par
`resources/js/utils/statut.js` (`statutLabel()`, `statutVariant()`), qui lit le même dictionnaire.
Une clé absente renvoie la clé elle-même et un avertissement en console : une chaîne manquante est
visible en développement, sans casser la page.

**Le choix de langue.** `App\Http\Middleware\SetLocale` applique la langue de la requête ; elle
provient du cookie **chiffré** `kc-locale` (`LocaleController` le met à jour), donc le choix est
conservé d'une session à l'autre et disponible dès la première requête. `HandleInertiaRequests`
partage aux pages les props `locale`, `locales` et `translations`.

**Les notifications.** Une notification est **enregistrée en français** (langue de la plateforme)
**avec** sa clé de traduction et ses paramètres (`title_key`, `message_key`, `params`) :
`App\Support\NotificationFeed` la **retraduit au moment de la lecture**, dans la langue du lecteur
(`Libelle::notif()`). Aucune ligne de base de données n'est réécrite, et aucune migration n'est
nécessaire. Les notifications créées **avant** l'introduction des clés restent dans leur langue
d'origine.

**Règles.**

- La **devise reste le franc CFA** dans les deux langues, écrite de la même façon par le serveur
  (`App\Support\CurrencyFormatter`) et par le navigateur (`currency.js`) : « 7 200 FCFA ».
- Les **données saisies par les utilisateurs** (nom de salon, avis, message de messagerie) ne sont
  **jamais** traduites : seuls les libellés le sont.
- La **parité des clés** entre `lang/fr` et `lang/en` est vérifiée par `tests/Feature/LocaleTest.php`
  (mêmes fichiers des deux côtés, mêmes clés dans chaque fichier).

### 4.1.3 Messagerie en temps réel (02/01/2027)

| Couche | Emplacement | Rôle |
| --- | --- | --- |
| Service | `app/Support/Messagerie/Messagerie.php` | Format des messages et conversations, envoi (fichiers, anti-doublon), lecture |
| Diffusion | `app/Support/Messagerie/Diffusion.php`, `app/Events/DiffusionMessagerie.php` | Événements Reverb immédiats ; une panne de Reverb n'interrompt pas l'action |
| Contrôleurs | `MessagerieApiController`, `AppelController`, `Api/ConnexionController` | JSON partagé par le site et Android |
| Routes | `routes/messagerie.php` inclus par `routes/web.php` (`/messagerie/api`, session) et `routes/api.php` (`/api/v1/messagerie`, Sanctum) | Un seul jeu de routes |
| Canaux | `routes/channels.php` | `conversation.{id}`, `utilisateur.{id}`, présence `en-ligne.{id}` |
| Front | `Pages/Messagerie/Index.vue`, `Components/Messagerie/*`, `utils/temps-reel.js`, `utils/messagerie.js`, `utils/appel.js` | Interface, Echo, WebRTC |

Les pages Inertia `client.messagerie` et `prestataire.messagerie.show` sont conservées : elles
ouvrent la même interface, qui charge ensuite ses données en JSON.

### 4.2 Support applicatif

| Classe | Rôle |
| --- | --- |
| `App\Support\Libelle` | Libellés français centralisés (statuts, moyens de paiement, types de professionnel, dates) |
| `App\Support\NoteAvis` | Calcul des notes moyennes et du nombre d'avis à partir des avis réels |
| `App\Support\PrestataireFiche` | Assemblage de la fiche publique d'un professionnel (note, avis, photo, prestations) |
| `App\Support\CurrencyFormatter` | Formatage FCFA côté PHP |
| `App\Support\NotificationFeed` | Mise en forme et tri déterministe des notifications (source unique) |
| `App\Support\ReservationBooking` | **Chantier 2** — création et reprogrammation d'une réservation (planning, capacité, montant, commission figée) ; **25/11/2026** — résout la variante de prestation retenue et recalcule prix et durée à partir d'elle |
| `App\Support\ReservationPlanning` | **Chantier 2** — lecture du planning d'un professionnel (jour ouvert, fenêtre, durée occupée) |
| `App\Support\PlanLimites` | **Chantier 2** — quotas applicables d'après l'offre en cours du professionnel |
| `App\Support\ImageFichier` | **22/11/2026** — traitement des images téléversées (types MIME autorisés, vérification réelle du fichier, URL publique, suppression du fichier) |
| `App\Support\ReglagesPlateforme` | **23/11/2026** — source unique des réglages de la plateforme (commission, numéro Orange Money, numéro MTN MoMo, e-mail d'administration) ; stockage dans la table `settings`, sans migration |
| `App\Support\Notificateur` | **23/11/2026** — envoi de notification tolérant aux pannes du transport e-mail (échec journalisé, action métier préservée) |
| `App\Support\CommissionPlateforme` | **23/11/2026** — répartition d'un montant entre la plateforme et le professionnel (montant, commission, net, taux figé sur la commande) ; source unique utilisée par le paiement direct **et** le paiement via le collecteur |
| `App\Support\CollecteurPlateforme` | **23/11/2026** — canaux de collecte réellement configurés (un canal sans numéro n'est pas proposé), numéro de collecte, compte Mobile Money de destination du professionnel, référence de reversement |
| `App\Support\RevenusProfessionnel` | **12/12/2026** — revenus réels d'un professionnel, **canal par canal** (règlement au salon : montant total ; règlement via le collecteur : montant net), commission réellement prélevée par la plateforme ; source unique des agrégats du professionnel et de l'administration |
| `App\Support\PromotionApplicabilite` | **12/12/2026** — moteur de règles des promotions (spec §26) : activité, prestation, période, nouveau client, anniversaire, heures creuses, plafonds global et par client ; évalue côté serveur et renvoie une raison de refus explicite |

Les quatre premières classes ont été introduites avec la refonte UI (17/11/2026) pour **supprimer les
valeurs codées en dur** (notes « 4,9 », statistiques « 147 prestataires ») qui figuraient dans les
pages.

Les trois classes du **chantier 2** déplacent les règles métier hors des contrôleurs :
`ReservationBooking` est le **point d'entrée unique** de la réservation (création et
reprogrammation passent par les mêmes vérifications), `ReservationPlanning` est la lecture seule du
planning, et `PlanLimites` porte les quotas des offres (`config/abonnements.php`).

### 4.3 Tâches planifiées

`routes/console.php` déclare la planification du projet :

| Tâche | Planification | Rôle |
| --- | --- | --- |
| `karimcut:expire-abonnements` | `dailyAt('00:15')`, `withoutOverlapping()` | Fait passer en `expire` les abonnements dont la date de fin est passée |

Les compteurs « actifs » excluent en outre les abonnements échus **même si la tâche n'a pas encore
tourné** : il n'y a donc pas de fenêtre d'erreur visible entre deux exécutions.

## 5. Base de données

- 33 migrations (5 d'entre elles ont été **vides** et ont été reconstituées, voir `docs/PROGRESS.md`) ;
  les trois dernières, du 12/12/2026, sont **strictement additives** (trois tables neuves —
  `relances`, `promotions`, `promotion_usages` — et deux colonnes sur `commandes` :
  `promotion_id` et `remise`). Leur SQL a été vérifié par `php artisan migrate --pretend`, puis
  appliquées le 12/12/2026 sur la base de développement (`migrate:status` → *Ran*) : aucune donnée
  existante n'a été modifiée ni supprimée.
- **31 tables** dans la base de développement MySQL (`karim_cut_db`), dont `virements` (créée le
  23/11/2026 pour le collecteur de la plateforme), `categories` + `service_variants` (créées le
  25/11/2026 pour la taxonomie et les variantes de prestations) et `relances`, `promotions` +
  `promotion_usages` (créées le 12/12/2026 pour les relances et les promotions).
- Tests : SQLite `:memory:` (`phpunit.xml`), jamais la base de développement.
- Devise : XAF / FCFA, 0 décimale.

Détail table par table : `docs/DATABASE.md`.

## 6. Points d'attention techniques

1. ✅ **Corrigé le 18/11/2026 — double installation Tailwind supprimée.** `@tailwindcss/vite`
   (qui embarquait sa **propre copie de Tailwind v4** dans
   `node_modules/@tailwindcss/vite/node_modules/tailwindcss`) a été retiré par
   `npm uninstall @tailwindcss/vite`. Le projet n'utilise que la **v3** (`resources/css/app.css`
   contient les directives `@tailwind base/components/utilities`, et `postcss.config.js` enregistre
   le plugin PostCSS `tailwindcss`). Le build CSS a été revérifié après désinstallation.
   Une migration vers Tailwind v4 reste un chantier distinct et non trivial.
2. ✅ **Corrigé le 18/11/2026 — entrée Vite unique.** `resources/views/app.blade.php` ne déclare
   plus que `@vite(['resources/js/app.js'])`. La résolution des pages Inertia se fait par le glob
   `import.meta.glob('./Pages/**/*.vue')` de `resources/js/app.js` : la page courante n'est plus
   déclarée comme entrée Vite supplémentaire, ce qui supprimait un chunk redondant par page.
3. ✅ **Corrigé le 17/11/2026 — les données de démonstration codées en dur ont été supprimées.** `AdminDashboardController` (`147` prestataires, `640` commandes, `2 440 000 FCFA`) et `ClientDashboardController` (`Prestataires favoris = 08`) affichaient des maquettes : ces valeurs sont désormais calculées depuis la base via `App\Support\Libelle`, `NoteAvis` et `PrestataireFiche`. Aucune page ne réintroduit de chiffre figé.
4. ✅ **Corrigé le 16/11/2026 — le dépôt Git existe** : branche `main`, commits `7ef918c` (état initial), `ee357ab` (chantier 0), `90fdfb7` (Design System v2), `efcf22b` (barre supérieure), `57a3adf` (notifications croisées), `b85229b` (chantier 1 — sécurité) et `81d58a4` (chantier 2 — fiabilité). Aucun dépôt distant n'est configuré : la synchronisation vers GitHub/GitLab reste à faire.
5. ✅ **Corrigé le 18/11/2026 (chantier 1)** — `config/database.php` : `'engine' => 'InnoDB'` est désormais forcé sur MySQL et MariaDB (les verrous de ligne et les transactions n'ont de sens qu'avec un moteur transactionnel) et le fallback `DB_DATABASE` pointe sur `karim_cut_db`.
6. `config/database.php` : identifiants `root` / mot de passe vide codés en dur en fallback (acceptable en XAMPP local, **à durcir en production**).
7. ✅ **Corrigé le 18/11/2026 (chantier 1)** — `config/inertia.php` est publié **en complet** (le fichier de l'application remplace la config du paquet) avec `ssr.enabled => false` : le SSR ne tente plus un POST vers `127.0.0.1:13714`.
8. ✅ **Corrigé le 18/11/2026 (chantier 2)** — `commandes` porte désormais **`service_id`** (clé
   étrangère `services`, `nullOnDelete`), **`duree_minutes`** et **`taux_commission`**. La commande
   référence sa prestation au lieu de ne conserver qu'un nom recopié en texte ; la durée et le taux
   de commission sont **figés** au moment de la réservation.
9. ✅ **Corrigé le 18/11/2026 (chantier 2)** — **convention de verrou** : les écritures concurrentes
   verrouillent une ligne qui **existe toujours**. Pour la réservation, c'est la fiche `users` du
   professionnel (`lockForUpdate()`), pas la commande à créer — verrouiller une ligne inexistante ne
   sérialise rien.
10. ✅ **Corrigé le 18/11/2026 (chantier 2)** — **modèle de capacité** : faute de sélecteur d'heure
    dans l'interface, la règle de conflit est « minutes déjà occupées + durée demandée ≤ fenêtre
    d'ouverture ». Un sélecteur d'horaire (créneaux horodatés) reste un chantier distinct.
11. ✅ **Ajouté le 19/11/2026 (chantier 4, vague 1a)** — **favoris du client** : nouveau modèle
    `App\Models\Favorite` et contrôleur `App\Http\Controllers\FavorisController` (espace `client`).
    La cible est validée côté serveur (`role = prestataire` **et**
    `statut_validation = valide`, sinon **404**) et l'ajout est idempotent
    (`firstOrCreate` + index unique `(user_id, prestataire_id)`). La page `Client/Favoris` consomme
    un paginateur Inertia au format `{data, current_page, last_page, from, to, total}`.
12. ✅ **Ajouté le 21/11/2026 (chantier 4, vague 1b)** — **employés du salon** : nouveau modèle
    `App\Models\Employee`, table pivot `employee_services` et colonne `commandes.employee_id`. Le
    parcours de réservation comporte une étape « Employé » (spec §13) ; l'employé choisi est
    validé côté serveur (appartenance au salon, statut `actif`, autorisation sur la prestation).
    Le **modèle de capacité** est étendu : la capacité du salon vaut `capacité d'un employé ×
    nombre d'employés actifs`, et l'agenda d'un employé ne peut pas dépasser la capacité d'une
    seule personne. Un salon sans employé conserve le comportement historique. Un **cinquième
    rôle** `employe` a été ajouté (`User::ROLES` + contrainte `chk_users_role`), avec son propre
    espace (`EmployeDashboardController`) et sa navigation.
13. ✅ **Corrigé le 21/11/2026** — **contrainte PHP sur les envois multipart** : PHP n'analyse le
    corps d'une requête `multipart/form-data` que pour les requêtes `POST` (Symfony ne
    décompose un corps multipart que pour `PUT`/`DELETE`/`PATCH`/`QUERY`, et uniquement s'il est
    `x-www-form-urlencoded` ; PHP 8.4 ajoute `request_parse_body()`). Un `PATCH` multipart
    arrivait donc **vide** au serveur : la validation signalait « champ obligatoire » sur tous
    les champs obligatoires, alors que la saisie était complète. Correctif : le front envoie un
    `POST` avec le champ `_method` lorsqu'un fichier est présent
    (`resources/js/utils/formulaire.js`), et le middleware global
    `App\Http\Middleware\VerifierEnvoiMultipart` **refuse explicitement** (405) un multipart
    transporté par `PUT`/`PATCH`/`DELETE` — un envoi mal formé se manifeste désormais par un
    message nommé, et non par une erreur de validation trompeuse. Le contrôle porte sur
    `getRealMethod()` (méthode transportée), pas `getMethod()` (qui renvoie la méthode usurpée,
    c'est-à-dire la forme attendue). PHP 8.4 lèverait la contrainte côté serveur ; l'application
    n'en dépend pas.
14. ✅ **Ajouté le 22/11/2026** — **illustrations des prestations** : la table `services` porte une
    colonne `image` **nullable** (migration additive). L'illustration est téléversée par le
    professionnel dans l'espace « Mes prestations », stockée sur le disque `public`
    (`prestataires/{id}/prestations/{service_id}`) et **supprimée du disque** quand elle est
    remplacée, retirée ou que la prestation est supprimée — aucun fichier orphelin. Le type MIME
    est vérifié sur la **signature réelle** du fichier (`ImageFichier::verifier()`), en plus des
    règles de validation. L'envoi emprunte le même chemin que les autres fichiers
    (`resources/js/utils/formulaire.js` : `POST` + `_method` quand un fichier est présent).
15. ✅ **Ajouté le 23/11/2026 — espace Super Admin** : trois contrôleurs dédiés
    (`SuperAdminProfessionnelController` : liste + fiche, `SuperAdminPaiementController` : suivi des
    encaissements et des commissions, `SuperAdminReglageController` : coordonnées de collecte) et
    deux classes de support (`ReglagesPlateforme`, `Notificateur`). La **validation d'un compte
    professionnel passe désormais par la consultation de la fiche** : les boutons de validation ne
    sont plus sur le tableau de bord.
16. ✅ **Corrigé le 23/11/2026 — écouteurs dupliqués.** Laravel 11+ **découvre automatiquement**
    les écouteurs du dossier `app/Listeners` (`$shouldDiscoverEvents = true` dans
    `Illuminate\Foundation\Support\Providers\EventServiceProvider`) : un `Event::listen()` explicite
    sur un écouteur déjà découvert l'enrôle **deux fois** (vérifiable par `php artisan event:list`).
    `App\Listeners\NotifierSuperAdmins` n'est donc **pas** enregistré manuellement dans
    `AppServiceProvider`.
17. ✅ **Corrigé le 23/11/2026 — inscription bloquée par un SMTP en panne.** L'e-mail de
    vérification du compte est envoyé par l'écouteur du framework
    (`Illuminate\Auth\Listeners\SendEmailVerificationNotification`) et son exception remontait en
    **HTTP 500**. `App\Models\User` redéfinit `sendEmailVerificationNotification()` : la panne est
    journalisée (`Log::warning`) et l'inscription aboutit. `App\Support\Notificateur` applique la
    même tolérance aux notifications métier.
18. ✅ **Ajouté le 23/11/2026 — mode sombre / clair.** Implémenté par **jetons sémantiques** et non
    par des variantes `dark:` écrites à la main : `tailwind.config.js` passe en `darkMode: 'class'`
    et expose des variables CSS (triplets RGB) via `rgb(var(--kc-x) / <alpha-value>)`, les valeurs
    étant déclarées dans `:root` et `.dark` (`resources/css/app.css`). Conséquences : les
    modificateurs d'opacité continuent de fonctionner (`bg-kc-surface/90`), et un changement de
    palette ne demande qu'une ligne. **75 fichiers Vue** ont été repris. Le thème est persisté
    dans `localStorage` (`kc-theme`) et restauré **avant le premier rendu** par un script inline de
    `app.blade.php`. Détail : §4.1.1.
19. ✅ **Ajouté le 24/11/2026 — internationalisation FR / EN.** La langue est choisie par
    l'utilisateur et mémorisée dans un **cookie chiffré** `kc-locale`
    (`App\Http\Middleware\SetLocale`, `App\Http\Controllers\LocaleController`), la liste des
    langues disponibles étant centralisée dans `config('app.locales')`. Les libellés vivent dans
    `lang/{fr,en}/ui.php` (partagés) et `lang/{fr,en}/pages/<domaine>.php` (par domaine) ; ils sont
    fusionnés par `App\Support\Translations` et partagés aux pages Inertia par
    `HandleInertiaRequests` (props `locale`, `locales`, `translations`). **Un seul jeu de fichiers
    sert le serveur et le front** : le serveur lit `trans('ui.…')`, le front lit `t('pages.…')` sur
    les mêmes fichiers. Les **notifications** sont enregistrées en français mais portent leur clé
    de traduction et leurs paramètres : `App\Support\NotificationFeed` les **retraduit à la
    lecture**, dans la langue du lecteur — **aucune ligne de base n'est réécrite**. La parité des
    clés FR/EN est vérifiée par `tests/Feature/LocaleTest.php`. Détail : §4.1.2.

> ⚠️ **Performance en développement** : sur cette machine, l'**OPcache de XAMPP est désactivé**
> (`;zend_extension=opcache` commenté dans `C:\xampp\php\php.ini`) : chaque requête re-analyse tout
> le framework, le **démarrage de Laravel prend ~5 s** et certaines requêtes dépassent
> `max_execution_time` (60 s) → **erreur 500**. Le serveur intégré est de plus **mono-thread**.
> Pour les vérifications navigateur, lancer le serveur avec l'OPcache activé **sans modifier le
> `php.ini` hors dépôt** :
> `cd public && php -d zend_extension=opcache -d opcache.enable=1 -S 127.0.0.1:8081 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`
> (temps de réponse mesuré : **16–83 ms** au lieu de ~5 s). Le routeur est le fichier
> `resources/server.php` du framework : le nom court `server.php` ne correspond à aucun fichier du
> dépôt et fait échouer **toutes** les requêtes (`Failed opening required 'server.php'`). Un
> correctif durable consiste à décommenter `zend_extension=opcache` dans le `php.ini` de XAMPP et à
> passer `APP_DEBUG=false` hors développement.
>
> ✅ **Corrigé le 20/11/2026** — **isolation de l'environnement du processus** :
> `bootstrap/app.php` appelle `Env::disablePutenv()`. Sous Apache XAMPP (`mpm_winnt`, 150 threads
> dans un seul processus), le bloc d'environnement est **partagé** entre les threads : `putenv` y
> écrivait les variables de `.env` et `phpdotenv` (`ImmutableWriter`) ne réécrit jamais une
> variable déjà définie — `APP_KEY` disparaissait **aléatoirement**, provoquant des **HTTP 500**
> pour des utilisateurs réels. Les variables restent désormais dans `$_ENV` / `$_SERVER`, seul
> endroit où Laravel les lit. Vérification : 100 requêtes concurrentes → **100 × 200**.

## 7. Modèle de données simplifié

```text
users ──1:1── prestataires_profiles
  │                │
  │                └── services (prestataire_id, category_id, statut)
  │                         │
  │                         ├──n:1── categories (category_id, taxonomie globale)
  │                         └──1:n── service_variants (unique service_id + nom)
  │
  ├──1:n── commandes (client_id / prestataire_id / service_id / employee_id
  │                   / service_variant_id + nom_variante figés
  │                   / promotion_id + remise)
  │             ├──1:n── messages
  │             ├──1:1── paiements (unique commande_id)
  │             ├──1:1── reviews (unique commande_id)
  │             ├──1:n── relances (prestataire_id / client_id dénormalisés)
  │             └──1:n── promotion_usages (promotion_id, client_id, remise)
  │
  ├──1:n── abonnements (prestataire_id, validé_par)
  ├──1:n── disponibilites (prestataire_id, unique jour_semaine)
  ├──1:n── favorites (user_id / prestataire_id, unique paire)
  ├──1:n── promotions (prestataire_id, unique prestataire_id + code)
  │
  └──1:n── employees (prestataire_id, user_id unique)
                 │
                 ├──n:m── services (employee_services, unique paire)
                 └──1:n── commandes (employee_id)
```

`settings` est une table clé/valeur (ex. `commission_plateforme`).

`categories` est une **taxonomie globale** : elle n'appartient pas à un professionnel mais au
Super Admin, qui la gère (`SuperAdminCategorieController`). `service_variants` appartient au
professionnel : une variante porte son propre prix et sa propre durée, et la commande fige la
variante retenue (`service_variant_id` + `nom_variante`).

`promotions` appartient au professionnel (spec §26) : elle peut viser **une prestation**
(`service_id`) ou **tout son catalogue**. `promotion_usages` est la trace des réservations qui ont
appliqué une promotion : c'est elle qui permet de vérifier les plafonds et de mesurer l'effet
réel d'une promotion. La commande fige `promotion_id` et `remise` ; son **montant total** tient
déjà compte de la remise, recalculée par le serveur au moment de la réservation. `relances`
archive le **message réellement adressé** au client : `prestataire_id` et `client_id` y sont
dénormalisés pour que l'historique ne dépende pas de l'état courant de la commande.
