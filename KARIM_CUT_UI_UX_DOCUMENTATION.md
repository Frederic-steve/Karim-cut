# KARIM-CUT — Documentation UI/UX

> **Document historique.** Il décrit l'interface d'avant la refonte de décembre 2026. La référence
> actuelle est [DESIGN_SYSTEM_KARIM_CUT.md](DESIGN_SYSTEM_KARIM_CUT.md).

Refonte professionnelle de l'interface existante de KARIM-CUT (marketplace de
réservation de coiffeurs, barbiers et salons au Cameroun).

> Ce document décrit **l'interface livrée**, pas un projet à créer. Toutes les
> fonctionnalités, routes, règles métier, données et permissions de la
> version d'origine sont conservées : la refonte porte sur la présentation,
> la navigation, le système de design, le thème et l'internationalisation.

---

## 1. Cadre et principes

| Principe | Application concrète |
| --- | --- |
| **Refonte, pas réécriture** | Aucun contrôleur, modèle, route, migration ni règle de validation n'a été modifié. Seuls la présentation, les libellés et la couche de traduction évoluent. |
| **Données réelles uniquement** | Les indicateurs des tableaux de bord proviennent de requêtes d'agrégation sur les tables existantes. Aucune valeur n'est codée en dur, aucun chiffre n'est extrapolé. |
| **Thème sombre natif** | L'interface a été dessinée en mode sombre d'abord, puis déclinée en mode clair. Les deux sont_sets cohérents, pas deux applications. |
| **Tokens sémantiques** | Une seule palette de variables CSS ; les composants ignorent la couleur « en dur ». |
| **Textes traduisibles** | Aucun libellé d'interface en dur dans les `.vue` : tout passe par `t('...')`. |
| **Données utilisateur non traduites** | Un nom de salon, un avis ou un message de messagerie ne sont jamais traduits : seuls les libellés le sont. |
| **Accessibilité de base** | Contraste vérifié, focus visible, cibles tactiles ≥ 40 px, `prefers-reduced-motion` respecté, navigation clavier. |

---

## 2. Identité visuelle

### 2.1 Palette

L'identité repose sur une **ardoise froide** (surfaces, texte) et un **or
premium** (accent unique). L'accent or est réservé aux actions principales et
aux marqueurs de marque : il ne sert jamais de couleur décorative.

#### Mode sombre (par défaut de la marque)

| Rôle | Token | Valeur |
| --- | --- | --- |
| Fond | `--kc-bg` | `#101114` |
| Surface | `--kc-surface` | `#23262D` |
| Surface secondaire | `--kc-surface-2` | `#1B1D22` |
| Accent (or) | `--kc-accent` | `#D4AF37` |
| Texte | `--kc-text` | `#F8FAFC` |
| Texte secondaire | `--kc-text-muted` | `#A1A1AA` |

#### Mode clair

| Rôle | Token | Valeur |
| --- | --- | --- |
| Fond | `--kc-bg` | `#F8FAFC` |
| Surface | `--kc-surface` | `#FFFFFF` |
| Surface secondaire | `--kc-surface-2` | `#F8FAFC` |
| Accent (or) | `--kc-accent` | `#B8962E` |
| Texte | `--kc-text` | `#111827` |
| Texte principal | `--kc-text-strong` | `#1E293B` |
| Texte secondaire | `--kc-text-subtle` | `#64748B` |

Les statuts ont leurs propres nuances, distinctes de l'accent et toujours
doublées d'un texte (« Confirmée », « En attente ») : jamais la couleur seule.

| Statut | Clair | Sombre |
| --- | --- | --- |
| Succès | `#059669` | `#34D399` |
| Alerte | `#B45309` | `#FBBF24` |
| Erreur | `#DC2626` | `#F87171` |

### 2.2 Jetons exposés à Tailwind

Les variables CSS sont exposées dans `tailwind.config.js` sous le préfixe
`kc`, via `rgb(var(--kc-x) / <alpha-value>)`. Un composant s'écrit donc :

```html
<div class="bg-kc-surface text-kc-text border-kc-border">
```

et non `bg-white text-stone-900`. Le mode sombre s'applique alors sans
dupliquer les classes.

