# KARIM-CUT

## Spécification fonctionnelle et architecture métier

**Projet :** KARIM-CUT  
**Type :** Marketplace de coiffure, barber, beauté et réservation  
**Pays cible :** Cameroun  
**Développeur :** Frederic MapleDev  
**Contact :** 672831054  
**Positionnement :** Solution inspirée du modèle des plateformes européennes de réservation beauté, adaptée aux réalités du marché camerounais.

---

## 1. Vision du projet

KARIM-CUT est une plateforme web/mobile permettant de mettre en relation les clients avec des salons de coiffure, barbers, coiffeurs indépendants et professionnels de la beauté.

L'objectif n'est pas seulement de permettre la prise de rendez-vous.

KARIM-CUT doit réunir :

- découverte des coiffures ;
- recherche de salons et professionnels ;
- présentation des modèles de coiffure ;
- catalogue de prestations ;
- réservation en ligne ;
- gestion des disponibilités ;
- gestion des employés ;
- gestion des clients ;
- notifications ;
- paiements ;
- commissions ;
- abonnements professionnels ;
- promotions ;
- avis et évaluations ;
- statistiques ;
- mise en avant des professionnels ;
- administration centralisée.

Le système doit fonctionner comme une **marketplace + logiciel de gestion pour professionnels**.

---

## 2. Les principaux acteurs

KARIM-CUT doit être organisé autour de plusieurs rôles.

```text
                         KARIM-CUT
                             |
          +------------------+------------------+
          |                  |                  |
     SUPER ADMIN        PROFESSIONNEL        CLIENT
                             |
                    +--------+--------+
                    |                 |
                  ADMIN            EMPLOYÉ
```

### 2.1 Super Admin

Le Super Admin représente l'administration générale de KARIM-CUT.

Il contrôle toute la plateforme.

#### Responsabilités

- gérer les utilisateurs ;
- gérer les professionnels ;
- valider les salons ;
- suspendre ou réactiver un compte ;
- gérer les catégories ;
- gérer les prestations globales ;
- gérer les villes et zones ;
- gérer les commissions ;
- gérer les abonnements ;
- gérer les paiements ;
- gérer les retraits/versements ;
- gérer les promotions ;
- gérer les contenus ;
- gérer les signalements ;
- modérer les avis ;
- gérer les statistiques globales ;
- gérer les paramètres de la plateforme ;
- consulter les revenus ;
- gérer les administrateurs internes ;
- gérer les permissions.

---

## 3. Tableau de bord Super Admin

Le tableau de bord doit présenter les indicateurs principaux.

### KPI

- nombre total de clients ;
- nombre total de professionnels ;
- nombre de salons ;
- professionnels actifs ;
- professionnels en attente de validation ;
- nombre de réservations ;
- réservations du jour ;
- réservations annulées ;
- chiffre d'affaires de la plateforme ;
- commissions générées ;
- montant reversé aux professionnels ;
- abonnements actifs ;
- abonnements expirés ;
- nouveaux utilisateurs ;
- nouveaux salons ;
- prestations les plus réservées ;
- villes les plus actives.

### Exemple

```text
KARIM-CUT ADMIN

Clients             12 540
Professionnels       1 284
Salons                 624
Réservations         8 920
CA plateforme      4 850 000 FCFA
Commissions           420 000 FCFA
```

---

## 4. Professionnel / Admin du salon

Chaque professionnel ou salon possède son propre espace.

Exemple :

```text
Salon : KARIM CUT BONAMOUSSADI
Administrateur : Karim
```

L'administrateur peut gérer :

- profil du salon ;
- logo ;
- photos ;
- galerie ;
- description ;
- adresse ;
- localisation ;
- horaires ;
- jours de fermeture ;
- prestations ;
- prix ;
- durée ;
- employés ;
- calendrier ;
- rendez-vous ;
- clients ;
- promotions ;
- statistiques ;
- revenus ;
- abonnements.

---

## 5. Profil du professionnel

Chaque professionnel doit disposer d'une page publique.

### Informations

- nom du salon/professionnel ;
- photo de profil ;
- logo ;
- couverture ;
- description ;
- adresse ;
- quartier ;
- ville ;
- téléphone ;
- WhatsApp ;
- horaires ;
- note moyenne ;
- nombre d'avis ;
- prestations ;
- galerie photos ;
- employés ;
- disponibilités ;
- promotions.

