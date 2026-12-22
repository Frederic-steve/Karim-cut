# Rapport de tests de la refonte UI/UX

Tests de la refonte de décembre 2026. Tous les résultats ci-dessous ont été mesurés ; ce qui n'a
pas été testé est indiqué comme tel.

## 1. Environnement

| Élément | Valeur |
| --- | --- |
| Poste | Windows 10, 7,3 Go de mémoire, machine lente et souvent chargée par d'autres programmes |
| Serveur | PHP 8.2.12 de XAMPP (`php -S`) derrière un petit proxy local qui compresse les réponses |
| Base de recette | Copie SQLite isolée, comptes de test `@local.test` ; chaque script vérifie qu'il ne parle pas à MySQL avant de commencer |
| Navigateur | Chrome 158 sans interface, piloté par le protocole DevTools |
| Outils de mesure | axe-core et Lighthouse, installés hors du projet |

La base MySQL `karim_cut_db` n'a servi qu'à un contrôle en lecture de l'application réelle (pages
publiques, sans connexion).

## 2. Tests automatiques

| Commande | Résultat |
| --- | --- |
| `php artisan test` | **285 tests réussis, 1 876 vérifications**, aucun échec |
| `vendor/bin/pint --test` | Conforme |
| `npm run build` | Réussi (JS principal 305,60 ko, 107,79 ko compressé ; CSS 75,74 ko, 13,67 ko compressé) |

