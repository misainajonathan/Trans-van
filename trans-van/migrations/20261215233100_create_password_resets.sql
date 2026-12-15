-- Jetons de réinitialisation de mot de passe (le jeton n'est jamais stocké en clair : seulement son hash SHA-256).
CREATE TABLE IF NOT EXISTS reinitialisations_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email TEXT NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_reset_utilisateur ON reinitialisations_mot_de_passe(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_reset_email_date ON reinitialisations_mot_de_passe(email, created_at);