### Exemple

```text
KARIM CUT
★★★★★ 4.8

📍 Bonamoussadi, Douala
💈 Barber & coiffure

[Galerie]

Prestations
- Coupe homme       3 000 FCFA
- Dégradé           4 000 FCFA
- Barbe             2 000 FCFA
- Tresses          10 000 FCFA

[PRENDRE RENDEZ-VOUS]
```

---

## 6. Prestations

Les prestations constituent une partie centrale du système.

### Structure

Chaque prestation peut avoir :

- nom ;
- description ;
- catégorie ;
- prix ;
- durée ;
- photo ;
- statut actif/inactif ;
- professionnel ;
- employé pouvant réaliser la prestation.

### Exemple

#### Catégorie : Homme

| Prestation    |       Prix |  Durée |
| ------------- | ---------: | -----: |
| Coupe simple  | 2 500 FCFA | 30 min |
| Dégradé       | 4 000 FCFA | 45 min |
| Coupe + barbe | 5 000 FCFA |    1 h |
| Barbe         | 2 000 FCFA | 20 min |

#### Catégorie : Femme

| Prestation    |        Prix |  Durée |
| ------------- | ----------: | -----: |
| Braids        | 15 000 FCFA |    3 h |
| Tresses       | 10 000 FCFA |    2 h |
| Pose perruque | 15 000 FCFA | 1 h 30 |
| Coloration    | 20 000 FCFA |    2 h |

---

## 7. Variantes de prestations

Une prestation peut avoir plusieurs variantes.

Exemple :

```text
Tresses

Courtes       8 000 FCFA
Moyennes     12 000 FCFA
Longues      18 000 FCFA
```

Cela permet de gérer les différences de :

- taille ;
- longueur ;
- complexité ;
- durée ;
- prix.

---

## 8. Employés

Un salon peut avoir plusieurs employés.

Exemple :

```text
KARIM CUT

Karim       Barber
Junior      Barber
Kevin       Coiffeur
Sarah       Coiffeuse
```

Chaque employé peut avoir :

- nom ;
- photo ;
- rôle ;
- prestations autorisées ;
- horaires ;
- jours disponibles ;
- statut ;
- calendrier ;
- nombre de rendez-vous.

---

## 9. Disponibilités

Le système doit gérer les horaires individuellement.

Exemple :

```text
Karim

Lundi       08:00 - 18:00
Mardi       08:00 - 18:00
Mercredi    08:00 - 18:00
Jeudi       08:00 - 18:00
Vendredi    08:00 - 19:00
Samedi      08:00 - 20:00
Dimanche    Fermé
```

Le système doit automatiquement calculer les créneaux disponibles.

---

## 10. Client

Le client possède son compte personnel.

Il peut :

1. créer son compte ;
2. rechercher un professionnel ;
3. rechercher une coiffure ;
4. filtrer par ville ;
5. filtrer par quartier ;
6. filtrer par prix ;
7. consulter les photos ;
8. consulter les prestations ;
9. consulter les avis ;
10. consulter les disponibilités ;
11. réserver ;
12. payer éventuellement en ligne ;
13. annuler selon les conditions ;
14. reprogrammer ;
15. consulter son historique ;
16. ajouter des professionnels en favoris ;
17. laisser un avis.

---

## 11. Recherche

La recherche doit être très importante dans KARIM-CUT.

Exemples :

```text
"Dégradé à Douala"
"Braids à Yaoundé"
"Barber à Bonamoussadi"
"Coiffeuse à Bépanda"
"Salon ouvert maintenant"
"Coiffure à moins de 10 000 FCFA"
```

### Filtres

- ville ;
- quartier ;
- catégorie ;
- prestation ;
- prix ;
- note ;
- disponibilité ;
- distance ;
- homme/femme/mixte ;
- professionnel ;
- ouvert maintenant.

---

## 12. Galerie et modèles de coiffure

C'est une fonctionnalité importante pour différencier KARIM-CUT.

Chaque professionnel peut publier des photos de ses réalisations.

Exemple :

```text
Galerie KARIM CUT

[Photo] Dégradé
[Photo] Waves
[Photo] Braids
[Photo] Locks
[Photo] Barbe
```

Une photo peut être associée à :

- une prestation ;
- un professionnel ;
- un employé ;
- un prix indicatif ;
- une description.

