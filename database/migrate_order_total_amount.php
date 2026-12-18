<?php
// Usage: php database/migrate_order_total_amount.php [path/to/database.sqlite]
require __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../app/config/config.php';
$databasePath = $argv[1] ?? ($config['database']['file_path'] ?? __DIR__ . '/database.sqlite');
if (strpos($databasePath, 'sqlite:') === 0) {
    $databasePath = substr($databasePath, strlen('sqlite:'));
}
$db = new PDO('sqlite:' . $databasePath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$columns = $db->query("PRAGMA table_info('orders')")->fetchAll(PDO::FETCH_ASSOC);
$hasTotalAmount = array_filter($columns, static fn(array $column): bool => $column['name'] === 'total_amount');
if (!$hasTotalAmount) {
    $db->exec('ALTER TABLE orders ADD COLUMN total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0)');
}

$db->exec(
    'UPDATE orders
     SET total_amount = COALESCE(
       (SELECT SUM(quantity * unit_price) FROM order_line WHERE order_line.id_order = orders.id), 0
     )'
);

echo "orders.total_amount is ready and existing order totals have been backfilled.\n";
