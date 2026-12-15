-- Initial Trans-van schema for fresh databases.
-- Keep this migration non-destructive so it can also run against the existing demo database.
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INTEGER PRIMARY KEY AUTO INCREMENT,
    nom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom TEXT NOT NULL,
    nom TEXT NOT NULL,
    telephone TEXT NOT NULL,
    email TEXT UNIQUE,
    adresse TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le TEXT
);

CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE IF NOT EXISTS trajets (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL,
    origine TEXT NOT NULL,
    destination TEXT NOT NULL,
    depart_le TEXT NOT NULL,
    prix INTEGER NOT NULL CHECK (prix >= 0),
    capacite INTEGER NOT NULL CHECK (capacite > 0),
    statut TEXT NOT NULL DEFAULT 'ouvert'
        CHECK (statut IN ('ouvert', 'ferme')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CHECK (origine <> destination)
);

CREATE TABLE IF NOT EXISTS reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente'
        CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS lignes_reservation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trajet_id INTEGER NOT NULL,
    quantite INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE RESTRICT,
    UNIQUE (reservation_id, trajet_id)
);

CREATE TABLE IF NOT EXISTS journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER,
    details TEXT,
    cree_le TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_clients_nom ON clients(nom, prenom);
CREATE INDEX IF NOT EXISTS idx_trajets_categorie ON trajets(categorie_id);
CREATE INDEX IF NOT EXISTS idx_trajets_parcours ON trajets(origine, destination, depart_le);
CREATE INDEX IF NOT EXISTS idx_reservations_client ON reservations(client_id);
CREATE INDEX IF NOT EXISTS idx_reservations_user ON reservations(utilisateur_id);
CREATE INDEX IF NOT EXISTS idx_reservations_statut ON reservations(statut);
CREATE INDEX IF NOT EXISTS idx_lignes_reservation ON lignes_reservation(reservation_id);
CREATE INDEX IF NOT EXISTS idx_lignes_trajet ON lignes_reservation(trajet_id);
CREATE INDEX IF NOT EXISTS idx_journal_date ON journal_actions(cree_le);