Le client peut voir un modèle puis accéder directement à la prestation correspondante.

---

## 13. Réservation

La réservation doit fonctionner ainsi :

```text
Client
   ↓
Choix de la ville
   ↓
Choix du professionnel
   ↓
Choix de la prestation
   ↓
Choix de l'employé
   ↓
Choix de la date
   ↓
Choix de l'heure
   ↓
Confirmation
   ↓
Paiement éventuel
   ↓
Rendez-vous confirmé
```

### Exemple

```text
Client : Steve
Salon : KARIM CUT
Prestation : Dégradé
Employé : Karim
Date : 15 octobre 2026
Heure : 14h00
Prix : 4 000 FCFA
Statut : Confirmé
```

---

## 14. Gestion des conflits

Le système doit empêcher deux réservations incompatibles.

Exemple :

```text
Karim
14h00 - 14h45 → Client A

Le créneau 14h00 - 14h45
ne doit plus être proposé à un autre client.
```

Il faut tenir compte :

- de la durée de la prestation ;
- des horaires ;
- des pauses ;
- des absences ;
- des congés ;
- des rendez-vous existants ;
- des jours de fermeture.

---

## 15. Statuts d'une réservation

Une réservation peut avoir plusieurs statuts :

```text
pending
confirmed
completed
cancelled
rejected
no_show
```

### Cycle

```text
PENDING
   ↓
CONFIRMED
   ↓
COMPLETED
```

Ou :

```text
PENDING → CANCELLED
PENDING → REJECTED
CONFIRMED → NO_SHOW
```

---

## 16. Notifications

KARIM-CUT doit notifier les utilisateurs.

### Client

- confirmation ;
- rappel ;
- modification ;
- annulation ;
- paiement ;
- promotion ;
- nouveau message.

### Professionnel

- nouvelle réservation ;
- annulation ;
- paiement ;
- nouveau client ;
- nouvel avis ;
- abonnement arrivant à expiration.

Les canaux peuvent être :

- notification push ;
- email ;
- SMS ;
- WhatsApp lorsque l'intégration est disponible.

---

## 17. Authentification

### Client

Possibilités :

- téléphone + OTP ;
- email + mot de passe ;
- éventuellement connexion sociale.

### Professionnel

- téléphone/email ;
- mot de passe ;
- vérification du numéro ;
- validation du profil ;
- éventuellement validation des documents.

### Super Admin

- email ;
- mot de passe ;
- 2FA recommandé.

---

## 18. Rôles et permissions

Il faut éviter de donner les mêmes droits à tout le monde.

```text
SUPER_ADMIN
    ↓
ADMIN_SALON
    ↓
EMPLOYEE
    ↓
CLIENT
```

### Exemple de permissions

#### SUPER_ADMIN

- users.manage
- salons.manage
- services.manage
- bookings.manage
- payments.manage
- subscriptions.manage
- reports.manage
- settings.manage

#### ADMIN_SALON

- profile.manage
- services.manage
- employees.manage
- bookings.manage
- clients.view
- reports.view

#### EMPLOYEE

- calendar.view
- bookings.view
- bookings.update
- profile.manage

#### CLIENT

- profile.manage
- bookings.create
- bookings.view
- bookings.cancel
- reviews.create
- favorites.manage

---

## 19. Argent et paiements

KARIM-CUT peut fonctionner avec deux modèles.

### Modèle A — paiement au salon

```text
Client
   ↓
Réservation
   ↓
Salon
   ↓
Paiement physique / moyen externe
```

Avantage :

- beaucoup plus simple au lancement ;
- pas besoin de gérer immédiatement un portefeuille complexe.

### Modèle B — paiement via KARIM-CUT

```text
Client
   ↓
Paiement
   ↓
KARIM-CUT
   ↓
Commission
   ↓
Solde professionnel
   ↓
Versement
```

---

## 20. Moyens de paiement au Cameroun

L'architecture doit pouvoir intégrer progressivement les moyens de paiement adaptés au marché camerounais.

Prévoir une couche de paiement indépendante afin de pouvoir connecter différents prestataires.

Exemples de catégories :

- Mobile Money ;
- paiement par carte ;
- passerelles locales ;
- paiement au salon.

Il ne faut pas coder le système en dépendant d'un seul fournisseur.

---

## 21. Commission

