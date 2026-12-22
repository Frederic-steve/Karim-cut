# Audit UI/UX de KARIM-CUT

Audit de l'interface existante puis refonte, décembre 2026. L'analyse initiale s'appuie sur
85 captures prises avant toute modification (1 440 px en clair, 390 px en sombre).

## 1. Analyse initiale

| Élément | Constat |
| --- | --- |
| Pile | Laravel 12, Inertia 2, Vue 3, Tailwind 3.4, Vite 7 : conservée telle quelle |
| Espaces | Public, client, professionnel, employé, administration, super administration |
| Acquis à garder | Jetons sémantiques, thème clair / sombre / système, traductions FR / EN, composants `Kc*`, cartes sur mobile à la place des tableaux |
| Données de recette | Copie SQLite isolée avec des comptes de test ; la base MySQL n'a pas servi aux tests |

L'application était complète, mais son aspect était celui d'un modèle d'administration générique :
ardoise froide, or en dégradé, cartes à ombre partout. La coiffure y était peu visible.

## 2. Problèmes relevés

### 2.1 Direction visuelle

| Problème | Solution appliquée |
| --- | --- |
| Boutons or en dégradé avec ombre, souvent plusieurs par écran | Aplat or sans ombre, réservé à l'action principale |
| Libellés en capitales espacées, badges sur deux lignes | Casse normale, badges sur une ligne |
| Cartes dans des cartes | Listes séparées par un simple trait |
| Badge rouge pour « Au salon », qui n'est pas une erreur | Couleur réservée aux vrais états |
| Cadres photo vides avec une icône de ciseaux | `KcMedia` : peigne et monogramme, format réduit sur mobile |
| Salons présentés en texte seul sur l'accueil et dans la recherche | Cartes photo (`KcSalonCard`) |
| Titre de page affiché deux fois (barre supérieure et en-tête) | Un seul titre |

### 2.2 Ergonomie

| Problème | Solution appliquée |
| --- | --- |
| Douze entrées de menu à plat dans l'espace professionnel | Barre latérale groupée par thème |
| Sur mobile, toute la navigation derrière un menu | Barre du bas pour les entrées principales |
| Fiche publique et aperçu du professionnel écrits deux fois | Un composant partagé, `KcFicheSalon` |
| Titres trompeurs : « Prestataires à valider » listait les plus récents | Titres alignés sur le contenu réel |
| Indicateurs à zéro colorés comme des alertes | Zéro reste neutre |
| Montants coupés entre le nombre et « FCFA » | Montants insécables |
| Pages d'erreur 403, 404, 419, 429, 500 et 503 sans page dédiée | Pages à la marque, avec un retour possible |

### 2.3 Défauts fonctionnels découverts pendant l'audit

| Défaut | Correction |
| --- | --- |
| Tableau de bord et liste des prestataires de l'administration en erreur 500 dès qu'un professionnel n'avait aucun avis | Lecture protégée de la note, et test ajouté |
| Récapitulatif de réservation à **0 FCFA** pour une prestation sans variante (la commande enregistrée avait le bon montant) | Prix et durée lus correctement |
| Après le retrait d'un favori, les retraits suivants étaient bloqués | État d'envoi réinitialisé |
| Libellé technique « salon_beaute » visible par le public | Libellé traduit |
| L'aperçu affichait « vérifié » pour un salon non validé | Mention liée au statut réel |
| Mois en anglais dans « Mes avis », même en français | Dates dans la langue active |
| Libellés « début » et « fin » identiques dans le formulaire de promotion | Libellés distincts |
| Panneau de notifications hors de l'écran sur mobile | Panneau contenu dans la largeur |
| En anglais, notifications du tableau de bord client, page 404 et offres d'abonnement en français | Textes retraduits côté serveur |
| Montants écrits de deux façons sur le même écran en anglais | Une seule écriture : `7 200 FCFA` |
| Débordement horizontal à 320, 360, 390, 768 et 1 024 px sur quelques pages | Grilles et tableaux corrigés |

### 2.4 Accessibilité et performance

| Problème | Solution appliquée |
| --- | --- |
| Polices chargées depuis un service tiers | Deux polices servies localement et préchargées |
| Tableaux défilants hors d'atteinte du clavier | Zone de défilement focalisable et nommée |
| Or et vert insuffisamment contrastés en texte | Jetons dédiés au texte, contrastes calculés |

## 3. Pages traitées

| Espace | Pages |
| --- | --- |
| Public | Accueil, recherche de professionnels, fiche d'un salon |
| Authentification | Connexion, inscription, mot de passe oublié, réinitialisation, confirmation, vérification d'e-mail |
| Client | Tableau de bord, réservation, réservations, paiement, paiements, favoris, avis |
| Professionnel | Tableau de bord, fiche, aperçu, planning, prestations, employés, réservations, relances, promotions, paiements, abonnement |
| Employé | Tableau de bord, rendez-vous |
| Administration | Tableau de bord, prestataires, commandes |
| Super administration | Tableau de bord, professionnels, fiche d'un professionnel, abonnements, paiements, reversements, catégories, réglages, utilisateurs |
| Commun | Messagerie, conversation, notifications, profil, pages d'erreur |

## 4. Avant et après

| Écran | Avant | Après |
| --- | --- | --- |
| Accueil | Bandeau sombre, cartes de texte, cadres gris vides | Photo de salon, recherche, cartes photo, signature du peigne |
| Recherche | Cartes et tableau concurrents | Une grille de salons centrée sur la photo, réservation directe |
| Fiche d'un salon | Blocs empilés de même poids | Couverture, identité, prestations, avis |
| Tableaux de bord | Grands chiffres or, cartes imbriquées | Chiffres sobres, listes lisibles, une action principale |
| Réservations du professionnel | Rangée de boutons pleins | Actions discrètes, une seule mise en avant |
| Mobile | Navigation cachée | Barre du bas, cartes compactes |

Les captures sont hors du dépôt, sur le poste de recette :
`C:/Users/Frederic MapleDev/AppData/Local/Temp/karim-cut-qa/`, dossiers `avant/` et `apres/`.
C'est un dossier temporaire : il faut les déplacer pour les conserver.

## 5. Ce qui n'a pas été changé

- Routes existantes, modèles, migrations, règles de validation, permissions et rôles ; une route
  de repli a été ajoutée pour la page 404.
- Base de données MySQL.
- Dépendances de l'application : aucune ajoutée, aucune retirée.

Les limites et points restants sont dans
[KARIM_CUT_TEST_REPORT.md](KARIM_CUT_TEST_REPORT.md).
