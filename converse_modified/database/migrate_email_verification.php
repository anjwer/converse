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
    if (!in_array('email_verified_at', $columns, true)) {
        $db->exec('ALTER TABLE user ADD COLUMN email_verified_at TEXT DEFAULT NULL');
        $db->exec("UPDATE user SET email_verified_at = datetime('now')");
    }
    if (!in_array('pending_email', $columns, true)) {
        $db->exec('ALTER TABLE user ADD COLUMN pending_email TEXT DEFAULT NULL');
    }

    $db->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_user_pending_email
         ON user(pending_email) WHERE pending_email IS NOT NULL'
    );
    $db->exec(
        'CREATE TABLE IF NOT EXISTS email_verification (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_user INTEGER NOT NULL,
            email TEXT NOT NULL,
            token_hash TEXT NOT NULL UNIQUE,
            expires_at TEXT NOT NULL,
            used_at TEXT,
            created_at TEXT NOT NULL,
            FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
        )'
    );
    $db->exec(
        'CREATE INDEX IF NOT EXISTS idx_email_verification_user
         ON email_verification(id_user, created_at)'
    );
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $error;
}

echo "E-mail verification schema is ready.\n";