Le Super Admin peut définir une commission.

Exemple :

```text
Prestation : 10 000 FCFA
Commission KARIM-CUT : 5 %

Commission : 500 FCFA
Professionnel : 9 500 FCFA
```

La commission peut être :

- globale ;
- par professionnel ;
- par catégorie ;
- par abonnement ;
- par campagne.

---

## 22. Abonnements professionnels

KARIM-CUT peut proposer plusieurs formules.

### FREE

- profil ;
- quelques prestations ;
- réservations limitées ;
- statistiques basiques.

### BASIC

Exemple :

```text
5 000 FCFA / mois
```

- prestations illimitées ;
- calendrier ;
- clients ;
- statistiques ;
- galerie.

### PRO

Exemple :

```text
10 000 FCFA / mois
```

- toutes les fonctionnalités ;
- employés ;
- promotions ;
- statistiques avancées ;
- visibilité améliorée.

### PREMIUM

Exemple :

```text
20 000 FCFA / mois
```

- multi-salons ;
- statistiques avancées ;
- marketing ;
- mise en avant ;
- outils avancés.

Les prix sont des exemples et doivent être ajustés après étude du marché.

---

## 23. Mise en avant des professionnels

KARIM-CUT peut permettre aux professionnels de payer pour augmenter leur visibilité.

Exemple :

```text
⭐ SALON À LA UNE

KARIM CUT
Bonamoussadi
★★★★★ 4.9
```

Le Super Admin doit contrôler :

- durée ;
- prix ;
- zone ;
- position ;
- campagne ;
- statistiques.

---

## 24. Avis et notation

Après une prestation terminée, le client peut laisser :

- une note de 1 à 5 ;
- un commentaire ;
- éventuellement une photo.

Le système doit empêcher un utilisateur de publier plusieurs avis frauduleux pour une même réservation.

Un avis doit idéalement être lié à une réservation réellement terminée.

---

## 25. Fidélité

Fonctionnalité recommandée pour KARIM-CUT.

Exemple :

```text
5 rendez-vous
      ↓
1 récompense
```

Ou :

```text
10 000 FCFA dépensés
      ↓
100 points
```

Les professionnels peuvent choisir leur propre programme de fidélité.

---

## 26. Promotions

Les professionnels peuvent créer :

- réduction en pourcentage ;
- réduction fixe ;
- prestation offerte ;
- promotion sur une période ;
- offre nouveau client ;
- offre anniversaire ;
- offre heures creuses.

Exemple :

```text
-20 %
Du lundi au mercredi
14h00 - 17h00
```

---

## 27. Multi-salons

Un professionnel peut posséder plusieurs établissements.

Exemple :

```text
KARIM CUT
│
├── Bonamoussadi
├── Akwa
└── Makepe
```

Le propriétaire peut avoir une seule connexion pour gérer plusieurs établissements.

---

## 28. Architecture financière

Le système financier doit conserver les opérations.

Exemple :

```text
TRANSACTION

id
booking_id
client_id
professional_id
amount
commission
professional_amount
payment_method
payment_status
transaction_reference
created_at
```

Il faut conserver un historique complet afin de pouvoir produire des rapports.

---

## 29. Portefeuille professionnel

Chaque professionnel peut avoir un solde.

```text
Solde disponible
        +
Paiements reçus
        -
Commissions
        -
Retraits
        =
Solde actuel
```

Exemple :

```text
Solde : 125 000 FCFA

Disponible : 100 000 FCFA
En attente : 25 000 FCFA
```

---

## 30. Retraits

Le professionnel peut demander un retrait.

```text
Professionnel
     ↓
Demande de retrait
     ↓
Vérification
     ↓
Validation
     ↓
Paiement
     ↓
Retrait terminé
```

Statuts :

```text
pending
approved
processing
completed
rejected
```

---

## 31. Sécurité financière

Le système doit enregistrer :

- référence de transaction ;
- montant ;
- commission ;
- statut ;
- date ;
- utilisateur ;
- professionnel ;
- moyen de paiement.

Ne jamais faire confiance uniquement aux données envoyées par le navigateur.

Les montants doivent être recalculés côté serveur.

---

## 32. Base de données recommandée

Pour une application Laravel, les principales tables peuvent être :

