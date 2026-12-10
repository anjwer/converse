<?php
// Applique database/migrations/level3.sql sur la base SQLite existante (sans toucher aux données).
//
//   php database/migrate_level3.php                 -> database/database.sqlite
//   php database/migrate_level3.php chemin/autre.sqlite
$path = $argv[1] ?? __DIR__ . DIRECTORY_SEPARATOR . 'database.sqlite';

if (!is_file($path)) {
    fwrite(STDERR, "Base introuvable : $path\n(créez-la d'abord avec schema.sql + seed.php)\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON;');
$pdo->exec(file_get_contents(__DIR__ . '/migrations/level3.sql'));

echo "Migration niveau 3 appliquée sur $path\n";
