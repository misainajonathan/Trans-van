<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use PDO;

class DashboardModel
{
    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function commandesDuJour(): int
    {
        return (int) $this->db
            ->runQuery("SELECT COUNT(*) FROM reservations WHERE date(cree_le) = date('now', 'localtime')")
            ->fetchColumn();
    }

    public function commandesEnAttente(): int
    {
        return (int) $this->db
            ->runQuery("SELECT COUNT(*) FROM reservations WHERE statut = 'brouillon'")
            ->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function parJour(string $debut, string $fin): array
    {
        $statement = $this->db->runQuery(
            "SELECT date(r.cree_le) AS jour, SUM(l.quantite * l.prix_unitaire) AS total
             FROM reservations r
             JOIN lignes_reservation l ON l.reservation_id = r.id
             WHERE r.statut IN ('validee', 'terminee')
               AND date(r.cree_le) BETWEEN ? AND ?
             GROUP BY date(r.cree_le)
             ORDER BY jour",
            [$debut, $fin]
        );

        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        return $rows;
    }
}
