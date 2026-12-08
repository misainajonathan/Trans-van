### Modèle de données — Attributs, types, clés et contraintes (`Trans-van`)

> **Règle générale SQLite** : `PRAGMA foreign_keys = ON;` est activé pour appliquer l'intégrité référentielle. Le rôle `Visiteur` n'est pas enregistré en base (utilisateur non authentifié).

---

#### 1. `utilisateurs` (Comptes de l'application)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique de l'utilisateur |
| `nom` | `TEXT` | `NOT NULL` | Nom complet de l'employé ou administrateur |
| `email` | `TEXT` | `NOT NULL UNIQUE` | Adresse e-mail servant d'identifiant de connexion |
| `mot_de_passe_hash` | `TEXT` | `NOT NULL` | Mot de passe chiffré (`password_hash`) |
| `role` | `TEXT` | `NOT NULL DEFAULT 'utilisateur'`, `CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur'))` | Niveau d'autorisation dans l'application |
| `cree_le` | `TEXT` | `NOT NULL DEFAULT (datetime('now'))` | Date et heure de création du compte |

---

#### 2. `clients` (Passagers)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique du passager |
| `prenom` | `TEXT` | `NOT NULL` | Prénom du passager |
| `nom` | `TEXT` | `NOT NULL` | Nom de famille du passager |
| `telephone` | `TEXT` | `NOT NULL` | Numéro de contact |
| `email` | `TEXT` | `UNIQUE` | Adresse e-mail optionnelle (unique si renseignée) |
| `adresse` | `TEXT` | — | Ville ou adresse du passager |
| `cree_le` | `TEXT` | `NOT NULL DEFAULT (datetime('now'))` | Date de création de la fiche |
| `supprime_le` | `TEXT` | — | Date de suppression logique (`NULL` = actif) |

---

#### 3. `categories` (Catégories de trajets)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique de la catégorie |
| `nom` | `TEXT` | `NOT NULL UNIQUE` | Libellé unique (ex. `Standard`, `VIP`, `Express`) |
| `description` | `TEXT` | — | Détails sur le confort ou les prestations |

---

#### 4. `trajets` (Départs / Billets proposés)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique du trajet |
| `categorie_id` | `INTEGER` | `NOT NULL`, `FOREIGN KEY -> categories(id) ON DELETE RESTRICT` | Catégorie associée (interdit de supprimer une catégorie utilisée) |
| `origine` | `TEXT` | `NOT NULL`, `CHECK (origine <> destination)` | Ville de départ (différente de la destination) |
| `destination` | `TEXT` | `NOT NULL`, `CHECK (origine <> destination)` | Ville d'arrivée |
| `depart_le` | `TEXT` | `NOT NULL` | Date et heure de départ (`YYYY-MM-DD HH:MM`) |
| `prix` | `INTEGER` | `NOT NULL CHECK (prix >= 0)` | Tarif unitaire en Ariary (sans décimales) |
| `capacite` | `INTEGER` | `NOT NULL CHECK (capacite > 0)` | Nombre total de places disponibles |
| `statut` | `TEXT` | `NOT NULL DEFAULT 'ouvert'`, `CHECK (statut IN ('ouvert', 'ferme'))` | État du départ (ouvert ou fermé aux réservations) |
| `cree_le` | `TEXT` | `NOT NULL DEFAULT (datetime('now'))` | Date de création du trajet |

---

#### 5. `reservations` (Commandes passagers)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique de la réservation |
| `client_id` | `INTEGER` | `NOT NULL`, `FOREIGN KEY -> clients(id) ON DELETE RESTRICT` | Passager concerné (suppression physique bloquée si lié) |
| `utilisateur_id` | `INTEGER` | `NOT NULL`, `FOREIGN KEY -> utilisateurs(id) ON DELETE RESTRICT` | Employé ayant enregistré la réservation |
| `statut` | `TEXT` | `NOT NULL DEFAULT 'en_attente'`, `CHECK (statut IN ('en_attente', 'confirmee', 'annulee'))` | État de la réservation |
| `cree_le` | `TEXT` | `NOT NULL DEFAULT (datetime('now'))` | Date et heure de saisie |

---

#### 6. `lignes_reservation` (Détail des places réservées)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique de la ligne |
| `reservation_id` | `INTEGER` | `NOT NULL`, `FOREIGN KEY -> reservations(id) ON DELETE CASCADE`, `UNIQUE (reservation_id, trajet_id)` | Réservation parente (supprimée en cascade si la réservation est effacée) |
| `trajet_id` | `INTEGER` | `NOT NULL`, `FOREIGN KEY -> trajets(id) ON DELETE RESTRICT`, `UNIQUE (reservation_id, trajet_id)` | Trajet réservé (un seul enregistrement par trajet dans une même réservation) |
| `quantite` | `INTEGER` | `NOT NULL CHECK (quantite > 0)` | Nombre de places réservées |
| `prix_unitaire` | `INTEGER` | `NOT NULL CHECK (prix_unitaire >= 0)` | Tarif figé en Ariary au moment de la réservation |

---

#### 7. `journal_actions` (Historique et audit)
| Attribut | Type SQLite | Clés & Contraintes | Description |
|---|---|---|---|
| `id` | `INTEGER` | `PRIMARY KEY AUTOINCREMENT` | Identifiant unique de l'entrée d'audit |
| `utilisateur_id` | `INTEGER` | `FOREIGN KEY -> utilisateurs(id) ON DELETE SET NULL` | Auteur de l'action (`NULL` si action anonyme ou compte supprimé) |
| `action` | `TEXT` | `NOT NULL` | Type d'opération (`creation`, `modification`, `suppression`, `connexion`) |
| `entite` | `TEXT` | `NOT NULL` | Table ou ressource ciblée (`client`, `reservation`, `trajet`, etc.) |
| `entite_id` | `INTEGER` | — | Identifiant de l'enregistrement concerné |
| `details` | `TEXT` | — | Informations complémentaires sur l'action |
| `cree_le` | `TEXT` | `NOT NULL DEFAULT (datetime('now'))` | Horodatage de l'événement |

---

#### Index créés pour les performances
* `idx_clients_nom` sur `clients(nom, prenom)`
* `idx_trajets_categorie` sur `trajets(categorie_id)`
* `idx_trajets_parcours` sur `trajets(origine, destination, depart_le)`
* `idx_reservations_client` sur `reservations(client_id)`
* `idx_reservations_user` sur `reservations(utilisateur_id)`
* `idx_reservations_statut` sur `reservations(statut)`
* `idx_lignes_reservation` sur `lignes_reservation(reservation_id)`
* `idx_lignes_trajet` sur `lignes_reservation(trajet_id)`
* `idx_journal_date` sur `journal_actions(cree_le)`