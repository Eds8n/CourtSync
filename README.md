# CourtSync

Projet étudiant développé avec Laravel 12 pour consulter et gérer des terrains sportifs.

Le domaine prévoit également la planification de matchs et la publication de récits. Ces deux fonctionnalités restent à compléter.

## Application en ligne

- Site : https://courtsync-cpzu.onrender.com
- Interface Vue : https://courtsync-cpzu.onrender.com/app
- API publique : https://courtsync-cpzu.onrender.com/api/terrains
- Vérification de santé : https://courtsync-cpzu.onrender.com/up

## Fonctionnalités

- Consultation publique des terrains et de leurs détails.
- Liste paginée à raison de 10 terrains par page.
- Recherche asynchrone par nom ou adresse, limitée à 8 résultats.
- Ajout, modification et suppression des terrains réservés aux administrateurs.
- Téléversement, remplacement et suppression des images.
- Inscription avec validation Google reCAPTCHA côté serveur.
- Connexion et déconnexion avec authentification par session.
- Rôles `joueur` et `admin`.
- Page « Mon compte » affichant uniquement les terrains de l’utilisateur connecté.
- Choix de langue français ou anglais conservé en session.
- API JSON avec authentification par jetons Laravel Sanctum.
- Interface Vue pour consulter la liste et le détail des terrains.

## État des récits utilisateurs

- [x] US-01 : consulter la liste et les détails des terrains.
- [ ] US-02 : créer et planifier des matchs.
- [ ] US-03 : publier des récits de jeu.
- [x] US-04 : s’inscrire, se connecter et consulter son compte.

La page `/recits` présente les récits utilisateurs du projet. Elle ne constitue pas encore une fonctionnalité de publication de récits.

## Architecture technique

- Laravel 12 et PHP 8.2.
- Eloquent et vues Blade.
- Vue 3, Vue Router et Axios.
- Vite pour compiler les ressources frontend.
- Apache avec `mod_rewrite`.
- MySQL 8.4 en local et MySQL 8.0 en production.
- Docker et Docker Compose.
- PHPUnit avec SQLite en mémoire pour les tests.
- GitHub Actions pour compiler le frontend, construire l’image et exécuter les tests.
- Render pour héberger l’application.
- filess.io pour la base MySQL de production.
- Supabase Storage pour les images de production.

## Démarrage local

### Prérequis

- Git.
- Docker Desktop démarré.
- Un fichier `.env` configuré pour l’environnement Docker.
- Des clés Google reCAPTCHA pour essayer l’inscription réelle.

### Installation

Cloner le dépôt :

```bash
git clone https://github.com/Eds8n/CourtSync.git
cd CourtSync
```

Créer le fichier de configuration :

```bash
cp .env.example .env
```

Configurer les paramètres MySQL conformément au fichier `compose.yaml`.

Depuis le conteneur de l’application, le serveur MySQL est accessible avec :

```dotenv
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
```

Les valeurs de `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` et `DB_ROOT_PASSWORD` doivent correspondre à la configuration Docker Compose.

Configurer également :

```dotenv
APP_URL=http://localhost:8080
SANCTUM_STATEFUL_DOMAINS=localhost:8080
PUBLIC_DISK_DRIVER=local
SESSION_SECURE_COOKIE=false
```

Renseigner les clés reCAPTCHA correspondant aux paramètres de `config/services.php` :

```dotenv
RECAPTCHA_SITE_KEY=
RECAPTCHA_SECRET_KEY=
```

Ces clés sont nécessaires pour l’inscription réelle. Les secrets ne doivent pas être publiés dans Git.

Construire et démarrer l’application et la base :

```bash
docker compose up --build -d app
```

