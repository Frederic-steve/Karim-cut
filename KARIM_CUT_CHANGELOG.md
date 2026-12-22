# Changelog de la refonte UI/UX

Refonte de l'interface existante, décembre 2026, à partir du commit `1b3e143`. Le journal
général du projet reste [docs/CHANGELOG.md](docs/CHANGELOG.md).

## 1. Améliorations

- **Identité** : palettes Ivory Luxury et Obsidian Luxury, motif du peigne, monogramme, polices
  Inter et Fraunces servies par l'application.
- **Navigation** : barre latérale groupée, barre du bas sur mobile, menus refaits, un seul titre
  par page.
- **Catalogue** : cartes centrées sur la photo, fiche de salon partagée entre la page publique et
  l'aperçu du professionnel.
- **Tableaux de bord et listes** : moins de cartes, une action principale par écran, montants
  insécables, états colorés de la même façon partout.
- **Formulaires** : champs d'au moins 44 px, erreurs reliées au champ, message global plus clair.
- **Pages d'erreur** : 403, 404, 419, 429, 500 et 503 à la marque.
- **Accessibilité** : contrastes calculés, tableaux défilants atteignables au clavier.

## 2. Défauts corrigés au passage

- Erreur 500 de l'administration lorsqu'un professionnel n'avait aucun avis.
- Récapitulatif de réservation à 0 FCFA pour une prestation sans variante. Le montant enregistré
  par le serveur était correct.
- Retraits de favoris bloqués après le premier.
- Mois affichés en anglais dans « Mes avis ».
- Libellé technique « salon_beaute » et variantes tronquées sur la fiche publique.
- Mention « vérifié » affichée dans l'aperçu d'un salon non validé.
- Libellés identiques pour le début et la fin d'une promotion.
- Panneau de notifications hors de l'écran sur mobile, et débordements horizontaux.
- En anglais : notifications du tableau de bord client, page 404, avantages et période des
  abonnements restés en français.
- Montants écrits `7,200 FCFA` par le navigateur et `7 200 FCFA` par le serveur : une seule
  écriture.
- Émoji retirés des modèles de rappel et de promotion.

## 3. Composants créés

| Composant | Rôle |
| --- | --- |
| `KcMonogram` | Monogramme de la marque |
| `KcMedia` | Photo avec repli de marque |
| `KcSalonCard` | Carte d'un salon |
| `KcFicheSalon` | Fiche d'un salon, publique ou en aperçu |
| `KcNavList` | Liste de navigation groupée |
| `KcBottomNav` | Barre de navigation mobile |
| `KcTooltip` | Infobulle |

## 4. Fichiers modifiés

| Zone | Fichiers |
| --- | --- |
| Socle | `resources/css/app.css`, `tailwind.config.js`, `resources/views/app.blade.php`, `resources/js/app.js` |
| Composants | La plupart des `Kc*.vue` de `resources/js/Components/` |
| Mises en page | `AuthenticatedLayout`, `GuestLayout`, `PublicLayout` |
| Pages | Toutes les pages de `resources/js/Pages/` |
| Utilitaires | `navigation.js`, `statut.js`, `role.js` |
| Traductions | `ui`, `pages/admin`, `pages/client`, `pages/prestataire`, en français et en anglais |
| Vues d'erreur | `generic.blade.php` et six nouvelles pages |
| Ressources | `public/fonts/`, `public/images/marque/`, `public/favicon.svg` |
| Tests | `tests/Feature/AdminEspaceTest.php` (nouveau), `tests/Feature/LocaleTest.php` |

## 5. Modifications côté serveur et justification

| Fichier | Modification | Pourquoi |
| --- | --- | --- |
| `AdminDashboardController.php` | `['note'] ?? null`, deux lignes | La page répondait par une erreur 500 |
| `ReviewController.php` | Dates via `Libelle::dateHeure()`, deux lignes | Les mois restaient en anglais |
| `ClientDashboardController.php` | Notifications passées par `Libelle::notif()` | Elles restaient en français en anglais |
| `AbonnementController.php` | Avantages et période lus dans `lang/` | Ils restaient en français |
| `routes/web.php` | `Route::fallback(fn () => abort(404))` | La 404 ne connaissait pas la langue du visiteur |
| `AppServiceProvider.php` | `Vite::prefetch()` retiré | Chaque visiteur recevait une centaine de fichiers, administration comprise |
| `PromotionNotification.php`, `RappelRendezVousNotification.php`, `PrestataireRelanceController.php` | Émoji retiré du texte de repli | Cohérence avec les modèles traduits |

Aucune route existante, migration, règle de validation ni permission n'a changé. La seule route
ajoutée est la route de repli des adresses inconnues.

## 6. Dépendances

Aucune dépendance ajoutée ou retirée. `axe-core` et `lighthouse` ont servi aux mesures depuis un
dossier extérieur au projet.