```text
users
roles
permissions
role_user
permission_role

professionals
salons
employees

categories
services
service_variants
employee_services

schedules
availability_slots
days_off

bookings
booking_items
booking_status_history

clients
favorites
reviews
review_replies

galleries
gallery_categories

notifications
messages

payments
transactions
wallets
withdrawals
commissions

subscriptions
subscription_plans

promotions
promotion_usages

loyalty_accounts
loyalty_transactions

cities
neighborhoods

reports
settings
audit_logs
```

---

## 33. Relations principales

```text
User
 ├── Client
 └── Professional

Professional
 └── Salon

Salon
 ├── Employees
 ├── Services
 ├── Gallery
 ├── Bookings
 └── Reviews

Service
 ├── Category
 ├── Variants
 └── Employees

Client
 ├── Bookings
 ├── Reviews
 ├── Favorites
 └── Loyalty

Booking
 ├── Client
 ├── Salon
 ├── Employee
 ├── Service
 └── Payment
```

---

## 34. Pages de l'application

### Client

```text
Accueil
Recherche
Catégories
Salons
Détails salon
Galerie
Prestation
Réservation
Paiement
Mes rendez-vous
Favoris
Notifications
Profil
Historique
Avis
```

### Professionnel

```text
Dashboard
Mon salon
Prestations
Employés
Calendrier
Rendez-vous
Clients
Galerie
Promotions
Avis
Revenus
Portefeuille
Retraits
Abonnement
Statistiques
Paramètres
```

### Super Admin

```text
Dashboard
Utilisateurs
Professionnels
Salons
Prestations
Catégories
Réservations
Paiements
Transactions
Commissions
Retraits
Abonnements
Promotions
Avis
Signalements
Statistiques
Administrateurs
Permissions
Paramètres
Logs
```

---

## 35. Dashboard professionnel

Exemple :

```text
Bonjour Karim 👋

Aujourd'hui

12 rendez-vous
8 terminés
3 en attente
1 annulé

Revenus aujourd'hui
85 000 FCFA

Cette semaine
420 000 FCFA

Nouveaux clients
+18
```

---

## 36. Dashboard client

```text
Bonjour Steve 👋

Prochain rendez-vous

KARIM CUT
Aujourd'hui - 15h00
Dégradé
Karim

[Voir le rendez-vous]

Salons recommandés

⭐ KARIM CUT
⭐ LUCRÈCE
⭐ BARBER HOUSE
```

---

## 37. Dashboard Super Admin

```text
KARIM-CUT ADMIN

Utilisateurs       25 420
Professionnels      1 840
Salons                920
Réservations        15 280

CA total
18 500 000 FCFA

Commissions
1 250 000 FCFA

Nouveaux salons
+42

Nouvelles réservations
+580
```

---

## 38. Notifications intelligentes

Exemple de rappel :

```text
Bonjour Steve 👋

Petit rappel :
vous avez un rendez-vous demain à 15h00
chez KARIM CUT.

Prestation : Dégradé
Prix : 4 000 FCFA

À demain !
```

---

## 39. WhatsApp

Une intégration WhatsApp peut être très intéressante au Cameroun.

Exemples :

```text
Nouvelle réservation
        ↓
WhatsApp professionnel
        ↓
"Vous avez reçu une nouvelle réservation..."
```

Et pour le client :

```text
Réservation confirmée
        ↓
WhatsApp
        ↓
Confirmation + date + heure + salon
```

Cette fonctionnalité peut être ajoutée progressivement.

---

## 40. Géolocalisation

KARIM-CUT doit pouvoir permettre :

```text
Ma position
     ↓
Salons proches
     ↓
Distance
     ↓
Disponibilité
```

Exemple :

```text
KARIM CUT
📍 1,2 km
★★★★★ 4.8
Ouvert
```

La localisation précise ne doit être demandée que lorsque nécessaire.

---

## 41. Système de recherche intelligent

À terme, KARIM-CUT peut intégrer une recherche en langage naturel.

Exemple :

> "Je cherche un barber à Douala pour un dégradé samedi après-midi à moins de 5 000 FCFA."

Le système peut filtrer :

```text
Ville = Douala
Prestation = Dégradé
Jour = Samedi
Période = Après-midi
Prix <= 5 000 FCFA
```

Puis afficher les résultats pertinents.

---

## 42. Modèle économique recommandé pour le lancement

Pour le Cameroun, une approche progressive est préférable.