Initialiser l’application :

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan storage:link
```

Installer les dépendances frontend et compiler les ressources :

```bash
docker compose run --rm node npm ci
docker compose run --rm node npm run build
```

L’application est accessible aux adresses suivantes :

- Site Blade : http://localhost:8080
- Interface Vue : http://localhost:8080/app

Si le lien de stockage existe déjà, il n’est pas nécessaire de le recréer.

### Arrêt

```bash
docker compose stop
```

## Données et permissions

Les principales tables du domaine sont :

- `users` : comptes et rôles.
- `terrains` : informations du terrain, image et référence au créateur.
- `matchs` : données prévues pour les rencontres sportives.
- `recits` : données prévues pour les expériences de jeu.

Un nouveau compte reçoit le rôle `joueur`. Envoyer un rôle `admin` dans le formulaire d’inscription ne permet pas d’obtenir ce rôle.

La consultation des terrains est publique.

Les routes Web de gestion sont protégées par les middlewares `auth` et `EnsureAdmin`. Une policy intervient également pour les modifications et suppressions.

Les écritures API nécessitent une authentification Sanctum et les permissions d’un administrateur.

## Routes Web principales

| Méthode | Adresse | Accès |
| --- | --- | --- |
| GET | `/terrains` | Public |
| GET | `/terrains/{terrain}` | Public |
| GET | `/recherche/terrains?q=terme` | Public |
| GET | `/terrains/create` | Administrateur |
| POST | `/terrains` | Administrateur |
| GET | `/terrains/{terrain}/edit` | Administrateur |
| PUT/PATCH | `/terrains/{terrain}` | Administrateur |
| DELETE | `/terrains/{terrain}` | Administrateur |
| DELETE | `/terrains/{terrain}/image` | Administrateur |
| GET/POST | `/inscription` | Visiteur non connecté |
| GET/POST | `/connexion` | Visiteur non connecté |
| POST | `/deconnexion` | Utilisateur connecté |
| GET | `/compte` | Utilisateur connecté |
| GET | `/administration` | Administrateur |
| POST | `/langue` | Public |
| GET | `/app` et ses sous-pages | Public |

## Chapitre 10 — Tests et intégration continue

### Exécuter les tests

Toute la suite :

```bash
docker compose exec app php artisan test
```

Un fichier précis :

```bash
docker compose exec app php artisan test tests/Feature/CreationTerrainTest.php
```

Dernière exécution locale de la suite complète : **83 tests réussis et 344 assertions**, incluant les tests API et les deux tests d’exemple de Laravel.

### Scénarios vérifiés

| Fichier | Principales vérifications |
| --- | --- |
| `ConsultationTerrainTest` | Consultation d’un terrain et réponse 404 |
| `CreationTerrainTest` | Création, champs invalides et permissions |
| `GestionTerrainTest` | Modification, suppression, permissions et conservation des données après refus |
| `TerrainImageTest` | Téléversement, validation, remplacement et suppression des fichiers |
| `InscriptionTest` | Inscription, validation, doublons, rôle et réponses reCAPTCHA |
| `AuthentificationTest` | Connexion, déconnexion et isolation des données du compte |
| `RechercheTerrainTest` | Liste, pagination, recherche, limite et paramètres invalides |
| `TerrainApiTest` | Lecture publique, pagination, CRUD, validation, permissions et images |
| `AuthentificationApiTest` | Connexion API, utilisation, expiration et révocation des jetons, limitation des tentatives |

### Isolation

Les tests utilisant la base de données emploient `RefreshDatabase` avec SQLite en mémoire.

Les appels reCAPTCHA sont simulés avec `Http::fake()`. Les requêtes HTTP externes non prévues sont bloquées avec `Http::preventStrayRequests()`.

Le stockage public est simulé avec `Storage::fake('public')`. Les notifications sont également simulées.

Les tests ne nécessitent donc pas les identifiants des services de production.

### Démarche de validation

Les scénarios couvrent les cas de réussite et les échecs pertinents :

- Données invalides.
- Absence d’authentification.
- Permission insuffisante.
- Ressource inexistante.
- Échec d’un service externe.
- Fichiers invalides.

Les tests d’écriture refusée vérifient également que les données concernées restent intactes.

### GitHub Actions

Le workflow `.github/workflows/ci.yml` est configuré pour chaque push et chaque pull request afin de :

1. Récupérer le code du commit.
2. Installer les dépendances frontend et compiler les ressources avec Vite.
3. Construire l’image Docker de vérification.
4. Vérifier la syntaxe des fichiers PHP.
5. Exécuter la suite de tests.

Le résultat distant est consultable dans l’onglet **Actions** du dépôt GitHub.

## Chapitre 11 — API

L’API utilise Laravel Sanctum avec des jetons Bearer valables 24 heures.

Les lectures des terrains sont publiques. Les écritures nécessitent un compte administrateur.

Les clients doivent transmettre l’en-tête :

```http
Accept: application/json
```

Les requêtes utilisant un jeton doivent également transmettre :

```http
Authorization: Bearer VOTRE_JETON
```

### Routes API

| Méthode | Route | Résultat attendu |
| --- | --- | --- |
| POST | `/api/connexion` | 200 avec jeton |
| GET | `/api/user` | 200 avec profil si authentifié |
| POST | `/api/deconnexion` | 200 et révocation du jeton utilisé |
| GET | `/api/terrains` | 200 avec pagination |
| GET | `/api/terrains/{terrain}` | 200 ou 404 |
| POST | `/api/terrains` | 201 |
| PUT | `/api/terrains/{terrain}` | 200 |
| PATCH | `/api/terrains/{terrain}` | 200 |
| DELETE | `/api/terrains/{terrain}` | 204 |

Les écritures peuvent retourner :

- `401` : authentification absente ou invalide.
- `403` : permission insuffisante.
- `404` : terrain inexistant.
- `422` : données invalides.

`PUT` exige les champs obligatoires du terrain. `PATCH` permet une modification partielle.

### Collection Postman

Importer :

```text
testpostman/CourtSync.postman_collection.json
```

Configurer localement les variables :

- `email`
- `password`
- `token`

Obtenir le jeton avec la requête de connexion, puis utiliser sa valeur dans `token`.

Utiliser l’identifiant retourné par la création pour consulter, modifier et supprimer le terrain de démonstration.

Pour tester la production, remplacer la base d’adresse locale `http://localhost:8080` par :

