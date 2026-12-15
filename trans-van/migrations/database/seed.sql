PRAGMA foreign_keys = ON;

-- Nettoyage dans l'ordre inverse des dépendances (utile pour réinitialiser la démo)
DELETE FROM audit_log;
DELETE FROM journal_actions;
DELETE FROM lignes_reservation;
DELETE FROM reservations;
DELETE FROM trajets;
DELETE FROM categories;
DELETE FROM clients;
DELETE FROM utilisateurs;

-- Réinitialisation des séquences AUTOINCREMENT
DELETE FROM sqlite_sequence WHERE name IN (
    'utilisateurs',
    'clients',
    'categories',
    'trajets',
    'reservations',
    'lignes_reservation',
    'journal_actions',
    'audit_log'
);

-- 1. Utilisateurs (remplacer $2y$12$nYGWJoXfaAfmtVltPSzf2upNfhiaCJUboLkBesyYYBBmEPjcXbxoi par un hash généré avec password_hash() en PHP)
-- mot de passe : Password123
INSERT INTO utilisateurs (id, nom, email, mot_de_passe_hash, role, cree_le) VALUES
(1, 'Jonathan Admin', 'admin@transvan.mg', '$2y$12$nYGWJoXfaAfmtVltPSzf2upNfhiaCJUboLkBesyYYBBmEPjcXbxoi', 'administrateur', '2026-12-01 08:00:00'),
(2, 'Mandresy Gestionnaire', 'gestionnaire@transvan.mg', '$2y$12$nYGWJoXfaAfmtVltPSzf2upNfhiaCJUboLkBesyYYBBmEPjcXbxoi', 'gestionnaire', '2026-12-01 08:15:00'),
(3, 'Hery Guichet', 'hery.guichet@transvan.mg', '$2y$12$nYGWJoXfaAfmtVltPSzf2upNfhiaCJUboLkBesyYYBBmEPjcXbxoi', 'utilisateur', '2026-12-01 08:30:00'),
(4, 'Nadia Guichet', 'nadia.guichet@transvan.mg', '$2y$12$nYGWJoXfaAfmtVltPSzf2upNfhiaCJUboLkBesyYYBBmEPjcXbxoi', 'utilisateur', '2026-12-01 08:45:00');

-- 2. Clients / Passagers (le client 6 est supprimé logiquement)
INSERT INTO clients (id, prenom, nom, telephone, email, adresse, cree_le, supprime_le) VALUES
(1, 'Tiana', 'Rakoto', '034 12 345 67', 'tiana.rakoto@example.mg', 'Analakely, Antananarivo', '2026-12-02 09:00:00', NULL),
(2, 'Faly', 'Randria', '033 98 765 43', 'faly.randria@example.mg', 'Bazary Be, Toamasina', '2026-12-02 09:20:00', NULL),
(3, 'Miora', 'Rasoamanarivo', '032 45 678 90', 'miora.rasoa@example.mg', 'Tsarasaotra, Mahajanga', '2026-12-02 10:05:00', NULL),
(4, 'Koloina', 'Andriamampionona', '038 11 223 34', NULL, 'Antsirabe Ville, Vakinankaratra', '2026-12-03 07:45:00', NULL),
(5, 'Tahiry', 'Raveloson', '034 55 667 78', 'tahiry.ravelo@example.mg', 'Isaha, Fianarantsoa', '2026-12-03 11:30:00', NULL),
(6, 'Voahirana', 'Razafindrabe', '033 22 446 68', NULL, '67 Ha, Antananarivo', '2026-12-03 14:10:00', '2026-12-05 16:00:00'),
(7, 'Hery', 'Rabemananjara', '034 21 876 54', 'hery.rabe@example.mg', 'Ambohijatovo, Antananarivo', '2026-12-06 09:00:00', NULL),
(8, 'Lalaina', 'Ravelojaona', '032 76 543 21', 'lalaina.ravelo@example.mg', 'Ambatomena, Toamasina', '2026-12-06 10:30:00', NULL),
(9, 'Solo', 'Rasolofo', '033 44 556 67', NULL, 'Antanimena, Antananarivo', '2026-12-07 10:00:00', NULL),
(10, 'Njaka', 'Andrianarivo', '038 90 123 45', 'njaka.andria@example.mg', 'Ambalavao, Fianarantsoa', '2026-12-07 14:00:00', NULL),
(11, 'Fanja', 'Razanamahefa', '034 67 890 12', 'fanja.razana@example.mg', 'Mahabibo, Mahajanga', '2026-12-07 15:45:00', NULL),
(12, 'Rindra', 'Rakotomalala', '032 11 998 87', NULL, 'Andravoahangy, Antananarivo', '2026-12-07 17:00:00', NULL),
(13, 'Mamy', 'Randrianasolo', '033 66 778 89', 'mamy.randria@example.mg', 'Ankofafa, Antsirabe', '2026-12-08 08:00:00', NULL),
(14, 'Sitraka', 'Rabary', '034 33 221 10', 'sitraka.rabary@example.mg', 'Tanambao, Toamasina', '2026-12-08 09:00:00', NULL),
(15, 'Ony', 'Ravaoarisoa', '038 55 443 32', NULL, 'Ivandry, Antananarivo', '2026-12-08 09:30:00', NULL);

