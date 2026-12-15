PRAGMA foreign_keys = ON;

-- Ordre inverse des dépendances pour pouvoir relancer le script
DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS reinitialisations_mot_de_passe;
DROP TABLE IF EXISTS journal_actions;
DROP TABLE IF EXISTS lignes_reservation;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS trajets;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS utilisateurs;

-- Comptes de l'application (le rôle "Visiteur" n'est pas stocké : non connecté)
CREATE TABLE utilisateurs (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    nom               TEXT NOT NULL,
    email             TEXT NOT NULL UNIQUE,
    mot_de_passe_hash TEXT NOT NULL,
    role              TEXT NOT NULL DEFAULT 'utilisateur'
                      CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    cree_le           TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Passagers
CREATE TABLE clients (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    prenom      TEXT NOT NULL,
    nom         TEXT NOT NULL,
    telephone   TEXT NOT NULL,
    email       TEXT UNIQUE,
    adresse     TEXT,
    cree_le     TEXT NOT NULL DEFAULT (datetime('now')),
    supprime_le TEXT,           -- conservé pour compatibilité existante
    deleted_at  TEXT            -- suppression logique : NULL = actif
);

-- Catégories de trajets (ex. Standard, VIP, Express)
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL UNIQUE,
    description TEXT
);

-- Trajets / billets : un départ concret
CREATE TABLE trajets (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL,
    origine      TEXT    NOT NULL,
    destination  TEXT    NOT NULL,
    depart_le    TEXT    NOT NULL,                    -- format 'YYYY-MM-DD HH:MM'
    prix         INTEGER NOT NULL CHECK (prix >= 0),  -- en Ariary, sans décimales
    capacite     INTEGER NOT NULL CHECK (capacite > 0),
    statut       TEXT    NOT NULL DEFAULT 'ouvert'
                 CHECK (statut IN ('ouvert', 'ferme')),
    cree_le      TEXT    NOT NULL DEFAULT (datetime('now')),
    deleted_at   TEXT,                                -- suppression logique : NULL = actif
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE RESTRICT,
    CHECK (origine <> destination)
);

-- Réservations (les "commandes" du cahier des charges)
CREATE TABLE reservations (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id      INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,                  -- employé qui a saisi la réservation
    statut         TEXT    NOT NULL DEFAULT 'brouillon'
                   CHECK (statut IN ('brouillon', 'validee', 'terminee', 'annulee')),
    cree_le        TEXT    NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (client_id)      REFERENCES clients(id)      ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE RESTRICT
);

-- Lignes de réservation : un trajet, un nombre de places, un prix figé
CREATE TABLE lignes_reservation (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    reservation_id INTEGER NOT NULL,
    trajet_id      INTEGER NOT NULL,
    quantite       INTEGER NOT NULL CHECK (quantite > 0),
    prix_unitaire  INTEGER NOT NULL CHECK (prix_unitaire >= 0), -- prix du trajet au moment de la réservation
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id)      REFERENCES trajets(id)      ON DELETE RESTRICT,
    UNIQUE (reservation_id, trajet_id)
);

-- Journal des actions
CREATE TABLE journal_actions (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,                           -- NULL si action anonyme (ex. connexion échouée)
    action         TEXT NOT NULL,                     -- ex. 'creation', 'modification', 'suppression', 'connexion'
    entite         TEXT NOT NULL,                     -- ex. 'client', 'reservation'
    entite_id      INTEGER,
    details        TEXT,
    cree_le        TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- Journal des actions sensibles (écran /admin/journal) : connexions échouées, suppressions, changements de rôle…
-- Pas de clé étrangère : les entrées survivent à la suppression d'un compte.
CREATE TABLE audit_log (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,                           -- auteur de l'action (NULL si non authentifié)
    acteur         TEXT NOT NULL DEFAULT '',          -- nom de l'auteur, ou e-mail saisi pour une connexion échouée
    action         TEXT NOT NULL,                     -- ex. 'client.supprime'
    cible_type     TEXT,                              -- client | trajet | utilisateur
    cible_id       INTEGER,
    details        TEXT,                              -- JSON filtré : jamais de mot de passe ni de jeton
    ip             TEXT,
    cree_le        TEXT NOT NULL                      -- AAAA-MM-JJ HH:MM:SS
);

-- Jetons de réinitialisation de mot de passe (hash SHA-256 du jeton uniquement)
CREATE TABLE reinitialisations_mot_de_passe (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    email          TEXT NOT NULL,
    token_hash     TEXT NOT NULL UNIQUE,
    expires_at     TEXT NOT NULL,
    used_at        TEXT,
    created_at     TEXT NOT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Index pour les recherches, filtres et jointures
CREATE INDEX idx_clients_nom          ON clients(nom, prenom);
CREATE INDEX idx_clients_deleted_at   ON clients(deleted_at);
CREATE INDEX idx_trajets_categorie    ON trajets(categorie_id);
CREATE INDEX idx_trajets_parcours     ON trajets(origine, destination, depart_le);
CREATE INDEX idx_trajets_deleted_at   ON trajets(deleted_at);
CREATE INDEX idx_reservations_client  ON reservations(client_id);
CREATE INDEX idx_reservations_user    ON reservations(utilisateur_id);
CREATE INDEX idx_reservations_statut  ON reservations(statut);
CREATE INDEX idx_lignes_reservation   ON lignes_reservation(reservation_id);
CREATE INDEX idx_lignes_trajet        ON lignes_reservation(trajet_id);
CREATE INDEX idx_journal_date         ON journal_actions(cree_le);
CREATE INDEX idx_audit_log_cree_le      ON audit_log(cree_le);
CREATE INDEX idx_audit_log_action       ON audit_log(action);
CREATE INDEX idx_audit_log_utilisateur  ON audit_log(utilisateur_id);
CREATE INDEX idx_reset_utilisateur      ON reinitialisations_mot_de_passe(utilisateur_id);
CREATE INDEX idx_reset_email_date       ON reinitialisations_mot_de_passe(email, created_at);