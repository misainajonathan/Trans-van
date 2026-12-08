-- Remap existing statuses and rebuild both related tables to update the CHECK constraint.
PRAGMA defer_foreign_keys = ON;

CREATE TABLE reservations_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'brouillon'
        CHECK (statut IN ('brouillon', 'validee', 'terminee', 'annulee')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

INSERT INTO reservations_new (id, client_id, utilisateur_id, statut, cree_le)
SELECT id, client_id, utilisateur_id,
       CASE statut
           WHEN 'en_attente' THEN 'brouillon'
           WHEN 'confirmee' THEN 'validee'
           ELSE statut
       END,
       cree_le
FROM reservations;

CREATE TABLE lignes_reservation_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trajet_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (reservation_id) REFERENCES reservations_new(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE RESTRICT,
    UNIQUE (reservation_id, trajet_id)
);

INSERT INTO lignes_reservation_new (id, reservation_id, trajet_id, quantite, prix_unitaire)
SELECT id, reservation_id, trajet_id, quantite, prix_unitaire
FROM lignes_reservation;

DROP TABLE lignes_reservation;
DROP TABLE reservations;
ALTER TABLE reservations_new RENAME TO reservations;
ALTER TABLE lignes_reservation_new RENAME TO lignes_reservation;

CREATE INDEX idx_reservations_client ON reservations(client_id);
CREATE INDEX idx_reservations_user ON reservations(utilisateur_id);
CREATE INDEX idx_reservations_statut ON reservations(statut);
CREATE INDEX idx_lignes_reservation ON lignes_reservation(reservation_id);
CREATE INDEX idx_lignes_trajet ON lignes_reservation(trajet_id);