### Phase 1

Gratuit pour attirer les professionnels.

```text
Profil
Prestations
Galerie
Réservations
Calendrier
```

### Phase 2

Abonnement professionnel.

```text
BASIC
PRO
PREMIUM
```

### Phase 3

Paiement intégré.

```text
Réservation
→ Paiement
→ Commission
→ Solde professionnel
```

### Phase 4

Monétisation de la visibilité.

```text
Boost
Publicité
Salon à la une
Promotions sponsorisées
```

---

## 43. Différence que KARIM-CUT doit apporter

Il ne faut pas faire simplement une copie de Booksy.

KARIM-CUT doit être pensé pour le contexte camerounais.

Priorités :

1. Mobile-first ;
2. faible consommation de données ;
3. interface simple ;
4. WhatsApp ;
5. Mobile Money ;
6. recherche par quartier ;
7. galerie de coiffures ;
8. réservation rapide ;
9. paiement au salon ;
10. paiement en ligne progressif ;
11. gestion simple pour les petits salons ;
12. fonctionnement adapté aux professionnels indépendants.

---

## 44. Architecture technique recommandée

Si ton projet est développé avec Laravel :

```text
Frontend
    ↓
Laravel
    ↓
API / Web
    ↓
MySQL
```

Modules :

```text
Authentication
Users
Roles & Permissions
Professionals
Salons
Employees
Services
Bookings
Calendar
Payments
Wallet
Subscriptions
Reviews
Gallery
Promotions
Notifications
Reports
Admin
```

---

## 45. Priorité de développement

Ne développe pas tout en même temps.

### MVP 1

Commencer par :

```text
Authentification
       ↓
Profils
       ↓
Salons
       ↓
Prestations
       ↓
Employés
       ↓
Disponibilités
       ↓
Réservations
       ↓
Dashboard
```

### MVP 2

Ajouter :

```text
Galerie
Avis
Favoris
Notifications
Recherche avancée
Promotions
```

### MVP 3

Ajouter :

```text
Paiements
Portefeuille
Commissions
Retraits
Abonnements
```

### MVP 4

Ajouter :

```text
WhatsApp
Fidélité
Géolocalisation
IA
Marketing
Multi-salons
Analytics avancés
```

---

## 46. Vision finale

KARIM-CUT doit devenir une plateforme où :

```text
CLIENT
  ↓
Cherche une coiffure
  ↓
Découvre des modèles
  ↓
Trouve un professionnel
  ↓
Consulte les prix
  ↓
Choisit une disponibilité
  ↓
Réserve
  ↓
Paie
  ↓
Reçoit ses notifications
  ↓
Se rend au salon
  ↓
Laisse un avis
```

Pendant ce temps :

```text
PROFESSIONNEL
  ↓
Gère son salon
  ↓
Gère ses prestations
  ↓
Gère ses employés
  ↓
Gère son calendrier
  ↓
Reçoit les réservations
  ↓
Gère ses clients
  ↓
Suit ses revenus
  ↓
Développe sa visibilité
```

Et :

```text
SUPER ADMIN
  ↓
Contrôle la plateforme
  ↓
Valide les professionnels
  ↓
Contrôle les transactions
  ↓
Gère les commissions
  ↓
Gère les abonnements
  ↓
Analyse les statistiques
  ↓
Développe le marketplace
```

---

## 47. Identité du projet

**KARIM-CUT** est un projet de plateforme de coiffure et de beauté développé au Cameroun par **Frederic MapleDev**.

**Contact développeur :** 672831054

Le projet doit être conçu dès le départ avec une architecture suffisamment modulaire pour évoluer d'une application de réservation vers une véritable marketplace nationale de la coiffure, du barber et de la beauté.

---

### Principe directeur

> **KARIM-CUT : découvrir, choisir, réserver et gérer les services de coiffure et de beauté depuis une seule plateforme.**

## CAHIER DES CHARGES - PROJET KARIM-CUT

### Marketplace de Services de Salon & Beauté (Coiffure, Barbiers, Esthétique)

---

### 1. STACK TECHNIQUE & ENVIRONNEMENT

