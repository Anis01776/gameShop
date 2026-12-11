# GameShop

GameShop est une application web transactionnelle de vente de jeux vidéo. Elle permet aux visiteurs de consulter un catalogue de jeux, aux membres d'acheter des jeux et de partager leurs avis, et aux gestionnaires d'administrer le catalogue et de modérer les avis.

## Fonctionnalités

- Consultation et recherche de jeux vidéo.
- Inscription avec reCAPTCHA, connexion et vérification du courriel.
- Gestion du compte, du panier et des jeux achetés.
- Paiement en dollars canadiens avec Stripe.
- Ajout, modification et suppression de ses avis par un membre.
- Gestion des jeux, des images, des réductions et modération des avis par un gestionnaire.
- Expiration automatique des réductions.
- Interface disponible en français et en anglais.
- Application Vue.js et API REST sécurisée avec Laravel Sanctum pour les opérations protégées.

## Prérequis

- Git (pour récupérer le dépôt).
- Docker Desktop ou Docker Engine avec Docker Compose v2.
- Une connexion Internet pour télécharger les dépendances et utiliser les services externes.

Les conteneurs Docker fournissent les logiciels suivants :

- PHP 8.2 et Apache ;
- Laravel 12 et Composer 2 ;
- MySQL 8.4 ;
- Node.js 26 et npm ;
- Vue.js 3 et Vite 7 (installés avec npm).

Il n'est donc pas nécessaire d'installer PHP, Apache, MySQL, Composer ou Node.js directement sur la machine.

## Installation

### 1. Récupérer le projet

Cloner le dépôt Git du projet ou télécharger son archive ZIP et l'extraire. Ouvrir un terminal à la racine du projet, au même niveau que `compose.yaml`, `composer.json` et `artisan`.

### 2. Créer le fichier de configuration

Copier `.env.example` vers `.env`.

Sous Linux ou macOS :

```bash
cp .env.example .env
```

Sous Windows (PowerShell) :

```powershell
Copy-Item .env.example .env
```

Adapter les valeurs suivantes dans `.env` avant de démarrer les conteneurs :

```dotenv
APP_NAME=GameShop
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8080
SANCTUM_STATEFUL_DOMAINS=localhost:8080

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=demo_webtransac_laravel
DB_USERNAME=user-docker
DB_PASSWORD=mot_de_passe_local_a_choisir
DB_ROOT_PASSWORD=mot_de_passe_root_a_choisir

ADMIN_NAME=Gestionnaire
ADMIN_EMAIL=gestionnaire@example.com
ADMIN_PASSWORD=mot_de_passe_admin_a_choisir

UPLOADS_DISK=public
MAIL_MAILER=log
```

Les mots de passe ci-dessus sont des exemples à remplacer par des valeurs locales. Conserver les autres variables de `.env.example` et configurer les services externes selon la section **Configuration**.

### 3. Construire et démarrer les conteneurs

```bash
docker compose up -d --build app db
```

Le conteneur MySQL crée automatiquement la base de données à partir des variables `DB_*` lors de sa première initialisation. Le service Apache est déjà configuré dans `docker/apache-vhost.conf` : sa racine web est le dossier `public/` de Laravel. Aucune configuration Apache manuelle n'est nécessaire.

### 4. Installer les dépendances PHP et initialiser Laravel

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

Les migrations créent les tables de la base de données. Le seeder crée un compte gestionnaire à partir des variables `ADMIN_*`, 12 jeux publiés, un jeu non publié et des avis de démonstration. Le compte gestionnaire est déjà vérifié et permet de tester les fonctionnalités d'administration.

Si Laravel signale un problème de permissions sur les fichiers sous Linux, exécuter :

```bash
docker compose exec app chown -R www-data:www-data storage bootstrap/cache
```

### 5. Construire les ressources frontales

```bash
docker compose --profile frontend run --rm node npm ci
docker compose --profile frontend run --rm node npm run build
```

## Démarrage

Démarrer tous les services principaux, y compris le planificateur Laravel chargé de faire expirer les réductions :

```bash
docker compose up -d
```

Ouvrir l'application dans un navigateur :

| Interface | Adresse |
| --- | --- |
| Site principal (Laravel Blade) | http://localhost:8080/ |
| Application Vue.js | http://localhost:8080/app |
| API REST (catalogue) | http://localhost:8080/api/jeux |
| Vérification de l'état de l'application | http://localhost:8080/up |

Pour se connecter en tant que gestionnaire, utiliser l'adresse courriel et le mot de passe définis dans `ADMIN_EMAIL` et `ADMIN_PASSWORD` lors de l'installation.

Pour arrêter les conteneurs sans supprimer la base de données :