-- 3. Catégories de trajets
INSERT INTO categories (id, nom, description) VALUES
(1, 'Standard', 'Taxi-brousse classique de jour, places régulières'),
(2, 'VIP', 'Véhicule climatisé, espace élargi et confort renforcé'),
(3, 'Express', 'Départ direct avec arrêts limités');

-- 4. Trajets (prix en Ariary, depart_le au format YYYY-MM-DD HH:MM ; le trajet 5 est fermé)
INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut, cree_le) VALUES
(1, 2, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert', '2026-12-04 08:00:00'),
(2, 1, 'Antananarivo', 'Mahajanga', '2026-12-10 05:30', 65000, 18, 'ouvert', '2026-12-04 08:10:00'),
(3, 3, 'Antananarivo', 'Antsirabe', '2026-12-10 08:00', 25000, 15, 'ouvert', '2026-12-04 08:20:00'),
(4, 2, 'Antananarivo', 'Fianarantsoa', '2026-12-11 06:00', 60000, 14, 'ouvert', '2026-12-04 08:30:00'),
(5, 1, 'Antsirabe', 'Antananarivo', '2026-12-11 14:00', 22000, 18, 'ferme', '2026-12-04 08:40:00'),
(6, 1, 'Antananarivo', 'Toamasina', '2026-12-12 07:00', 45000, 18, 'ouvert', '2026-12-04 09:00:00'),
(7, 3, 'Toamasina', 'Antananarivo', '2026-12-12 09:00', 50000, 15, 'ouvert', '2026-12-04 09:10:00'),
(8, 2, 'Antananarivo', 'Mahajanga', '2026-12-13 05:00', 80000, 14, 'ouvert', '2026-12-04 09:20:00'),
(9, 1, 'Fianarantsoa', 'Antananarivo', '2026-12-14 06:00', 50000, 18, 'ouvert', '2026-12-04 09:30:00'),
(10, 3, 'Antsirabe', 'Fianarantsoa', '2026-12-15 07:30', 30000, 15, 'ouvert', '2026-12-04 09:40:00');

-- 5. Réservations
INSERT INTO reservations (id, client_id, utilisateur_id, statut, cree_le) VALUES
(1, 1, 3, 'validee', '2026-12-05 09:15:00'),
(2, 2, 3, 'validee', '2026-12-05 10:40:00'),
(3, 3, 4, 'brouillon', '2026-12-06 13:00:00'),
(4, 4, 4, 'validee', '2026-12-06 15:20:00'),
(5, 5, 3, 'annulee', '2026-12-07 08:50:00'),
(6, 7, 3, 'validee', '2026-12-06 09:30:00'),
(7, 8, 4, 'validee', '2026-12-06 11:00:00'),
(8, 9, 3, 'brouillon', '2026-12-07 10:15:00'),
(9, 10, 4, 'validee', '2026-12-07 14:30:00'),
(10, 11, 3, 'validee', '2026-12-07 16:00:00'),
(11, 12, 4, 'annulee', '2026-12-07 17:20:00'),
(12, 13, 3, 'validee', '2026-12-08 08:10:00');

-- 6. Lignes de réservation (prix_unitaire figé au moment de la réservation)
INSERT INTO lignes_reservation (id, reservation_id, trajet_id, quantite, prix_unitaire) VALUES
(1, 1, 1, 2, 55000),
(2, 2, 2, 1, 65000),
(3, 3, 2, 3, 65000),
(4, 4, 3, 2, 25000),
(5, 4, 1, 1, 55000),
(6, 5, 4, 1, 60000),
(7, 6, 6, 4, 45000),
(8, 7, 7, 2, 50000),
(9, 8, 8, 2, 80000),
(10, 9, 9, 1, 50000),
(11, 9, 10, 1, 30000),
(12, 10, 3, 3, 25000),
(13, 11, 6, 2, 45000),
(14, 12, 4, 2, 60000);

-- 7. Journal des actions
INSERT INTO journal_actions (id, utilisateur_id, action, entite, entite_id, details, cree_le) VALUES
(1, 3, 'creation', 'client', 1, 'Ajout passager Tiana Rakoto', '2026-12-02 09:00:00'),
(2, 1, 'connexion', 'utilisateur', 1, 'Connexion administrateur réussie', '2026-12-05 08:00:00'),
(3, 3, 'creation', 'reservation', 1, 'Réservation #1 créée (2 places Antananarivo -> Toamasina)', '2026-12-05 09:15:00'),
(4, 1, 'suppression', 'client', 6, 'Suppression logique du passager Voahirana Razafindrabe', '2026-12-05 16:00:00'),
(5, 3, 'creation', 'reservation', 6, 'Réservation #6 créée (4 places Antananarivo -> Toamasina)', '2026-12-06 09:30:00'),
(6, 2, 'modification', 'trajet', 5, 'Statut passé à ferme', '2026-12-06 11:00:00'),
(7, NULL, 'connexion_echouee', 'utilisateur', NULL, 'Tentative avec email inconnu', '2026-12-07 07:12:00'),
(8, 3, 'annulation', 'reservation', 5, 'Réservation #5 annulée', '2026-12-07 09:20:00'),
(9, 4, 'annulation', 'reservation', 11, 'Réservation #11 annulée', '2026-12-07 18:00:00'),
(10, 3, 'creation', 'reservation', 12, 'Réservation #12 créée (2 places Antananarivo -> Fianarantsoa)', '2026-12-08 08:10:00');