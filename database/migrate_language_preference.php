<?php

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../app/config/config.php';
$databasePath = (string) ($config['database']['file_path'] ?? (__DIR__ . '/database.sqlite'));
if (strpos($databasePath, 'sqlite:') === 0) {
    $databasePath = substr($databasePath, strlen('sqlite:'));
}

$db = new PDO('sqlite:' . $databasePath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$columns = array_column($db->query('PRAGMA table_info(user)')->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!$columns) {
    throw new RuntimeException('The user table is missing. Apply database/schema.sql first.');
}

$db->beginTransaction();
try {
    $db->exec(
        "CREATE TABLE IF NOT EXISTS user_preference (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_user INTEGER NOT NULL UNIQUE,
            language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
            notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
            FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
        )"
    );

    $db->exec(
        'CREATE INDEX IF NOT EXISTS idx_user_preference_user
         ON user_preference(id_user)'
    );

    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}

echo "User preference schema is ready.\n";