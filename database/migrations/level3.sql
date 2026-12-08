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