```bash
docker compose down
```

## Compilation

Le projet utilise Vite pour compiler les ressources JavaScript, CSS et Vue.js. Après une modification de ces ressources, reconstruire les fichiers avec :

```bash
docker compose --profile frontend run --rm node npm run build
```

Les fichiers compilés sont générés dans `public/build/`. Si les dépendances JavaScript ont changé, exécuter également `npm ci` dans le conteneur Node avant la compilation.

## Tests

Les tests automatisés utilisent PHPUnit et se trouvent dans `tests/Unit/` et `tests/Feature/`.

Pour exécuter l'ensemble des tests :

```bash
docker compose exec app php artisan test
```

Les tests couvrent notamment l'authentification, l'inscription, la vérification du courriel, le catalogue, la recherche, la gestion des jeux et des images, les réductions, les avis et leur modération, le panier, les achats et l'API.

La configuration `phpunit.xml` utilise une base SQLite en mémoire pour les tests, indépendamment de la base MySQL de développement.

## Configuration

Le fichier `.env.example` contient les variables de configuration à utiliser comme modèle. Le fichier `.env` contient les valeurs propres à l'environnement local et ne doit jamais être ajouté au dépôt Git.

| Variables | Utilité |
| --- | --- |
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Configuration générale de l'application. |
| `APP_KEY` | Clé Laravel générée avec `php artisan key:generate`. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Connexion et initialisation de MySQL. |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Création du compte gestionnaire par le seeder. |
| `SANCTUM_STATEFUL_DOMAINS` | Domaines de confiance pour l'authentification par session de l'API. |
| `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY` | Protection du formulaire d'inscription avec Google reCAPTCHA. |
| `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` | Paiement Stripe et vérification de la signature des webhooks. |
| `MAIL_MAILER`, `BREVO_API_KEY`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Envoi des courriels de vérification. |
| `UPLOADS_DISK` | Stockage des images sur le disque local `public` ou sur un service S3. |

### reCAPTCHA

Configurer les clés d'un reCAPTCHA v2 de type case à cocher autorisé pour `localhost` afin de pouvoir créer des comptes depuis le formulaire d'inscription. Les valeurs d'exemple ne permettent pas une inscription réelle.

### Courriels

En développement, `MAIL_MAILER=log` permet de récupérer les liens de vérification dans `storage/logs/laravel.log`, sans envoyer de véritable courriel.

Pour envoyer les courriels avec Brevo, définir `MAIL_MAILER=brevo`, une clé `BREVO_API_KEY` valide et une adresse d'expéditeur autorisée dans `MAIL_FROM_ADDRESS`.

### Stripe

Utiliser une clé secrète Stripe en mode test pour effectuer des achats sans paiement réel.

Pour tester les webhooks en local, installer Stripe CLI, se connecter avec `stripe login`, puis exécuter dans un autre terminal :

```bash
stripe listen --forward-to http://localhost:8080/stripe/webhook
```

Reporter le secret de signature fourni par Stripe CLI dans `STRIPE_WEBHOOK_SECRET`. Le projet traite les événements `checkout.session.completed` et `checkout.session.async_payment_succeeded`.

Après une modification de `.env`, vider le cache de configuration et redémarrer le planificateur si celui-ci est actif :

```bash
docker compose exec app php artisan config:clear
docker compose restart scheduler
```

### Stockage des images

En local, `UPLOADS_DISK=public` utilise `storage/app/public/` et le lien symbolique `public/storage` créé lors de l'installation.

Pour un stockage compatible S3, définir `UPLOADS_DISK=s3` et renseigner les variables `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL` et `AWS_USE_PATH_STYLE_ENDPOINT` selon le service utilisé.

## Déploiement

Le dépôt contient `render.yaml` et `Dockerfile.prod` pour le déploiement sur Render. L'image de production compile les ressources frontales et installe les dépendances PHP nécessaires. Le script de démarrage applique les migrations et lance le planificateur Laravel.

En production, configurer les variables d'environnement dans Render, utiliser une base MySQL accessible, définir `APP_ENV=production`, `APP_DEBUG=false` et une `APP_URL` correspondant au site hébergé. Renseigner également les paramètres de Brevo, du stockage S3, de reCAPTCHA et de Stripe. Le webhook Stripe doit pointer vers `/stripe/webhook` sur le domaine hébergé.

## Réinitialisation de la base de données (développement uniquement)

Pour supprimer les tables, les recréer et réinsérer les données de démonstration :

```bash
docker compose exec app php artisan migrate:fresh --seed
```

**Attention : cette commande supprime toutes les données de la base de données ciblée, y compris les comptes, jeux, avis et achats. Ne jamais l'exécuter sur la base de production.**
