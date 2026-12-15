-- Journal des actions sensibles (table "AuditLog" du cahier des charges).
-- Nom en snake_case, comme le reste du schéma (utilisateurs, lignes_reservation, …).
-- Pas de clé étrangère vers utilisateurs : les entrées doivent survivre à la suppression d'un compte.

CREATE TABLE IF NOT EXISTS audit_log (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NULL,            -- auteur de l'action (NULL si non authentifié)
    acteur         TEXT    NOT NULL DEFAULT '',  -- nom de l'auteur, ou e-mail saisi pour une connexion échouée
    action         TEXT    NOT NULL,        -- code, ex. client.supprime
    cible_type     TEXT    NULL,            -- client | trajet | utilisateur
    cible_id       INTEGER NULL,
    details        TEXT    NULL,            -- JSON filtré par AuditLogger (jamais de mot de passe ni de jeton)
    ip             TEXT    NULL,
    cree_le        TEXT    NOT NULL         -- AAAA-MM-JJ HH:MM:SS
);

CREATE INDEX IF NOT EXISTS idx_audit_log_cree_le     ON audit_log (cree_le);
CREATE INDEX IF NOT EXISTS idx_audit_log_action      ON audit_log (action);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur ON audit_log (utilisateur_id);