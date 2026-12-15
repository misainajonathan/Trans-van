-- Migration : table reinitialisations_mot_de_passe (SQLite)

CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email          TEXT    NOT NULL,
    token_hash     TEXT    NOT NULL UNIQUE,
    expires_at     TEXT    NOT NULL,
    used_at        TEXT,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_reinitialisations_token_hash
    ON reinitialisations_mot_de_passe(token_hash);

CREATE INDEX IF NOT EXISTS idx_reinitialisations_email_created_at
    ON reinitialisations_mot_de_passe(email, created_at);