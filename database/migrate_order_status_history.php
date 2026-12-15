<?php

require __DIR__ . '/../vendor/autoload.php';

$configPath = __DIR__ . '/../app/config/config.php';
$config = is_file($configPath) ? require $configPath : [];
$databasePath = (string) ($argv[1] ?? $config['database']['file_path'] ?? (__DIR__ . '/database.sqlite'));
if (strpos($databasePath, 'sqlite:') === 0) {
    $databasePath = substr($databasePath, strlen('sqlite:'));
}
if (!is_file($databasePath)) {
    fwrite(STDERR, "Database not found: $databasePath\n");
    exit(1);
}

$db = new PDO('sqlite:' . $databasePath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$orders = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'orders'")->fetchColumn();
if (!$orders) {
    throw new RuntimeException('The orders table is missing. Apply database/schema.sql first.');
}

$db->exec(
    'CREATE TABLE IF NOT EXISTS order_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        id_order INTEGER NOT NULL,
        old_status TEXT NOT NULL,
        new_status TEXT NOT NULL,
        id_user INTEGER,
        changed_at TEXT NOT NULL DEFAULT (datetime(\'now\')),
        FOREIGN KEY (id_order) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE SET NULL
    )'
);
$db->exec(
    'CREATE INDEX IF NOT EXISTS idx_order_status_history_order
     ON order_status_history(id_order, changed_at, id)'
);

echo "Order status history schema is ready.\n";