Familles de jetons : `kc-bg`, `kc-sand`, `kc-surface` → `kc-surface-4`,
`kc-border` → `kc-border-strong`, `kc-text` → `kc-text-faint`, `kc-accent`
→ `kc-accent-contrast`, `kc-success*`, `kc-warning*`, `kc-danger*`,
`kc-inverse*`, `kc-focus`.

### 2.3 Typographie

- **Interface** : Inter (variable), avec repli sur la pile système.
- **Titres display** : Fraunces, serif de marque, réservée aux accroches
  marketing (page d'accueil, aperçus) — jamais aux écrans d'application.

Échelle : `text-2xs` (0,6875 rem) pour les sur-titres, corps à 14–16 px,
interlignage 1,5 pour les paragraphes, `tracking-eyebrow` (0,19 em) pour les
sur-titres de section.

---

## 3. Thème : clair, sombre, système

- Trois valeurs : **Clair**, **Sombre**, **Système** (`resources/js/utils/theme.js`).
- La préférence est mémorisée dans `localStorage` sous la clé `kc-theme`.
- En mode `system`, l'interface suit `prefers-color-scheme` et se met à jour
  seule quand la préférence du système change.
- **Aucun clignotement au chargement** : un script inline dans
  `resources/views/app.blade.php` lit `localStorage` et pose la classe `dark`
  sur `<html>` avant le premier rendu.
- `darkMode: 'class'` côté Tailwind + `color-scheme` sur `<html>` : les
  contrôles natifs (sélecteur de date, curseur) suivent le thème.
- Le sélecteur est disponible dans la barre supérieure
  (`KcThemeToggle`) et dans le menu profil.

---

## 4. Système de composants

Tous les composants vivent dans `resources/js/Components/` et sont préfixés
`Kc`. Ils n'embarquent aucun libellé métier : le texte vient du serveur
(traduit) ou du dictionnaire (`t()`).

### 4.1 Fondations

| Composant | Rôle |
| --- | --- |
| `KcButton` | Boutons `primary` / `secondary` / `ghost` / `danger`, tailles `sm` / `md` / `lg`, état de chargement. |
| `KcCard` | Surface de contenu, en-tête et actions optionnels. |
| `KcBadge` | Pastille de statut, variantes `emerald` / `amber` / `rose` / `stone` / `gold`, point optionnel. |
| `KcInput`, `KcTextarea`, `KcSelect`, `KcCheckbox`, `KcSwitch` | Champs de formulaire. Ils remplacent les `<input>` natifs et partagent les mêmes jetons, la même hauteur et le même anneau de focus. |
| `KcField` | Enveloppe label + aide + erreur d'un champ. |
| `KcRadioCard` | Carte de sélection (type radio) : icône, titre, description. |
| `KcFileInput` | Champ fichier au look partagé ; l'événement `change` natif est relayé à la page. |
| `KcValidationErrors` | Bandeau d'erreurs de formulaire, traduisible. |
| `KcSkeleton` | Chargement en attente. |
| `KcProgress`, `KcStepper`, `KcRating`, `KcAvatar` | Indicateurs et avatars. |

**Règle de composition.** Aucun `<input>`, `<select>` ou `<textarea>` natif ne subsiste dans les
pages : les champs sont exclusivement des composants `Kc`. Seule exception tolérée,
`KcGlobalSearch.vue`, contrôle compact de la barre supérieure qui possède sa propre gestion du
focus.

### 4.2 Navigation et structure

| Composant | Rôle |
| --- | --- |
| `KcSidebar` | Barre latérale : groupes, indicateur d'onglet actif, version réduite (icônes seules), bascule de largeur mémorisée. |
| `KcDrawer` | Tiroir mobile, avec piège de focus et fermeture par `Échap`. |
| `KcBreadcrumb` | Fil d'Ariane. |
| `KcTabs` | Onglets. |
| `KcPageHeader` | En-tête de page : sur-titre, titre, sous-titre, actions. |
| `KcEmptyState` | État vide (illustration, titre, description, action). |
| `KcTable` | Tableau de données avec légende et lignes responsives. |
| `KcPagination` | Pagination liée au paginateur Inertia. |

### 4.3 Retours utilisateur

| Composant | Rôle |
| --- | --- |
| `KcAlert` | Bandeau d'information, de succès, d'avertissement ou d'erreur. |
| `KcToast` / `KcToaster` | Notifications éphémères (bouton, enregistrement, échec réseau). |
| `KcModal` | Boîte de dialogue modale, utilisée notamment pour les confirmations destructrices. La cible du focus à l'ouverture est paramétrable (`initialFocus`) et le titre peut être enrichi (emplacement `title`). |
| `KcNotificationBell` | Cloche de la barre supérieure, adossée à `notificationsSummary`. |

### 4.4 Marques

| Composant | Rôle |
| --- | --- |
| `KcLogo` | Logo texte + monogramme, décliné sur fond clair et fond sombre. |
| `KcThemeToggle` | Bascule clair / sombre / système. |
| `KcLanguageSelector` | Sélecteur de langue FR / EN. |
| `KcUserMenu` | Menu profil : espace, profil, paramètres, déconnexion. |
| `KcGlobalSearch` | Recherche globale dans la barre supérieure. |
| `KcCartePrestation` | Carte de prestation du catalogue public : illustration, description, prix, durée, lieu, catégorie et variantes lorsqu'il y en a. |

---

## 5. Gabarits et navigation

Trois gabarits, une seule structure de menu :

| Gabarit | Usage | Particularités |
| --- | --- | --- |
| `PublicLayout` | Accueil, catalogue, page vitrine | Barre publique, pied de page, pas de menu authentifié. |
| `GuestLayout` | Connexion, inscription, mot de passe oublié | Colonne unique centrée, fond dégradé, pas de barre latérale. |
| `AuthenticatedLayout` | Espaces client, professionnel, employé, admin, super-admin | Barre latérale + barre supérieure, tiroir mobile. |

La structure des menus vit dans `resources/js/utils/navigation.js` : une
source unique, par rôle, avec la clé de traduction de chaque entrée et la
liste des routes considérées comme courantes (l'onglet actif reste allumé
sur une page enfant, comme la fiche d'un prestataire).

---

## 6. Internationalisation FR / EN

### 6.1 Architecture

```text
lang/fr/ui.php            ─┐
lang/fr/pages/*.php        ├─► App\Support\Translations ─► prop Inertia « translations »
lang/en/ui.php            ─┤
lang/en/pages/*.php       ─┘
```

- `lang/{locale}/ui.php` : libellés partagés (navigation, actions, statuts,
  dates, thème, langue, notifications).
- `lang/{locale}/pages/<domaine>.php` : libellés propres à un domaine
  (`client`, `prestataire`, `admin`, `superadmin`, `employe`, `messagerie`,
  `notifications`, `auth`, `home`). Chaque fichier devient le sous-dossier
  `pages.<nom>`.
- Un seul jeu de fichiers sert **à la fois** au PHP et au front : le serveur
  lit `trans('ui.…')`, le front lit `t('pages.…')` sur le même dictionnaire.
  Une divergence est donc impossible par construction.

### 6.2 Côté serveur

- `App\Support\Libelle` produit les libellés métier (statuts, métiers, moyens
  de paiement, statistiques, jours, lieux) **dans la langue active**.
- Les contrôleurs renvoient le libellé traduit ; le front l'affiche tel quel.
- Les notifications sont enregistrées en français (langue de la plateforme)
  **avec** leur clé de traduction et leurs paramètres
  (`title_key`, `message_key`, `params`) : `App\Support\NotificationFeed`
  les retraduit au moment de l'affichage, dans la langue du lecteur. Aucune
  ligne de base de données n'est réécrite.

### 6.3 Côté front

```js
import { t, tc, formatDate, formatNumber } from '@/utils/i18n';

t('pages.client.commandes.title');
t('pages.client.commandes.cancel.message', { provider: 'Salon Belle', service: 'Coupe' });
tc('notifications.unread', count);
```

- Une clé absente renvoie la clé elle-même et un avertissement en console :
  une chaîne manquante est visible en développement, sans casser la page.
- Les statuts passent par `resources/js/utils/statut.js`
  (`statutLabel`, `statutVariant`), qui lit le même dictionnaire.
- Les nombres et les dates s'adaptent à la langue (`en-GB` / `fr-CM`).
  **La devise reste le franc CFA** : `1 250 000 FCFA` / `1,250,000 FCFA`.

### 6.4 Choix de la langue

- Le français est la langue par défaut de la plateforme.
- Le choix est mémorisé dans un **cookie chiffré** `kc-locale`, donc
  conservé d'une session à l'autre, et partagé par toutes les pages.
- Le middleware `App\Http\Middleware\SetLocale` applique la langue à la
  requête ; `HandleInertiaRequests` expose `locale`, `locales` et
  `translations` à toutes les pages.
- Le sélecteur est présent dans la barre supérieure (utilisateurs
  connectés) et sur la page publique.

---

## 7. Tableaux de bord

Chaque indicateur provient d'une agrégation réelle :

| Espace | Indicateurs |
| --- | --- |
| Client | Réservations à venir, notifications, prestataires recommandés (notes réelles) |
| Professionnel | Commandes du jour, chiffre d'affaires encaissé, commandes en attente, tendance sur sept jours |
| Employé | Rendez-vous du jour, rendez-vous à sept jours, en attente de confirmation |
| Admin | Professionnels, clients, réservations, chiffre d'affaires encaissé, réservations du jour, fiches à valider |
| Super-admin | Professionnels actifs, prestations publiées, clients accompagnés, revenus encaissés, paiements, commission plateforme |

Les valeurs monétaires sont formatées par `App\Support\CurrencyFormatter`
(toujours en FCFA) et les dates par `App\Support\Libelle` (mois traduit,
aucune abréviation ambiguë).

### 7.1 Planning du professionnel

La page « Mon planning » est un espace à deux onglets :

| Onglet | Contenu | Source des données |
| --- | --- | --- |
| **Horaires d'ouverture** | Les sept journées déclarées (ouvert / fermé, heure de début et de fin), enregistrées côté serveur. | Table `disponibilites`. |
| **Agenda** | Les rendez-vous des sept prochains jours, jour par jour, avec le créneau d'ouverture du jour, le statut de chaque rendez-vous et son lieu de réalisation. | Table `commandes` (rendez-vous du professionnel, statuts « en attente » et « confirmée ») et table `disponibilites`. |

Seuls les rendez-vous actifs figurent à l'agenda : une réservation annulée, refusée ou terminée
n'occupe plus la journée. Aucune plage horaire n'est déduite des rendez-vous, aucun compteur
n'est extrapolé, et les jours sans rendez-vous ne sont pas détaillés.

### 7.2 Catégories et variantes de prestations

Trois surfaces se partagent la taxonomie du catalogue, chacune lisible par
un rôle différent.

| Surface | Rôle | Ce que l'interface montre |
| --- | --- | --- |
| **Super Admin → Catégories** | Gérer la taxonomie globale de la plateforme. | Un tableau des catégories (nom, description, nombre de prestations rattachées, statut), une modale de création / renommage et une modale de suppression qui **annonce le refus** si des prestations sont encore rattachées. |
| **Professionnel → Mes prestations** | Rattacher une catégorie, activer ou désactiver une prestation, gérer ses variantes. | Une colonne « Catégorie », une pastille de statut (`emerald` = active, `stone` = inactive) et un compteur de variantes qui ouvre une modale de gestion (ajout, modification, suppression). |
| **Client → Recherche** | Filtrer le catalogue public par catégorie. | Un menu déroulant dans la barre de filtres, alimenté par les catégories **actives** et par la recherche publique. |
| **Client → Réservation** | Choisir la variante d'une prestation. | Un groupe de boutons (une carte par variante) sous la prestation choisie, avec le prix et la durée propres à chaque variante, et une ligne « variante » dans le récapitulatif de rendez-vous. |

Règles de rendu :

- **La variante par défaut est la prestation elle-même** : le bouton « prestation seule » est
  proposé tant que des variantes existent, et la sélection est mémorisée sur la carte.
- Les prix affichés dans le parcours client sont ceux **renvoyés par le serveur**
  (`variantes[].prix_formate`) ; la variante choisie est envoyée au serveur, qui **recalcule**
  montant et durée avant d'enregistrer la commande.
- Une prestation **inactive** disparaît de la fiche publique et du catalogue client : elle n'est
  plus proposable, mais reste gérable par le professionnel.
- Le nom et la description d'une catégorie sont des **données saisies** : ils ne sont pas
  traduits. Les libellés qui les entourent le sont.

Le composant `KcCartePrestation` (fiche publique, aperçu du professionnel, page d'accueil)
affiche la catégorie de la prestation et la liste de ses variantes lorsqu'il y en a.

---

## 8. Responsive et accessibilité

- **Grille** : mobile d'abord ; barre latérale repliée en tiroir sous `lg`,
  colonnes de tableau empilées sous `sm`.
- **Contrôles** : hauteur minimale 40 px, cibles tactiles dégagées, focus
  visible sur tous les éléments interactifs (anneau `--kc-focus`).
- **Clavier** : `Échap` ferme tiroirs et modales, la navigation latérale
  est atteignable au clavier, `aria-label` sur les boutons icône.
- **Mouvement** : les animations respectent `prefers-reduced-motion`
  (elles sont désactivées ou ramenées à une transition simple).
- **Contrastes** : texte principal et secondaire validés sur les deux fonds.

---

## 9. Micro-animations

| Animation | Usage | Durée |
| --- | --- | --- |
| `fade-up` | Entrée de carte, de statistique | 280 ms |
| `fade-in` | Apparition de panneau, de modale | 200–220 ms |
| `scale-in` | Ouverture de modale, de popover | 180 ms |
| `slide-in-left` | Tiroir latéral mobile | 280 ms |
| `shimmer` | Squelette de chargement | boucle |

Courbes : `cubic-bezier(0.22, 1, 0.36, 1)` (entrées), `cubic-bezier(0.16, 1, 0.3, 1)`
(transitions). Les transitions utilitaires existent en `fast` (120 ms),
`base` (180 ms) et `slow` (280 ms).

---

## 10. Règles d'usage

### À faire

- Écrire `bg-kc-surface`, `text-kc-text`, `border-kc-border` — jamais une
  couleur de palette Tailwind en dur.
- Utiliser un composant `Kc` plutôt qu'un élément HTML Recomposé.
- Traduire tout nouveau libellé dans `lang/fr` **et** `lang/en` (la parité
  des clés est vérifiée par `tests/Feature/LocaleTest.php`).
- Laisser le serveur produire les libellés métier (statuts, statistiques) et
  les afficher tels quels.

### À éviter

- Introduire une couleur hardcodée (`#…`, `bg-white`, `text-stone-900`).
- Écrire un libellé en dur dans un `.vue`.
- Traduire une donnée saisie par un utilisateur.
- Dupliquer un libellé métier dans plusieurs contrôleurs : passer par
  `App\Support\Libelle`.

---

## 11. Vérification

| Contrôle | Commande |
| --- | --- |
| Tests fonctionnels | `php artisan test` |
| Style PHP | `vendor/bin/pint --test` |
| Compilation front | `npx vite build` |
| Parité FR/EN | `php artisan test --filter=LocaleTest` |
| Catégories et variantes | `php artisan test --filter=CategoriesVariantesTest` |

La suite couvre l'authentification, les rôles et permissions, le cycle de
réservation, les prix, les notifications, le collecteur de paiement, les
reversements, les abonnements, l'internationalisation, la taxonomie des
catégories et les variantes de prestations.

---

## 12. Limites connues

- **E-mail** : l'envoi réel nécessite une configuration SMTP ; le transport
  par défaut reste `log` (les messages sont écrits dans le journal).
- **API marchandes** : MTN MoMo et Orange Money ne sont pas connectées ; le
  collecteur de la plateforme et les reversements sont préparés et tracés,
  mais exécutés manuellement par l'administration.
- **Notifications antérieures** : les notifications créées avant
  l'introduction des clés de traduction restent affichées dans la langue
  d'origine (français). Les nouvelles suivent la langue du lecteur.
- **Catégories et variantes** : les noms et descriptions saisis par
  l'administration ou le professionnel ne sont pas traduits (ce sont des
  données, pas des libellés d'interface) ; le nom de la variante retenue est
  figé sur la commande, y compris après la suppression de la variante.
