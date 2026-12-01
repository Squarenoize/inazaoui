# Guide de contribution

Merci de votre intérêt pour **Ina Zaoui**. Ce document décrit les étapes à
suivre pour proposer une correction, une amélioration ou une nouvelle
fonctionnalité.

## Code de conduite

Les échanges doivent rester respectueux, constructifs et bienveillants. Avant
de contribuer, recherchez si une issue ou une pull request existante traite
déjà le sujet.

## Prise en main

Consultez le [README](README.md) pour connaître les prérequis, installer
l'environnement local, configurer PostgreSQL et lancer l'application.

Ensuite :

1. Forkez le dépôt, puis clonez votre fork :

   ```bash
   git clone https://github.com/<votre-utilisateur>/inazaoui.git
   cd inazaoui
   ```

2. Ajoutez le dépôt principal comme remote :

   ```bash
   git remote add upstream https://github.com/Squarenoize/inazaoui.git
   ```

3. Installez et préparez le projet en suivant le README. N'ajoutez jamais de
   mot de passe, de jeton ou d'autre secret dans un fichier versionné.

## Flux de travail

1. Synchronisez votre branche principale :

   ```bash
   git switch main
   git pull upstream main
   ```

2. Créez une branche descriptive :

   ```bash
   git switch -c feat/description-courte
   ```

   Préfixes recommandés :

   - `feat/` pour une fonctionnalité ;
   - `fix/` pour une correction ;
   - `refactor/` pour une refonte interne ;
   - `docs/` pour la documentation ;
   - `test/` pour les tests.

3. Réalisez une modification ciblée et ajoutez les tests nécessaires.

4. Vérifiez les tests et l'analyse statique avant de pousser la branche.

## Conventions de code

- Respectez les standards de code PHP et Symfony déjà présents dans le projet.
- Utilisez les espaces de noms `App` pour le code source et `App\Tests` pour
  les tests.
- Préférez l'injection de dépendances à l'instanciation directe de services.
- Utilisez le typage strict disponible dans la version PHP prise en charge.
- Conservez des méthodes courtes et des responsabilités clairement séparées.
- Placez les routes, formulaires, entités et requêtes dans les dossiers
  correspondants de `src/`.
- Pour la vue, utilisez les contrôleurs pour préparer les données et les
  templates Twig pour leur affichage.
- N'ajoutez pas de dépendance sans justifier son utilité dans la pull request.

## Base de données

Toute modification du schéma Doctrine doit être accompagnée d'une migration :

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Relisez le fichier généré dans `migrations/` et vérifiez qu'il contient
uniquement les changements attendus. Ne modifiez pas une migration déjà
fusionnée ; créez plutôt une nouvelle migration.

## Validation

Les instructions de préparation de la base de test figurent dans le
[README](README.md#tests). Une fois l'environnement prêt, exécutez au minimum :

```bash
php vendor/bin/phpunit
php vendor/bin/phpstan analyse
```

Pendant le développement, il est possible de cibler un test :

```bash
php vendor/bin/phpunit tests/Entity/UserTest.php
php vendor/bin/phpunit --filter nomDuTest
```

Les corrections doivent idéalement inclure un test qui échouait avant le
changement. Les nouvelles fonctionnalités doivent couvrir au minimum les cas
nominaux et les cas d'erreur importants.

## Commits

Rédigez des commits atomiques, avec un message court à l'impératif ou au
présent. Les préfixes suivants sont recommandés :

- `feat:` pour une fonctionnalité ;
- `fix:` pour une correction ;
- `refactor:` pour une refonte sans changement fonctionnel ;
- `test:` pour les tests ;
- `docs:` pour la documentation.

Exemple :

```text
feat: allow administrators to reactivate guest accounts
```

## Pull requests

Avant de soumettre une pull request :

- synchronisez votre branche avec la branche principale ;
- exécutez les tests PHPUnit ;
- exécutez PHPStan ;
- ajoutez une migration si le modèle de données a changé ;
- mettez à jour la documentation concernée ;
- vérifiez qu'aucun secret ni fichier généré n'est inclus.

Dans la description, précisez :

- le problème résolu ou l'objectif ;
- l'approche retenue ;
- les changements importants ;
- les étapes de test ou de vérification manuelle ;
- les éventuels points nécessitant une attention particulière.

Ajoutez des captures d'écran lorsqu'une modification affecte l'interface.

## Signaler un problème

Créez une issue avec un titre précis et fournissez :

- le comportement attendu ;
- le comportement constaté ;
- les étapes permettant de reproduire le problème ;
- la version de PHP et les informations utiles sur l'environnement ;
- les journaux ou captures pertinents, après suppression de toute donnée
  sensible.

Pour une vulnérabilité de sécurité, évitez de publier des informations
exploitables dans une issue publique et contactez directement les mainteneurs
du dépôt.
