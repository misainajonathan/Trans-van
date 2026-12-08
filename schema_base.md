### Schéma relationnel de la base de données (`Trans-van`)

```mermaid
erDiagram
    UTILISATEURS {
        INTEGER id PK
        TEXT nom
        TEXT email UK
        TEXT mot_de_passe_hash
        TEXT role
        TEXT cree_le
    }

    CLIENTS {
        INTEGER id PK
        TEXT prenom
        TEXT nom
        TEXT telephone
        TEXT email UK
        TEXT adresse
        TEXT cree_le
        TEXT supprime_le
    }

    CATEGORIES {
        INTEGER id PK
        TEXT nom UK
        TEXT description
    }

    TRAJETS {
        INTEGER id PK
        INTEGER categorie_id FK
        TEXT origine
        TEXT destination
        TEXT depart_le
        INTEGER prix
        INTEGER capacite
        TEXT statut
        TEXT cree_le
    }

    RESERVATIONS {
        INTEGER id PK
        INTEGER client_id FK
        INTEGER utilisateur_id FK
        TEXT statut
        TEXT cree_le
    }

    LIGNES_RESERVATION {
        INTEGER id PK
        INTEGER reservation_id FK
        INTEGER trajet_id FK
        INTEGER quantite
        INTEGER prix_unitaire
    }

    JOURNAL_ACTIONS {
        INTEGER id PK
        INTEGER utilisateur_id FK
        TEXT action
        TEXT entite
        INTEGER entite_id
        TEXT details
        TEXT cree_le
    }

    CATEGORIES ||--o{ TRAJETS : "classe (1,N)"
    CLIENTS ||--o{ RESERVATIONS : "effectue (1,N)"
    UTILISATEURS ||--o{ RESERVATIONS : "enregistre (1,N)"
    RESERVATIONS ||--|{ LIGNES_RESERVATION : "contient (1,N)"
    TRAJETS ||--o{ LIGNES_RESERVATION : "concerne (0,N)"
    UTILISATEURS ||--o{ JOURNAL_ACTIONS : "trace (0,N)"