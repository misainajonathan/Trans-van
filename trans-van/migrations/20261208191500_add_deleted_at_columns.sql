-- Ajout de la colonne deleted_at pour la suppression logique
ALTER TABLE clients ADD COLUMN deleted_at TEXT;
UPDATE clients SET deleted_at = supprime_le WHERE supprime_le IS NOT NULL AND deleted_at IS NULL;

ALTER TABLE trajets ADD COLUMN deleted_at TEXT;

CREATE INDEX IF NOT EXISTS idx_clients_deleted_at ON clients(deleted_at);
CREATE INDEX IF NOT EXISTS idx_trajets_deleted_at ON trajets(deleted_at);