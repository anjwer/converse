<?php

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../app/config/config.php';
$dbPath = $config['database']['file_path'] ?? (__DIR__ . '/app.sqlite');

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

$pdo->beginTransaction();

try {
    // 1. Rôles
    $stmtRole = $pdo->prepare('INSERT OR IGNORE INTO role (id, label) VALUES (:id, :label)');
    foreach ([
        ['id' => 1, 'label' => 'administrateur'],
        ['id' => 2, 'label' => 'gestionnaire'],
        ['id' => 3, 'label' => 'employe'],
    ] as $role) {
        $stmtRole->execute($role);
    }

    // 2. Utilisateurs
    $stmtUser = $pdo->prepare(
        'INSERT OR IGNORE INTO user (id, email, password, name, active, id_role, email_verified_at)
         VALUES (:id, :email, :password, :name, :active, :id_role, :email_verified_at)'
    );
    foreach ([
        [
            'id' => 1,
            'email' => 'rindra.admin@gmail.com',
            'password' => password_hash('Admin1234!', PASSWORD_DEFAULT),
            'name' => 'Rindra Rakoto',
            'active' => 1,
            'id_role' => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ],
        [
            'id' => 2,
            'email' => 'mialy.gestion@gmail.com',
            'password' => password_hash('Gestion1234!', PASSWORD_DEFAULT),
            'name' => 'Mialy Rasoa',
            'active' => 1,
            'id_role' => 2,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ],
        [
            'id' => 3,
            'email' => 'tojo.employe@gmail.com',
            'password' => password_hash('Employe1234!', PASSWORD_DEFAULT),
            'name' => 'Tojo Randria',
            'active' => 1,
            'id_role' => 3,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ],
        // nampoina : haha1234!

    ] as $user) {
        $stmtUser->execute($user);
    }

    // 3. Clients
    $stmtCustomer = $pdo->prepare(
        'INSERT OR IGNORE INTO customer (id, name, contact, email)
         VALUES (:id, :name, :contact, :email)'
    );
    foreach ([
        ['id' => 1, 'name' => 'Lucas Rakotomalala', 'contact' => '+261 34 12 345 67', 'email' => 'lucas.rakoto@gmail.com'],
        ['id' => 2, 'name' => 'Camille Randrianarisoa', 'contact' => '+261 33 98 765 43', 'email' => 'camille.randria@gmail.com'],
        ['id' => 3, 'name' => 'Noah Andriamahefa', 'contact' => null, 'email' => null],
    ] as $customer) {
        $stmtCustomer->execute($customer);
    }

    // 4. Categories (English)
    $stmtCategory = $pdo->prepare('INSERT OR IGNORE INTO category (id, label) VALUES (:id, :label)');
    foreach ([
        ['id' => 1, 'label' => 'Classic'],
        ['id' => 2, 'label' => 'Platform'],
        ['id' => 3, 'label' => 'Skate'],
    ] as $category) {
        $stmtCategory->execute($category);
    }

    // 5. Colors (English)
    $stmtColor = $pdo->prepare('INSERT OR IGNORE INTO color (id, label) VALUES (:id, :label)');
    foreach ([
        ['id' => 1, 'label' => 'Black'],
        ['id' => 2, 'label' => 'Optical White'],
        ['id' => 3, 'label' => 'Red'],
        ['id' => 4, 'label' => 'Forest Green'],
    ] as $color) {
        $stmtColor->execute($color);
    }

    // 6. Models (English)
    $stmtModel = $pdo->prepare(
        'INSERT OR IGNORE INTO model (id, label, top_type, id_category)
         VALUES (:id, :label, :top_type, :id_category)'
    );
    foreach ([
        ['id' => 1, 'label' => 'Chuck Taylor All Star', 'top_type' => 'low', 'id_category' => 1],
        ['id' => 2, 'label' => 'Chuck 70', 'top_type' => 'high', 'id_category' => 1],
        ['id' => 3, 'label' => 'Run Star Hike', 'top_type' => 'high', 'id_category' => 2],
        ['id' => 4, 'label' => 'Cons One Star Pro', 'top_type' => 'low', 'id_category' => 3],
    ] as $model) {
        $stmtModel->execute($model);
    }

    // 7. Products (English, without stock column)
    $stmtProduct = $pdo->prepare(
        'INSERT OR IGNORE INTO product (id, id_model, size, id_color, description, price, image_url)
         VALUES (:id, :id_model, :size, :id_color, :description, :price, :image_url)'
    );
    foreach ([
        ['id' => 1, 'id_model' => 1, 'size' => 38.0, 'id_color' => 1, 'description' => 'Chuck Taylor All Star low-top black canvas sneaker', 'price' => 75.00, 'image_url' => '/images/chuck-low-black.jpg'],
        ['id' => 2, 'id_model' => 1, 'size' => 41.0, 'id_color' => 2, 'description' => 'Chuck Taylor All Star low-top optical white canvas sneaker', 'price' => 75.00, 'image_url' => '/images/chuck-low-optical-white.jpg'],
        ['id' => 3, 'id_model' => 1, 'size' => 42.5, 'id_color' => 3, 'description' => 'Chuck Taylor All Star low-top red canvas sneaker', 'price' => 75.00, 'image_url' => '/images/chuck-low-red.jpg'],
        ['id' => 4, 'id_model' => 2, 'size' => 40.0, 'id_color' => 1, 'description' => 'Chuck 70 high-top black vintage canvas sneaker', 'price' => 95.00, 'image_url' => '/images/chuck70-high-black.jpg'],
        ['id' => 5, 'id_model' => 2, 'size' => 43.0, 'id_color' => 4, 'description' => 'Chuck 70 high-top forest green canvas sneaker', 'price' => 95.00, 'image_url' => '/images/chuck70-high-forest-green.jpg'],
        ['id' => 6, 'id_model' => 3, 'size' => 39.0, 'id_color' => 1, 'description' => 'Run Star Hike high-top lugged platform sneaker in black', 'price' => 120.00, 'image_url' => '/images/run-star-hike-black.jpg'],
        ['id' => 7, 'id_model' => 4, 'size' => 42.0, 'id_color' => 2, 'description' => 'Cons One Star Pro low-top white suede skate shoe', 'price' => 85.00, 'image_url' => '/images/one-star-pro-white.jpg'],
    ] as $product) {
        $stmtProduct->execute($product);
    }

    // 8. Commandes
    $stmtOrder = $pdo->prepare(
        'INSERT OR IGNORE INTO orders (id, id_customer, id_user, date_order, status)
         VALUES (:id, :id_customer, :id_user, :date_order, :status)'
    );
    foreach ([
        ['id' => 1, 'id_customer' => 1, 'id_user' => 3, 'date_order' => '2026-12-05 10:15:00', 'status' => 'validated'],
        ['id' => 2, 'id_customer' => 2, 'id_user' => 3, 'date_order' => '2026-12-06 14:40:00', 'status' => 'draft'],
        ['id' => 3, 'id_customer' => 3, 'id_user' => 2, 'date_order' => '2026-12-07 09:05:00', 'status' => 'cancelled'],
    ] as $order) {
        $stmtOrder->execute($order);
    }

    // 9. Lignes de commande
    $stmtOrderLine = $pdo->prepare(
        'INSERT OR IGNORE INTO order_line (id, id_order, id_product, quantity, unit_price)
         VALUES (:id, :id_order, :id_product, :quantity, :unit_price)'
    );
    foreach ([
        ['id' => 1, 'id_order' => 1, 'id_product' => 1, 'quantity' => 1, 'unit_price' => 75.00],
        ['id' => 2, 'id_order' => 1, 'id_product' => 4, 'quantity' => 1, 'unit_price' => 95.00],
        ['id' => 3, 'id_order' => 2, 'id_product' => 6, 'quantity' => 1, 'unit_price' => 120.00],
        ['id' => 4, 'id_order' => 3, 'id_product' => 2, 'quantity' => 2, 'unit_price' => 75.00],
    ] as $line) {
        $stmtOrderLine->execute($line);
    }

    $pdo->exec(
        'UPDATE orders SET total_amount = COALESCE(
           (SELECT SUM(quantity * unit_price) FROM order_line WHERE order_line.id_order = orders.id), 0
         )'
    );

    $pdo->commit();
    echo "Seed terminé avec succès.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Erreur seed : " . $e->getMessage() . "\n");
    exit(1);
}
