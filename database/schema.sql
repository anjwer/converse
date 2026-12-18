CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE
);

CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    name TEXT NOT NULL,
    active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1)),
    id_role INTEGER NOT NULL,
    deleted_at TEXT DEFAULT NULL,
    email_verified_at TEXT DEFAULT NULL,
    pending_email TEXT DEFAULT NULL,
    FOREIGN KEY (id_role) REFERENCES role(id)
);
CREATE UNIQUE INDEX IF NOT EXISTS idx_user_pending_email ON user(pending_email) WHERE pending_email IS NOT NULL;

CREATE TABLE IF NOT EXISTS email_verification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_email_verification_user ON email_verification(id_user, created_at);

CREATE TABLE customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    contact TEXT,
    email TEXT UNIQUE,
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE category (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE,
    deleted_at TEXT DEFAULT NULL
);

-- Seuils globaux utilisés par les alertes du tableau de bord.
CREATE TABLE IF NOT EXISTS alert (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    low_stock_threshold INTEGER NOT NULL DEFAULT 10 CHECK (low_stock_threshold >= 0),
    overdue_days INTEGER NOT NULL DEFAULT 2 CHECK (overdue_days >= 1)
);
INSERT OR IGNORE INTO alert (id, low_stock_threshold, overdue_days) VALUES (1, 10, 2);

CREATE TABLE color (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE
);

CREATE TABLE model (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL,
    top_type TEXT NOT NULL CHECK (top_type IN ('low', 'mid', 'high')),
    id_category INTEGER NOT NULL,
    deleted_at TEXT DEFAULT NULL,
    FOREIGN KEY (id_category) REFERENCES category(id)
);

CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_model INTEGER NOT NULL,
    size REAL NOT NULL,
    id_color INTEGER NOT NULL,
    description TEXT,
    price REAL NOT NULL CHECK (price >= 0),
    image_url TEXT,
    stock integer CHECK (stock >= 0),
    deleted_at TEXT DEFAULT NULL,
    UNIQUE (id_model, size, id_color),
    FOREIGN KEY (id_model) REFERENCES model(id),
    FOREIGN KEY (id_color) REFERENCES color(id)
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    id_user INTEGER NOT NULL,
    total_amount REAL NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    date_order TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT DEFAULT NULL,
    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    FOREIGN KEY (id_customer) REFERENCES customer(id),
    FOREIGN KEY (id_user) REFERENCES user(id)
);

CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    old_status TEXT NOT NULL,
    new_status TEXT NOT NULL,
    id_user INTEGER,
    changed_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_order) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_order_status_history_order
    ON order_status_history(id_order, changed_at, id);

CREATE TABLE IF NOT EXISTS order_deletion (
    order_id INTEGER PRIMARY KEY,
    deleted_by INTEGER,
    deleted_at TEXT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (deleted_by) REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_order_deletion_deleted_at ON order_deletion(deleted_at);

CREATE TABLE order_line (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    id_product INTEGER NOT NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price REAL NOT NULL CHECK (unit_price >= 0),
    UNIQUE (id_order, id_product),
    FOREIGN KEY (id_order) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (id_product) REFERENCES product(id)
);

create table stock_movement (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_product INTEGER NOT NULL,
    quantity integer not null,
    date_movement TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (id_product) REFERENCES product(id)
);

-- Niveau 3 (N) : mot de passe oublié + journal des actions
-- Idempotent : peut être rejoué sans risque (IF NOT EXISTS).
-- À AJOUTER AUSSI à la fin de database/schema.sql pour les nouvelles installations.

-- Jetons de réinitialisation de mot de passe.
-- On ne stocke JAMAIS le jeton lui-même, seulement son empreinte SHA-256 :
-- une fuite de la base ne permet donc pas de réinitialiser un compte.
CREATE TABLE IF NOT EXISTS password_reset (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE CASCADE
);
CREATE INDEX IF NOT EXISTS idx_password_reset_user ON password_reset(id_user, created_at);

-- Limitation des tentatives de connexion : échecs retenus pendant 15 minutes.
CREATE TABLE IF NOT EXISTS login_attempt (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip TEXT NOT NULL,
    email TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_login_attempt_ip_time ON login_attempt(ip, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_attempt_email_time ON login_attempt(email, attempted_at);

-- Journal des actions (audit). user_name est une copie : le journal reste
-- lisible même si le compte est supprimé (id_user passe alors à NULL).
CREATE TABLE IF NOT EXISTS action_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER,
    user_name TEXT,
    action TEXT NOT NULL,
    entity TEXT,
    entity_id INTEGER,
    details TEXT,
    ip TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES user(id) ON DELETE SET NULL
);
CREATE INDEX IF NOT EXISTS idx_action_log_created ON action_log(created_at);
CREATE INDEX IF NOT EXISTS idx_action_log_action ON action_log(action);

--Préférence user
CREATE TABLE user_preference (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL UNIQUE,
    language TEXT NOT NULL DEFAULT 'fr' CHECK (language IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1,
    FOREIGN KEY (id_user) REFERENCES user(id)
);
