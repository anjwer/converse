# Règles de travail du projet

## 1. Organisation des tâches (To-Do)
* Les tâches (`To-Do`) sont structurées et réparties **par fonctionnalité**.

## 2. Gestion des branches Git
* Pour chaque nouvelle fonctionnalité, créer une branche dédiée depuis `dev` en respectant la convention suivante :
  ```bash
  git checkout -b feature/<nom-fonctionnalite>
  ```

## 3. Commits
* Rédiger des messages de commit **clairs, concis et explicites** décrivant précisément la modification apportée (ex. : `ajout du panier d'achat`).

## 4. Pull Requests (PR)
* Toute fusion vers la branche `dev` doit passer obligatoirement par une **Pull Request (PR)** afin de valider les changements.

## 5. Base de données
* **Prévenir systématiquement le binome** avant ou lors de toute modification apportée à la structure ou aux données de la base de données (schéma, migrations, seeds).

## 6. Conventions 
* **Application en anglais** : les données, pages, tables doivent s'écrire en anglais.
* Attributs de tables et de classes en **cammel case** et nom de classes en **snake case**.