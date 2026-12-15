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
   Pour une base déjà créée, appliquer aussi les migrations idempotentes :
   ```bash
   php database/migrate_email_verification.php
   php database/migrate_order_status_history.php
   php database/migrate_language_preference.php
   ```
   Les comptes préexistants sont considérés comme vérifiés pour préserver leur accès ; les nouvelles inscriptions et adresses modifiées doivent confirmer le lien reçu.

3. **Insérer les données de test (seeds) :**
   * En SQL :
     ```bash
     sqlite3 database/database.sqlite < database/seed.sql
     ```

4. **Démarrer le serveur :**
   ```bash
   php -S localhost:8000
   ```


4. **Comptes de démonstration :**

| Email | Mot de passe | Role |
|----|----|----|
|rindra.admin@gmail.com|12345678|administrateur|
|mialy.gestion@gmail.com|12345678|gestionnaire|
|tojo.employe@gmail.com|12345678|employe|