Tests ajoutés : `AdminEspaceTest` (pages d'administration sans avis), et dans `LocaleTest` la
traduction des notifications du tableau de bord client et la page 404 dans la langue du visiteur.

## 3. Parcours fonctionnels dans le navigateur

Script `parcours.mjs` sur la base de recette remise à zéro. Premier passage complet le
13/12/2026 (relances et promotions), repassé le 14/12/2026 sur la version finale :
**22 contrôles sur 22 réussis**.

| Parcours | Contrôles |
| --- | --- |
| Relances (professionnel) | Fenêtre de relance, envoi, bouton retiré ensuite, précision présente dans l'historique |
| Promotions (professionnel) | Formulaire vide refusé, promotion créée, utilisation comptée après la réservation |
| Réservation (client) | Code inconnu refusé, remise de 800 FCFA affichée, récapitulatif 8 000 puis 7 200 FCFA, réservation enregistrée |
| Favoris | Retrait puis ajout |
| Langue | Passage en anglais, conservé après navigation, montants toujours en FCFA |
| Encaissement au salon | Fenêtre de confirmation, badge « Réglée » |
| Console | Aucune erreur, côté professionnel comme côté client |

## 4. Adaptation aux écrans

Script `balayage.mjs` : 45 pages (public et six rôles), chacune à 320, 360, 390, 480, 768, 1 024,
1 280, 1 440 et 1 920 px, soit **405 états par langue**. Il cherche les débordements horizontaux,
les erreurs de console, les clés de traduction affichées brutes et, en anglais, les phrases
françaises restantes.

| Passage | Résultat |
| --- | --- |
| Premier passage, français | 8 anomalies : débordements à 320 px sur l'en-tête public, à 768 et 1 024 px sur les réservations du professionnel, de 320 à 390 px sur la liste des prestataires |
| Après correction, français | **0 anomalie sur 405 états** (`html lang="fr"` vérifié sur les 45 pages) |
| Anglais | Voir la section 6 |

## 5. Accessibilité

### 5.1 axe-core

Règles WCAG 2.0, 2.1 et 2.2 de niveaux A et AA, sur chaque page à 390 px en sombre et à 1 440 px en
clair.

| Passage | Résultat |
| --- | --- |
| Premier passage | 13 éléments en contraste insuffisant, mesurés pendant la transition de thème et disparus une fois les transitions neutralisées dans le script ; 1 zone défilante inaccessible au clavier |
| Dernier passage | **0 violation** |

### 5.2 Contrastes calculés

Tous les textes dépassent 4,5:1 sur tous les fonds, dans les deux thèmes ; le minimum est de
4,80:1 en clair et de 4,95:1 en sombre. Les contours de champ dépassent 3:1 (3,33 et 3,45).
Détail : [DESIGN_SYSTEM_KARIM_CUT.md](DESIGN_SYSTEM_KARIM_CUT.md), section 2.3.

### 5.3 Non vérifié

Lecteur d'écran réel (NVDA, VoiceOver), navigation complète au clavier page par page, zoom à
200 %. axe ne couvre qu'une partie des critères WCAG : la conformité AA n'est donc pas certifiée.

## 6. Traductions

| Constat | Correction |
| --- | --- |
| Le balayage anglais était en réalité en français : le script appelait `/locale` au lieu de `/langue` | Script corrigé, et la langue de chaque page (`html lang`) est désormais vérifiée |
| Notifications du tableau de bord client restées en français | Retraduites, comme sur la page Notifications, avec un test |
| Montants écrits `7,200 FCFA` par le navigateur et `47 400 FCFA` par le serveur sur le même écran | Une seule écriture dans les deux langues : `7 200 FCFA` |
| Page 404 toujours en français | Passe désormais par la langue du visiteur, avec un test |
| Avantages et période des abonnements en français | Traduits |
| Émoji dans les rappels et promotions | Retirés des modèles ; les messages déjà envoyés restent tels quels |

Restent en français, volontairement : les contenus saisis par les utilisateurs (descriptions de
salon, titres de promotion) et les messages déjà enregistrés en base.

Balayage anglais refait après ces corrections, espaces public, client, professionnel et super
administration : **360 états, 0 anomalie, 40 pages sur 40 en `lang="en"`**. Les seuls textes
français restants sont des données saisies (description du salon de recette, titre de
promotion) et l'historique des relances, qui conserve le message tel qu'il a été envoyé.
Les espaces employé et administration (5 pages) n'ont pas été rebalayés en anglais après les
corrections ; ils l'avaient été en français, sans anomalie.

## 7. Thèmes

Captures `apres/` : 1 440 px en clair et 390 px en sombre pour les 45 pages (90 captures), et
1 440 px en anglais pour les 45 pages, toutes examinées. Seule erreur relevée : la 404 attendue
sur l'adresse de test inexistante. La préférence clair, sombre ou système est appliquée avant
le premier rendu, sans flash.

## 8. Performances (Lighthouse 13)

Pages publiques, servies par l'environnement de la section 1. Série retenue : 14/12/2026, machine
au repos, indice de performance du poste entre 480 et 625.

| Page | Mobile | Mobile, processeur non bridé | Ordinateur | Accessibilité | Bonnes pratiques | SEO |
| --- | --- | --- | --- | --- | --- | --- |
| Accueil | 77 | 99 | 97 | 100 | 100 | 100 |
| Recherche | 77 | 100 | 99 | 100 | 100 | 100 |
| Fiche d'un salon | 73 | 96 | 98 | 100 | 100 | 100 |
| Connexion | 81 | 100 | 100 | 100 | 100 | 100 |

| Indicateur | Mobile | Ordinateur | Cible |
| --- | --- | --- | --- |
| LCP | 0,9 à 2,9 s (fiche : 2,9 s) | 0,3 à 0,9 s | ≤ 2,5 s |
| CLS | 0 | 0 | ≤ 0,1 |
| TBT (à défaut d'INP) | 800 à 1 080 ms | 40 à 140 ms | — |

À savoir pour lire ces chiffres :

- Lighthouse signale lui-même que le poste est plus lent que prévu : le profil mobile divise
  encore sa vitesse par quatre. La colonne « processeur non bridé » montre le même test sans ce
  ralentissement. Le score mobile de 90 n'est **pas atteint** dans le profil standard.
- Le temps de blocage vient surtout du démarrage de Vue et des dictionnaires de traduction
  (environ 85 ko) envoyés avec chaque page.
- L'INP se mesure chez de vrais utilisateurs ; le TBT n'en est qu'une approximation de
  laboratoire.
- Une série relancée pendant une autre tâche (indice tombé à 162) donnait 69 à 74 en mobile : les
  scores varient fortement avec la charge du poste.

Amélioration mesurée pendant la refonte : la suppression du préchargement global
(`Vite::prefetch`) fait passer la page d'accueil de 136 à 31 requêtes.

## 9. Problèmes restants

| Problème | Effet | Piste |
| --- | --- | --- |
| Score mobile sous 90 dans le profil standard | Démarrage lent sur un téléphone d'entrée de gamme | N'envoyer que les traductions de l'espace affiché (modification côté serveur, à valider) |
| LCP de la fiche à 2,9 s sur mobile | La photo de couverture arrive tard | Précharger la photo côté serveur |
| `KcSkeleton` n'est utilisé nulle part | Aucun | À brancher sur les chargements longs |
| Offres « Essentiel » et « Pro » : « Toutes les fonctionnalités Basic » et « Gestion multi-salons » | Texte de `config/abonnements.php` antérieur à la refonte : le nom « Basic » n'existe pas et la gestion multi-salons n'est pas développée | À arbitrer par le responsable |
| Tests non faits | Voir 5.3 ; aucun test sur un vrai téléphone, Safari ou Firefox | — |
