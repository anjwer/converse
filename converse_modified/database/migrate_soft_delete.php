<?php
// Ajoute deleted_at aux tables métier d'une base SQLite déjà créée.
// Usage : php database/migrate_soft_delete.php [chemin/vers/database.sqlite]
$configPath = __DIR__ . '/../app/config/config.php';
$config = is_file($configPath) ? require $configPath : [];
$defaultPath = $config['database']['file_path'] ?? __DIR__ . '/database.sqlite';
$path = $argv[1] ?? $defaultPath;

if (!is_file($path)) {
    fwrite(STDERR, "Base introuvable : $path\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = ['user', 'customer', 'category', 'model', 'product', 'orders'];
foreach ($tables as $table) {
    $columns = $pdo->query("PRAGMA table_info('{$table}')")->fetchAll(PDO::FETCH_ASSOC);
    $hasDeletedAt = false;
    foreach ($columns as $column) {
        if ($column['name'] === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    if (!$hasDeletedAt) {
        $pdo->exec("ALTER TABLE {$table} ADD COLUMN deleted_at TEXT DEFAULT NULL");
        echo "Ajout de deleted_at à {$table}\n";
    }
}

echo "Migration de suppression logique appliquée sur $path\n";
