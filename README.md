# EventManager — Application de Gestion des Événements

Application web Symfony **7.4** de gestion d'événements et de participants, dotée d'un système complet d'authentification et de gestion des rôles, avec une interface moderne basée sur **Bootstrap 5.3.3** et **Bootstrap Icons**.

---

## Table des matières

1. [Fonctionnalités principales](#fonctionnalités-principales)
2. [Stack technique](#stack-technique)
3. [Architecture du projet](#architecture-du-projet)
4. [Modèle de données (Entités & Relations)](#modèle-de-données-entités--relations)
5. [Authentification, Sécurité & Rôles](#authentification-sécurité--rôles)
6. [Liste complète des routes](#liste-complète-des-routes)
7. [Installation & Configuration](#installation--configuration)
8. [Utilisation & Gestion des comptes](#utilisation--gestion-des-comptes)
9. [Commandes utiles](#commandes-utiles)

---

## Fonctionnalités principales

### Gestion des Événements (`Event`)
- **Liste & Recherche** : affichage de tous les événements avec recherche par **nom** ou **lieu** (`EventRepository::recherche()`).
- **Consultation détaillée** : vue dédiée affichant les informations complètes de l'événement, son image et la **liste de tous ses participants inscrits**.
- **Création** : formulaire avec upload d'image optionnel (stockée dans `public/uploads/events/`).
- **Modification** : mise à jour de tous les champs de l'événement et remplacement éventuel de l'image.
- **Suppression** : suppression protégée par jeton CSRF entraînant la suppression en cascade des participants associés.

### Gestion des Participants (`Participant`)
- **Liste & Recherche** : affichage des participants avec recherche par **nom**, **email** ou **nom de l'événement associé** (`ParticipantRepository::recherche()`).
- **Inscription / Ajout** : association d'un participant à un événement existant avec statut *Organisateur* (`Oui` / `Non`).
- **Détails** : fiche de profil complète d'un participant avec lien vers l'événement associé.
- **Modification & Suppression** : édition complète d'un participant et suppression sécurisée par jeton CSRF.

### Espace Utilisateur, Administration & Sécurité
- **Inscription** (`/registration`) avec hachage sécurisé du mot de passe (`UserPasswordHasherInterface`) et validation d'unicité de l'email.
- **Connexion / Déconnexion** (`/login`, `/logout`) via un authenticator personnalisé (`LoginFormAuthenticator`).
- **Redirection intelligente selon le rôle** :
  - `ROLE_ADMIN` → Tableau de bord administrateur (`/admin/dashboard`)
  - `ROLE_USER` → Espace utilisateur (`/home`)
- **Contrôle d'accès** par route (`^/admin` réservé aux administrateurs, `^/home` réservé aux utilisateurs connectés).

---

## Stack technique

| Composant | Technologie / Version |
| :--- | :--- |
| **Langage** | PHP `>= 8.2` |
| **Framework** | Symfony `7.4.*` |
| **ORM / BDD** | Doctrine ORM `^3.8`, Doctrine Bundle `^2.19`, MySQL / MariaDB |
| **Sécurité** | `symfony/security-bundle` `7.4.*`, `symfony/security-csrf` `7.4.*` |
| **Formulaires & Validation** | `symfony/form` `7.4.*`, `symfony/validator` `7.4.*` |
| **Moteur de templates** | Twig (`symfony/twig-bundle` `7.4.*`) |
| **Interface UI** | Bootstrap `5.3.3` (CDN) & Bootstrap Icons `1.11.3` (CDN) |

---

## Architecture du projet

```text
gestion_evenements/
├── config/
│   ├── bundles.php                  # Déclaration des bundles Symfony (SecurityBundle, Doctrine, Twig...)
│   ├── routes.yaml                  # Chargement automatique des routes par attributs
│   ├── packages/
│   │   ├── csrf.yaml                # Protection CSRF stateless (submit, authenticate, logout)
│   │   ├── doctrine.yaml            # Configuration ORM et mapping des entités
│   │   ├── security.yaml            # Hashers, provider User, firewall main et access_control
│   │   └── twig.yaml                # Configuration Twig
│   └── routes/
│       └── security.yaml            # Route de déconnexion (app_logout)
├── public/
│   ├── index.php                    # Point d'entrée HTTP
│   └── uploads/
│       └── events/                  # Images uploadées pour les événements
├── src/
│   ├── Controller/
│   │   ├── EventController.php      # CRUD + recherche + consultation (show) des événements
│   │   ├── ParticipantController.php# CRUD + recherche + détails des participants
│   │   ├── HomeController.php       # Racine (/), Espace utilisateur (/home), Dashboard admin (/admin/dashboard)
│   │   └── RegistrationController.php # Inscription, profil utilisateur, login et logout
│   ├── Entity/
│   │   ├── Event.php                # Entité Événement
│   │   ├── Participant.php          # Entité Participant (ManyToOne vers Event)
│   │   └── User.php                 # Entité Utilisateur (UserInterface, PasswordAuthenticatedUserInterface)
│   ├── Form/
│   │   ├── EventType.php            # Formulaire Événement (avec champ FileType non mappé pour l'image)
│   │   ├── ParticipantType.php      # Formulaire Participant (avec EntityType vers Event)
│   │   └── UserType.php             # Formulaire d'inscription utilisateur (email + plainPassword)
│   ├── Repository/
│   │   ├── EventRepository.php      # Méthode recherche(?string $critere)
│   │   ├── ParticipantRepository.php# Méthode recherche(?string $critere) avec jointure sur Event
│   │   └── UserRepository.php       # Repository des utilisateurs
│   ├── Security/
│   │   └── LoginFormAuthenticator.php # Authentification par formulaire et redirection par rôle
│   └── Kernel.php
├── templates/
│   ├── base.html.twig               # Layout principal Bootstrap 5 (navbar dynamique, alertes flash, footer)
│   ├── admin/
│   │   └── dashboard.html.twig      # Tableau de bord administrateur (statistiques et aperçu des événements)
│   ├── home/
│   │   └── index.html.twig          # Espace utilisateur connecté
│   ├── event/
│   │   ├── index.html.twig          # Liste des événements + barre de recherche
│   │   ├── add.html.twig            # Création d'un événement
│   │   ├── edit.html.twig           # Modification d'un événement
│   │   └── show.html.twig           # Détails d'un événement + liste de ses participants
│   ├── participant/
│   │   ├── index.html.twig          # Liste des participants + barre de recherche
│   │   ├── add.html.twig            # Ajout d'un participant
│   │   ├── edit.html.twig           # Modification d'un participant
│   │   └── show.html.twig           # Fiche détaillée d'un participant
│   └── registration/
│       ├── form.html.twig           # Formulaire d'inscription
│       ├── login.html.twig          # Formulaire de connexion
│       └── show.html.twig           # Récapitulatif du compte créé
├── .env                             # Variables d'environnement (APP_ENV, DATABASE_URL)
├── composer.json                    # Dépendances PHP/Symfony
└── compose.yaml                     # Configuration Docker optionnelle (base de données)
```

---

## Modèle de données (Entités & Relations)

### `Event` (`event`)
| Champ | Type | Contraintes / Remarques |
| :--- | :--- | :--- |
| `id` | `int` | Clé primaire auto-incrémentée |
| `nomEvent` | `string (255)` | Nom de l'événement |
| `lieu` | `string (255)` | Lieu de l'événement |
| `dateAt` | `DateTimeImmutable` | Date de l'événement |
| `cout` | `float` | Coût d'inscription (en DT) |
| `image` | `string (255)`, nullable | Nom du fichier stocké dans `public/uploads/events/` |
| `participants` | `Collection<Participant>` | Relation `OneToMany` (`mappedBy: 'event'`) |

### `Participant` (`participant`)
| Champ | Type | Contraintes / Remarques |
| :--- | :--- | :--- |
| `id` | `int` | Clé primaire auto-incrémentée |
| `nomParticipant` | `string (255)` | Nom complet du participant |
| `email` | `string (255)` | Adresse email |
| `bornAt` | `DateTimeImmutable` | Date de naissance |
| `isOrganisateur` | `bool` | Indique si le participant est organisateur |
| `event` | `Event` | Relation `ManyToOne` (`nullable: false`, `onDelete: 'CASCADE'`) |

### `User` (`user`)
| Champ | Type | Contraintes / Remarques |
| :--- | :--- | :--- |
| `id` | `int` | Clé primaire auto-incrémentée |
| `email` | `string (180)` | Unique, identifiant de connexion (`#[UniqueEntity]`, `#[Assert\Email]`) |
| `roles` | `json` | Rôles de l'utilisateur (`['ROLE_USER']` par défaut) |
| `password` | `string` | Mot de passe haché (`auto`) |
| `plainPassword` | `?string` | Propriété non persistée utilisée pour le formulaire (`min: 4` caractères) |

---

## Authentification, Sécurité & Rôles

La configuration se trouve dans `config/packages/security.yaml` :
- **Provider** : `app_user_provider` basé sur l'entité `App\Entity\User` via la propriété `email`.
- **Authenticator** : `App\Security\LoginFormAuthenticator` (champs POST `_username` et `_password`).
- **Déconnexion** : route `app_logout` (`/logout`), redirigeant vers `/login`.
- **Règles d'accès (`access_control`)** :
  - `^/admin` → `ROLE_ADMIN`
  - `^/home` → `ROLE_USER`
  - `^/login` → `PUBLIC_ACCESS`
  - `^/registration` → `PUBLIC_ACCESS`

---

## Liste complète des routes

| Nom de route | Méthode(s) | Chemin | Description |
| :--- | :--- | :--- | :--- |
| `app_root` | `ANY` | `/` | Redirige vers `event_index` (`/event/`) |
| `app_home` | `ANY` | `/home` | Espace utilisateur connecté (`ROLE_USER`) |
| `admin_dashboard` | `ANY` | `/admin/dashboard` | Tableau de bord administrateur (`ROLE_ADMIN`) |
| `event_index` | `ANY` | `/event/` | Liste et recherche des événements |
| `event_add` | `ANY` | `/event/add` | Formulaire d'ajout d'un événement |
| `event_show` | `ANY` | `/event/{id}` | Détails d'un événement et liste de ses participants |
| `event_editAll` | `ANY` | `/event/editAll/{id}` | Modification d'un événement |
| `event_delete` | `ANY` | `/event/delete/{id}` | Suppression d'un événement (validation CSRF) |
| `participant_index` | `GET\|POST` | `/participant/` | Liste et recherche des participants |
| `participant_add` | `GET\|POST` | `/participant/add` | Formulaire d'ajout d'un participant |
| `participant_show` | `GET` | `/participant/show/{id}` | Détails d'un participant |
| `participant_edit` | `GET\|POST` | `/participant/edit/{id}` | Modification d'un participant |
| `participant_delete` | `POST` | `/participant/delete/{id}` | Suppression d'un participant (validation CSRF) |
| `app_registration` | `ANY` | `/registration` | Inscription d'un nouvel utilisateur |
| `show` | `ANY` | `/show/{id}` | Affichage du compte utilisateur créé |
| `app_login` | `ANY` | `/login` | Page de connexion |
| `app_logout` | `ANY` | `/logout` | Déconnexion |

---

## Installation & Configuration

### 1. Prérequis
- **PHP** `>= 8.2` avec extensions `ctype`, `iconv`, `pdo_mysql`
- **Composer** (ou le fichier `composer.phar` inclus à la racine)
- **MySQL** ou **MariaDB** (ex. via XAMPP)

### 2. Cloner le dépôt et installer les dépendances
```bash
git clone <url-du-depot> gestion_evenements
cd gestion_evenements
composer install
# ou avec le phar local :
php composer.phar install
```

### 3. Configurer la base de données
Dans le fichier `.env` (ou `.env.local`), vérifier/adapter la variable `DATABASE_URL` :
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/ProjectDB?serverVersion=8.0&charset=utf8mb4"
```
*(Si vous utilisez MariaDB 10.4 sous XAMPP, vous pouvez également utiliser `serverVersion=10.4.32-MariaDB`.)*

### 4. Créer la base de données et les tables
```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:update --force
```

### 5. Vérifier le dossier d'upload
Assurez-vous que le dossier suivant existe et est accessible en écriture par le serveur web :
```text
public/uploads/events/
```

### 6. Lancer l'application
- **Via le serveur PHP intégré** (dans `gestion_evenements/`) :
  ```bash
  php -S 127.0.0.1:8000 -t public
  ```
  Puis ouvrir : `http://127.0.0.1:8000`
- **Via XAMPP (Apache)** :
  Démarrer Apache et MySQL dans XAMPP Control Panel, puis ouvrir :
  `http://localhost/gestion_evenements/public/`

---

## Utilisation & Gestion des comptes

1. **Créer un compte utilisateur** : accéder à `/registration`, saisir un email et un mot de passe (min. 4 caractères). L'utilisateur reçoit par défaut `ROLE_USER`.
2. **Se connecter en tant qu'utilisateur** : accéder à `/login` → redirection automatique vers `/home`.
3. **Promouvoir un utilisateur en administrateur (`ROLE_ADMIN`)** :
   ```sql
   UPDATE user SET roles = '["ROLE_ADMIN"]' WHERE email = 'admin@example.com';
   ```
   Lors de la prochaine connexion sur `/login`, l'administrateur est redirigé vers `/admin/dashboard`.

---

## Commandes utiles

```bash
# Lister toutes les routes enregistrées
php bin/console debug:router

# Vérifier la syntaxe de tous les templates Twig
php bin/console lint:twig templates

# Vider le cache Symfony
php bin/console cache:clear

# Vérifier le mapping Doctrine
php bin/console doctrine:schema:validate
```