- **Backend :** Laravel 12 (PHP 8.2+)
- **Frontend :** Vue 3 (Composition API avec `<script setup>`), Inertia.js
- **Styling :** Tailwind CSS (Design moderne, épuré, mode sombre/clair optionnel)
- **Base de données :** MySQL (`karim_cut_bd`)
- **Authentification & Rôles :** Laravel Breeze (ou Sanctum/Jetstream adapté) avec gestion fine des rôles et middlewares personnalisés.

---

### 2. ARCHITECTURE DES RÔLES & PERMISSIONS

La plateforme gère 4 niveaux d'utilisateurs distincts via un champ `role` (ou table de rôles) sur le modèle `User` :

1. **Super Admin :**
    - Contrôle total de la plateforme.
    - Gestion des administrateurs (création, suppression, droits).
    - Paramètres globaux de la plateforme (taux de commission par défaut, frais de déplacement globaux).
    - Vue globale financière (chiffre d'affaires total, commissions perçues).

2. **Admin :**
    - Modération des prestataires (validation des salons, vérification des documents/diplômes si applicable).
    - Gestion et résolution des litiges entre clients et prestataires.
    - Suivi des commandes/réservations et des statistiques de la marketplace.

3. **Prestataire (Salon / Coiffeur / Barbier) :**
    - Gestion de sa vitrine (nom du salon, description, photos, adresse, géolocalisation).
    - Gestion de ses prestations (tarifs, durée, type de service : en salon ou à domicile).
    - Gestion de ses horaires d'ouverture et de ses indisponibilités.
    - Tableau de bord des réservations : accepter, refuser, ou marquer une commande comme terminée.

4. **Client :**
    - Recherche et géolocalisation des prestataires et prestations.
    - Tunnel de réservation fluide (choix du prestataire, des prestations, de la date/heure, et du mode de service).
    - Tableau de bord personnel : historique des commandes, suivi en temps réel du statut, et possibilité d'annuler une réservation.

---

### 3. MODÈLES DE DONNÉES & BASE DE DONNÉES (MIGRATIONS CLÉS)

- **`users` :** `id`, `name`, `email`, `password`, `role` (super_admin, admin, prestataire, client), `phone`, `adresse`, `timestamps`
- **`prestataires_profiles` :** Profil étendu pour les prestataires relié à `user_id` (`nom_salon`, `bio`, `photo_vitrine`, `accepte_domicile`, `statut_validation` : en_attente, valide, rejete)
- **`services` :** `id`, `prestataire_id`, `nom_service`, `description`, `prix`, `duree_minutes`, `type_service` (salon ou domicile)
- **`commandes` (Réservations) :**
  - `id`, `client_id`, `prestataire_id`
  - `montant` (prix des services)
  - `frais_deplacement` (si applicable)
  - `montant_total` (`montant` + `frais_deplacement`)
  - `commission_plateforme` (calculée selon les settings)
  - `date_rendez_vous` (DATETIME)
  - `statut` (en_attente, acceptee, terminee, annulee)
  - `timestamps`
- **`settings` :** Table clé-valeur pour la configuration dynamique (`commission_rate`, `frais_km_defaut`, etc.)

---

### 4. ROUTES & ESPACES (SECONDE SÉPARATION DES CONCERNS)

- Routes Publiques : `/` (Accueil/Recherche), `/prestataires/{id}` (Vitrine)
- Espace Client : Préfixe `/client/*`, protégé par middleware `role:client`
- Espace Prestataire : Préfixe `/prestataire/*`, protégé par middleware `role:prestataire`
- Espace Admin : Préfixe `/admin/*`, protégé par middleware `role:admin`
- Espace Super Admin : Préfixe `/super-admin/*`, protégé par middleware `role:super_admin`

---

### 5. OBJECTIFS DE DÉVELOPPEMENT (FEUILLE DE ROUTE DE L'IA)

1. **Étape 1 :** Mettre en place les migrations et les modèles Eloquent avec leurs relations (`User`, `PrestataireProfile`, `Service`, `Commande`, `Setting`).
2. **Étape 2 :** Configurer les middlewares de rôles et les redirections post-connexion selon le rôle.
3. **Étape 3 :** Développer l'Espace Admin & Super Admin (Dashboards, gestion des prestataires, KPIs).
4. **Étape 4 :** Développer l'Espace Prestataire (Gestion du planning, des services et des commandes entrantes).
5. **Étape 5 :** Développer le Tunnel de Réservation Client de bout en bout (Recherche, sélection, validation en `en_attente`, et tableau de bord client).
