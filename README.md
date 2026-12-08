# Converse — Gestion de vente de chaussures

## Installation et lancement

1. **Installer les dépendances :**
   ```bash
   composer install
   ```

2. **Initialiser la base de données :**
   ```bash
   sqlite3 database/database.sqlite < database/schema.sql
   ```

3. **Insérer les données de test (seeds) :**
   * En SQL :
     ```bash
     sqlite3 database/database.sqlite < database/seed.sql
     ```

4. **Démarrer le serveur :**
   ```bash
   php -S localhost:8000
   ```