```text
https://courtsync-cpzu.onrender.com
```

Aucun mot de passe ni jeton réel ne doit être enregistré dans la collection partagée.

### Tests API

```bash
docker compose exec app php artisan test tests/Feature/TerrainApiTest.php
docker compose exec app php artisan test tests/Feature/AuthentificationApiTest.php
```

## Chapitre 12 — Interface Vue

La SPA est accessible aux adresses suivantes :

- Local : http://localhost:8080/app
- Production : https://courtsync-cpzu.onrender.com/app

### Fonctionnalités

- Liste des terrains provenant de l’API, avec pagination.
- Détail d’un terrain avec navigation Vue Router.
- Affichage du chargement, des erreurs et d’une liste vide.
- Pages pour un terrain inexistant et une adresse inconnue.
- Reconnaissance du compte connecté grâce à la session Laravel et Sanctum.
- Prise en charge des accès directs et de l’actualisation du navigateur.
- Compilation du frontend dans GitHub Actions avant les vérifications PHP.

Les pages Blade restent accessibles.

Les formulaires Vue du bonus ne sont pas inclus.

### Compiler le frontend

```bash
docker compose up -d app
docker compose run --rm node npm ci
docker compose run --rm node npm run build
```

### Vérifications manuelles de la SPA

- Ouvrir `/app`.
- Consulter un terrain existant.
- Changer de page dans la liste lorsque plusieurs pages sont disponibles.
- Actualiser une page de détail.
- Consulter un identifiant de terrain inexistant.
- Consulter une adresse inconnue sous `/app`.
- Vérifier la reconnaissance du compte après une connexion sur le site.

## Chapitre 13 — Déploiement en production

