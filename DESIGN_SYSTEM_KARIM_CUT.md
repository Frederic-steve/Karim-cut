# Design system KARIM-CUT

Référence de l'interface livrée en décembre 2026. Les valeurs ci-dessous sont celles du code :
[app.css](resources/css/app.css) pour les jetons, [tailwind.config.js](tailwind.config.js) pour
leur exposition, [Components](resources/js/Components) pour les composants.

## 1. Identité

KARIM-CUT met en relation des clients avec des coiffeurs, des barbiers et des salons au Cameroun.
L'interface laisse la place aux photos de coiffure et aux informations qui servent à choisir :
le nom, le lieu, le prix, la note.

| Élément | Choix |
| --- | --- |
| Signature | Le peigne : une dent longue pour quatre courtes (`.kc-comb`), et le monogramme (`KcMonogram`) |
| Couleur | Neutres ivoire et encre ; l'or marque l'action principale, l'état actif et la signature |
| Titres | Fraunces, réservée aux titres éditoriaux |
| Interface | Inter, pour tout le reste |
| Profondeur | La bordure d'abord ; l'ombre seulement pour ce qui flotte (menus, fenêtres) |
| Icônes | `lucide-vue-next` uniquement, jamais d'emoji |

À éviter : dégradés, texte en capitales espacées, carte dans une carte, ombre décorative,
plusieurs boutons or sur le même écran.

## 2. Palette

Chaque couleur est un jeton `--kc-*` exposé en classe Tailwind (`bg-kc-surface`,
`text-kc-text-muted`…). Un composant ne cite jamais une couleur en dur.

### 2.1 Surfaces et textes

| Rôle | Jeton | Ivory Luxury (clair) | Obsidian Luxury (sombre) |
| --- | --- | --- | --- |
| Fond de page (`kc-cream`) | `--kc-bg` | `#F7F7F5` | `#0C0D10` |
| Bande alternée | `--kc-sand` | `#F0F1F3` | `#101216` |
| Surface | `--kc-surface` | `#FFFFFF` | `#15171C` |
| Surface 2 / 3 / 4 | `--kc-surface-2…4` | `#FAFAF8` / `#F0F1F3` / `#E3E5E9` | `#1A1D23` / `#1D2027` / `#252830` |
| Bordure | `--kc-border` | `#E5E7EB` | `#262A32` |
| Contour de champ | `--kc-field` | `#878D99` | `#666D7B` |
| Texte | `--kc-text` | `#171717` | `#F5F5F5` |
| Texte courant | `--kc-text-body` | `#343842` | `#D9DCE2` |
| Texte secondaire | `--kc-text-muted` | `#525866` | `#A9AFBA` |
| Texte discret | `--kc-text-faint` | `#646A78` | `#8F96A3` |

### 2.2 Or et états

| Rôle | Jeton | Clair | Sombre |
| --- | --- | --- | --- |
| Aplat or | `--kc-accent` | `#B88A44` | `#D6B477` |
| Or lisible en texte | `--kc-accent-strong` | `#79551F` | `#E5D2A8` |
| Texte sur aplat or | `--kc-accent-contrast` | `#171717` | `#14110B` |
| Succès | `--kc-success` | `#14763A` | `#4ADE80` |
| Alerte | `--kc-warning` | `#8A5A12` | `#FBBF24` |
| Erreur | `--kc-danger` | `#B91C1C` | `#F87171` |
| Information | `--kc-info` | `#1D4ED8` | `#60A5FA` |
| Focus | `--kc-focus` | `#8F6728` | `#D6B477` |

Chaque état existe aussi en `-strong`, `-soft` (fond) et `-border`. L'aplat or et l'or de texte
sont deux jetons différents : `#B88A44` sur blanc ne serait pas assez contrasté pour du texte.

### 2.3 Contrastes calculés

Formule WCAG 2, chaque texte étant comparé à chaque fond de son thème.

