-- Journal des actions sensibles (écran /admin/journal).
-- Pas de clé étrangère vers utilisateurs : les entrées doivent survivre à la suppression d'un compte.
CREATE TABLE IF NOT EXISTS audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    acteur TEXT NOT NULL DEFAULT '',
    action TEXT NOT NULL,
    cible_type TEXT,
    cible_id INTEGER,
    details TEXT,
    ip TEXT,
    cree_le TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_cree_le ON audit_log(cree_le);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur ON audit_log(utilisateur_id);