### Hébergement

- Render exécute l’application avec `Dockerfile.prod`.
- Une étape Node compile les ressources Vue avec Vite.
- L’image finale utilise PHP et Apache avec les dépendances Composer de production.
- filess.io héberge la base MySQL de production.
- Supabase Storage conserve les images dans le bucket public `terrains`.

Les comptes et les terrains sont conservés dans la base externe.

Les images sont stockées séparément du conteneur Render et restent disponibles après un redéploiement.

### Configuration

Les variables de production sont configurées dans Render.

Les secrets ne sont pas enregistrés dans Git.

Principaux paramètres :

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://courtsync-cpzu.onrender.com

DB_CONNECTION=mysql

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=courtsync-cpzu.onrender.com

CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
LOG_LEVEL=warning

PUBLIC_DISK_DRIVER=s3
AWS_BUCKET=terrains
```

Variables à renseigner avec les valeurs propres à l’environnement :

- `APP_KEY`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `RECAPTCHA_SITE_KEY`
- `RECAPTCHA_SECRET_KEY`
- `AWS_ACCESS_KEY_ID`
- `AWS_SECRET_ACCESS_KEY`
- `AWS_DEFAULT_REGION`
- `AWS_ENDPOINT`
- `AWS_URL`

`AWS_ENDPOINT` correspond à l’endpoint S3 du projet Supabase.

`AWS_URL` correspond à l’adresse publique du bucket `terrains`.

La clé `APP_KEY` doit rester stable entre les redéploiements.

Le fichier `.env` local reste indépendant de la production.

### Construire et vérifier l’image de production

```bash
docker build -f Dockerfile.prod -t courtsync-prod .
docker run --rm courtsync-prod composer check-platform-reqs --no-dev
docker run --rm courtsync-prod sh -n docker/entrypoint-prod.sh
```

La vérification `sh -n` n’affiche rien lorsque la syntaxe du script est correcte.

### Démarrage du conteneur

Le script `docker/entrypoint-prod.sh` :

1. Adapte le port Apache à la variable `PORT`.
2. Applique les migrations avec `php artisan migrate --force`.
3. Crée le lien de stockage local s’il est absent.
4. Lance Apache.

Aucune réinitialisation de la base de production n’est effectuée.

### Déploiement continu

Le fichier `render.yaml` décrit le service Render.

Le déploiement automatique suit la branche `main` après la réussite des vérifications CI, avec `autoDeployTrigger: checksPass`.

Un redéploiement manuel est également possible depuis le service Render.

### Vérifications réalisées en production

- Inscription avec reCAPTCHA.
- Connexion et déconnexion.
- Consultation du compte.
- Changement de langue.
- Refus de création d’un terrain pour un joueur.
- Création d’un terrain avec un compte administrateur.
- Téléversement et affichage d’une photo.
- Conservation du compte, du terrain et de sa photo après un redéploiement manuel.

### Journaux et diagnostic

Les journaux de l’application sont envoyés vers la sortie standard d’erreur et consultables dans Render.

En cas d’erreur :

1. Consulter les logs du service.
2. Reproduire l’action concernée.
3. Examiner la nouvelle entrée `production.ERROR`.
4. Corriger la configuration ou le code, puis redéployer.

`APP_DEBUG` reste désactivé en production.

Les secrets et les informations personnelles doivent être masqués avant de partager des journaux.

### Retour à une version précédente

Redéployer un commit précédemment validé depuis Render.

La base MySQL et les images sont conservées séparément de l’application.

Un retour du code ne supprime pas les migrations déjà appliquées : leur compatibilité doit être vérifiée avant le retour.

## Limites connues

- La création et la planification de matchs restent à compléter.
- La publication de récits de jeu reste à compléter.
- Les formulaires Vue du bonus ne sont pas inclus.
- La suite automatisée simule reCAPTCHA et le stockage ; les connexions réelles aux services externes sont vérifiées séparément en production.