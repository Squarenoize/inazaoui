# Ina Zaoui

Application web de galerie et de gestion de portfolio développée avec Symfony.
Elle propose une partie publique ainsi qu'un espace d'administration permettant
de gérer les albums, les médias et les comptes invités.

## Fonctionnalités

- Consultation du portfolio, des albums et des photographies publiques.
- Présentation de l'artiste et de ses invités.
- Gestion des médias par les administrateurs et les utilisateurs invités.
- Gestion des albums par les administrateurs.
- Création, désactivation, réactivation et suppression des invités.
- Changement obligatoire du mot de passe lors de la première connexion d'un invité.
- Contrôle d'accès par rôles avec Symfony Security.

## Prérequis

- PHP 8.2 ou supérieur
- Composer
- PostgreSQL 16
- Les extensions PHP requises par Composer, notamment `pdo_pgsql` et `fileinfo`

## Installation

1. Cloner le dépôt et se placer à sa racine :

   ```bash
   git clone https://github.com/Squarenoize/inazaoui.git
   cd inazaoui
   ```

2. Installer les dépendances :

   ```bash
   composer install
   ```

3. Créer un fichier `.env.local` à partir des réglages par défaut et adapter
   l'URL de connexion à PostgreSQL :

   ```dotenv
   DATABASE_URL="postgresql://postgres:postgres@127.0.0.1:5432/ina_zaoui?serverVersion=16&charset=utf8"
   ```

   Utiliser exclusivement `.env.local` ou `.env.*.local` pour les identifiants
   locaux. Ces fichiers ne sont pas versionnés.

4. Créer la base de données et exécuter les migrations :

   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. Charger les données de démonstration :

   ```bash
   php bin/console doctrine:fixtures:load
   ```

   Les fixtures utilisent des images versionnées dans `public/uploads/demo/`.
   Les autres fichiers envoyés dans `public/uploads/` (backup original du projet) restent ignorés par Git pour l'exercice. Une sauvegarde de données réelles doit donc comprendre à la fois la base
   de données et le contenu de ce dossier.

## Lancement

Avec le serveur intégré de Symfony CLI :

```bash
symfony server:start
```

Ou avec le serveur intégré de PHP :

```bash
php -S 127.0.0.1:8000 -t public
```

L'application est alors accessible à l'adresse `http://127.0.0.1:8000`.

## Comptes de démonstration

| Rôle | Adresse e-mail | Mot de passe |
| --- | --- | --- |
| Administrateur | `admin@example.com` | `Admin@12345!` |
| Utilisateur invité | `john@example.com` | `User@12345!` |
| Invitée en première connexion | `jane@example.com` | `User@12345!` |

Ces identifiants sont fournis uniquement pour le développement local. Il faut
les remplacer dans tout environnement partagé ou déployé.

## Tests

Les tests nécessitent une base PostgreSQL séparée. La configuration par défaut
se trouve dans `.env.test` et peut être remplacée dans `.env.test.local`.

Préparer le schéma de test :

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

Exécuter la suite :

```bash
php vendor/bin/phpunit
```

Les tests fonctionnels chargent leurs propres fixtures et DAMA Doctrine Test
Bundle isole les écritures dans des transactions afin qu'elles soient annulées
après chaque test.

Générer le rapport de couverture HTML :

```bash
php vendor/bin/phpunit --coverage-html public/test-coverage
```

## Analyse statique

L'analyse PHPStan couvre le code source, la configuration, les fichiers publics
et les tests :

```bash
php vendor/bin/phpstan analyse
```

## Structure principale

- `src/Controller/` : contrôleurs publics et administratifs.
- `src/Entity/` : modèles Doctrine.
- `src/Form/` : formulaires Symfony.
- `src/Repository/` : requêtes d'accès aux données.
- `templates/` : vues Twig.
- `tests/` : tests unitaires et fonctionnels.
- `migrations/` : migrations du schéma de base de données.

## Stack technique

- PHP 8.2+
- Symfony 7.4
- Doctrine ORM et Doctrine Migrations
- PostgreSQL 16
- Twig
- PHPUnit
- PHPStan
