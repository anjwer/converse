PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- Rôles
INSERT OR IGNORE INTO role (id, label) VALUES
    (1, 'administrateur'),
    (2, 'gestionnaire'),
    (3, 'employe');

-- Utilisateurs (mots de passe à hasher via password_hash() en PHP)
INSERT OR IGNORE INTO user (id, email, password, name, active, id_role, email_verified_at) VALUES
    (1, 'rindra.admin@gmail.com', '$2y$10$R0nzZrrC1/XViQ/Hwc1TLuwWzQ6NPaRBveZNpwXXJh/sO.Bckz.dq', 'Rindra Rakoto', 1, 1, datetime('now')),
    (2, 'mialy.gestion@gmail.com', '$2y$10$R0nzZrrC1/XViQ/Hwc1TLuwWzQ6NPaRBveZNpwXXJh/sO.Bckz.dq', 'Mialy Rasoa', 1, 2, datetime('now')),
    (3, 'tojo.employe@gmail.com', '$2y$10$R0nzZrrC1/XViQ/Hwc1TLuwWzQ6NPaRBveZNpwXXJh/sO.Bckz.dq', 'Tojo Randria', 1, 3, datetime('now'));

-- Clients
INSERT OR IGNORE INTO customer (id, name, contact, email) VALUES
    (1, 'Lucas Rakotomalala', '+261 34 12 345 67', 'lucas.rakoto@gmail.com'),
    (2, 'Camille Randrianarisoa', '+261 33 98 765 43', 'camille.randria@gmail.com'),
    (3, 'Noah Andriamahefa', NULL, NULL);

-- Categories (English)
INSERT OR IGNORE INTO category (id, label) VALUES
    (1, 'Classic'),
    (2, 'Platform'),
    (3, 'Skate');

-- Colors (English)
INSERT OR IGNORE INTO color (id, label) VALUES
    (1, 'Black'),
    (2, 'Optical White'),
    (3, 'Red'),
    (4, 'Forest Green');

-- Converse models (English)
INSERT OR IGNORE INTO model (id, label, top_type, id_category) VALUES
    (1, 'Chuck Taylor All Star', 'low', 1),
    (2, 'Chuck 70', 'high', 1),
    (3, 'Run Star Hike', 'high', 2),
    (4, 'Cons One Star Pro', 'low', 3);

-- Product variants (English, without stock column)
INSERT OR IGNORE INTO product (id, id_model, size, id_color, description, price, stock, image_url) VALUES
    (1, 1, 38.0, 1, 'Chuck Taylor All Star low-top black canvas sneaker', 75.00, 25, '/images/chuck-low-black.jpg'),
    (2, 1, 41.0, 2, 'Chuck Taylor All Star low-top optical white canvas sneaker', 75.00, 25, '/images/chuck-low-optical-white.jpg'),
    (3, 1, 42.5, 3, 'Chuck Taylor All Star low-top red canvas sneaker', 75.00, 25, '/images/chuck-low-red.jpg'),
    (4, 2, 40.0, 1, 'Chuck 70 high-top black vintage canvas sneaker', 95.00, 25,  '/images/chuck70-high-black.jpg'),
    (5, 2, 43.0, 4, 'Chuck 70 high-top forest green canvas sneaker', 95.00, 25, '/images/chuck70-high-forest-green.jpg'),
    (6, 3, 39.0, 1, 'Run Star Hike high-top lugged platform sneaker in black', 120.00, 25, '/images/run-star-hike-black.jpg'),
    (7, 4, 42.0, 2, 'Cons One Star Pro low-top white suede skate shoe', 85.00, 25, '/images/one-star-pro-white.jpg');

-- -- Commandes
-- INSERT OR IGNORE INTO orders (id, id_customer, id_user, total_amount, date_order, status) VALUES
--     (1, 1, 3, '2026-12-05 10:15:00', 'validated'),
--     (2, 2, 3, '2026-12-06 14:40:00', 'pending'),
--     (3, 3, 2, '2026-12-07 09:05:00', 'cancelled');

-- -- Lignes de commande
-- INSERT OR IGNORE INTO order_line (id, id_order, id_product, quantity, unit_price) VALUES
--     (1, 1, 1, 1, 75.00),
--     (2, 1, 4, 1, 95.00),
--     (3, 2, 6, 1, 120.00),
--     (4, 3, 2, 2, 75.00);

COMMIT;