| Couple | Clair | Sombre |
| --- | --- | --- |
| Texte le plus discret, fond le moins favorable | 4,80:1 | 4,95:1 |
| Succès, fond le moins favorable | 5,05:1 | 8,46:1 |
| Erreur, fond le moins favorable | 5,72:1 | 5,33:1 |
| Bouton or | 5,77:1 | 9,56:1 |
| Contour de champ sur surface | 3,33:1 | 3,45:1 |
| Anneau de focus sur fond | 4,73:1 | 9,86:1 |

## 3. Typographie

Les deux polices sont servies par l'application ([fonts](public/fonts)) : aucune requête vers un
service tiers.

| Niveau | Taille | Usage |
| --- | --- | --- |
| Titre principal | 32 à 48 px | Accueil |
| Titre de page | 26 à 32 px | `KcPageHeader` |
| Section | 20 à 24 px | Titres de section |
| Carte | 16 à 18 px | `KcCard` |
| Corps | 14 à 16 px | Texte et champs (16 px sur mobile : iOS ne zoome pas à la saisie) |
| Secondaire | 12 à 14 px | Aides, dates |

Les montants, dates et tableaux utilisent des chiffres tabulaires. Un montant ne se coupe jamais
entre le nombre et « FCFA » (`whitespace-nowrap`).

## 4. Espacement, rayons et ombres

- Grille de 4 px, contenu limité à `max-w-7xl`, marges latérales de 16, 24 puis 32 px.
- Rayons : 8 px pour les champs et boutons, 12 px pour les cartes et menus.
- Ombres : `shadow-card` (à peine visible), `shadow-raised`, `shadow-floating` (menus),
  `shadow-premium` (fenêtres).
- Plans : `z-nav` 30, `z-dropdown` 50, `z-modal` 60, `z-toast` 70.

## 5. Composants

| Famille | Composants |
| --- | --- |
| Marque | `KcLogo`, `KcMonogram` |
| Structure | `KcCard`, `KcPageHeader`, `KcBreadcrumb`, `KcTabs`, `KcStepper`, `KcEmptyState`, `KcSkeleton` (disponible, pas encore utilisé) |
| Navigation | `KcSidebar`, `KcNavList`, `KcBottomNav`, `KcDrawer`, `KcUserMenu`, `KcNotificationBell`, `KcGlobalSearch` |
| Données | `KcStat`, `KcTable`, `KcPagination`, `KcBadge`, `KcAvatar`, `KcRating`, `KcProgress` |
| Catalogue | `KcMedia`, `KcSalonCard`, `KcCartePrestation`, `KcFicheSalon` |
| Formulaires | `KcField`, `KcInput`, `KcSelect`, `KcTextarea`, `KcCheckbox`, `KcRadioCard`, `KcSwitch`, `KcFileInput`, `KcValidationErrors` |
| Retours | `KcAlert`, `KcToast`, `KcToaster`, `KcModal`, `KcTooltip` |
| Préférences | `KcThemeToggle`, `KcLanguageSelector` |

### 5.1 Boutons

| Variante | Usage |
| --- | --- |
| `primary` | L'action principale, une seule par écran |
| `outline` | Action secondaire, action répétée dans une liste |
| `ghost` | Action tertiaire |
| `dark` | Action forte quand l'or est déjà utilisé |
| `danger-ghost` | Action destructive dans une liste |
| `danger` | Confirmation d'une action destructive, dans une fenêtre |

Trois hauteurs : `sm` 36 px, `md` 40 px, `lg` 44 px. États : survol, focus, `loading`, `disabled`.

### 5.2 Indicateurs

`KcStat` affiche un libellé, une valeur réelle et une aide. Une valeur nulle n'est jamais colorée :
zéro n'est ni un succès ni une alerte. Aucune tendance n'est affichée si le serveur n'en fournit pas.

### 5.3 Photos

`KcMedia` affiche la photo téléversée. Sans photo, ou si le fichier manque, le cadre montre le
peigne et le monogramme : jamais d'image cassée ni de photo qui ferait croire au travail du salon.

### 5.4 Tableaux

À partir de 768 px, `KcTable` (défilement interne accessible au clavier, légende obligatoire) ; en
dessous, la même information en cartes.

### 5.5 Notifications éphémères

`KcToaster` affiche les retours d'action **en haut à droite, sous la barre supérieure** (pleine
largeur sur mobile). Chaque message est une carte pleine avec un liseré de couleur, une icône,
un titre (« Opération réussie », « Action impossible ») et le texte. Il disparaît après 6 s
(8 s pour une alerte, 10 s pour une erreur) ; le compte à rebours s'arrête au survol ou au
focus. Quatre messages au plus, le plus récent en haut, sans doublon. Une erreur est annoncée
aux lecteurs d'écran avec `role="alert"`.

## 6. Navigation et adaptation

| Largeur | Navigation de l'espace connecté |
| --- | --- |
| Moins de 1 024 px | Barre du bas (`KcBottomNav`) et panneau complet pour les autres entrées |
| 1 024 px et plus | Barre latérale groupée, réductible à 72 px, choix mémorisé |

Largeurs contrôlées : 320, 360, 390, 480, 768, 1 024, 1 280, 1 440 et 1 920 px.

## 7. Animations

| Jeton | Durée | Usage |
| --- | --- | --- |
| `duration-fast` | 120 ms | Survol, focus |
| `duration-base` | 180 ms | Ouverture d'un menu |
| `duration-slow` | 280 ms | Panneau, photo |

Avec `prefers-reduced-motion: reduce`, les animations et transitions sont neutralisées.

## 8. Thèmes et langues

- Trois choix : clair, sombre, système. La préférence est lue avant le premier rendu par
  [app.blade.php](resources/views/app.blade.php), ce qui évite tout flash.
- Poser la classe `dark` sur un fragment suffit à le passer en obsidienne, dans les deux thèmes
  (bandeau d'accueil, pied de page).
- Français et anglais, choix conservé par cookie. Le franc CFA reste la devise et s'écrit de la
  même façon dans les deux langues : `7 200 FCFA`. Le contenu saisi par les utilisateurs n'est jamais traduit.

## 9. Accessibilité

- Cible : WCAG 2.2 niveau AA.
- Focus visible partout, lien d'évitement, `aria-current` sur la page active.
- Les fenêtres et panneaux se ferment avec Échap et rendent le focus à leur déclencheur.
- Un état n'est jamais porté par la couleur seule : le badge contient toujours son libellé.
- Chaque champ a un libellé, et son message d'erreur lui est relié.

## 10. Exemples

```vue
<KcPageHeader
    :title="t('pages.prestataire.planning.title')"
    :subtitle="t('pages.prestataire.planning.subtitle')"
>
    <template #actions>
        <KcButton :href="route('prestataire.dashboard')" variant="outline">
            {{ t('pages.prestataire.common.back_dashboard') }}
        </KcButton>
    </template>
</KcPageHeader>
```

```vue
<!-- Le parent fixe le format de la photo. -->
<KcMedia :src="prestataire.photo_vitrine" :alt="prestataire.nom" class="aspect-[4/3]" zoom />
```

```vue
<!-- Surface obsidienne dans les deux thèmes. -->
<section class="dark bg-kc-cream text-kc-text">…</section>
```

## 11. Ajouter un écran

1. Partir d'un layout et de `KcPageHeader`, puis des composants existants.
2. N'utiliser que des classes `kc-*` pour les couleurs.
3. Ajouter chaque libellé dans `lang/fr` **et** `lang/en` (`LocaleTest` vérifie la parité).
4. Contrôler à 320, 768 et 1 440 px, dans les deux thèmes et les deux langues.
