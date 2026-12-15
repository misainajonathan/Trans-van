<?php

declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;
use Throwable;

class ReservationModel
{
    /** @var PDO */
    private $db;

    /** @var string */
    private $base = 'SELECT r.*, c.prenom, c.nom,
                      COALESCE(SUM(l.quantite * l.prix_unitaire), 0) AS total
               FROM reservations r
               JOIN clients c ON c.id = r.client_id
               LEFT JOIN lignes_reservation l ON l.reservation_id = r.id';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? new PDO(
            'sqlite:' . dirname(__DIR__, 2) . '/migrations/database/trans_van.sqlite'
        );
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(
        string $recherche = '',
        string $statut = '',
        string $tri = 'id',
        string $ordre = 'desc'
    ): array
    {
        $colonnes = [
            'id' => 'r.id',
            'client' => 'c.nom',
            'date' => 'r.cree_le',
            'statut' => 'r.statut',
            'total' => 'total',
        ];
        $colonne = $colonnes[$tri] ?? 'r.id';
        $sens = $ordre === 'asc' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];
        if ($recherche !== '') {
            $where[] = '(c.nom LIKE ? OR c.prenom LIKE ?)';
            $params[] = '%' . $recherche . '%';
            $params[] = '%' . $recherche . '%';
        }
        if (in_array($statut, ['brouillon', 'validee', 'terminee', 'annulee'], true)) {
            $where[] = 'r.statut = ?';
            $params[] = $statut;
        }

        $sql = $this->base
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . " GROUP BY r.id ORDER BY $colonne $sens, r.id DESC";
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param int|string $id
     * @return array<string, mixed>|false
     */
    public function trouver($id)
    {
        $statement = $this->db->prepare($this->base . ' WHERE r.id = ? GROUP BY r.id');
        $statement->execute([$id]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param int|string $id
     * @return list<array<string, mixed>>
     */
    public function lignes($id): array
    {
        $statement = $this->db->prepare(
            'SELECT l.*, t.origine, t.destination, t.depart_le
             FROM lignes_reservation l
             JOIN trajets t ON t.id = l.trajet_id
             WHERE l.reservation_id = ?'
        );
        $statement->execute([$id]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function clients(): array
    {
        $statement = $this->db->query(
            'SELECT id, prenom, nom FROM clients WHERE supprime_le IS NULL ORDER BY nom'
        );
        if ($statement === false) {
            throw new RuntimeException('Impossible de charger les clients.');
        }

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function trajets(): array
    {
        $statement = $this->db->query(
            "SELECT id, origine, destination, depart_le, prix
             FROM trajets WHERE statut = 'ouvert' ORDER BY depart_le"
        );
        if ($statement === false) {
            throw new RuntimeException('Impossible de charger les trajets.');
        }

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param int|string $clientId
     * @param int|string $utilisateurId
     * @return int|false
     */
    public function creer($clientId, $utilisateurId)
    {
        $client = $this->db->prepare(
            'SELECT id FROM clients WHERE id = ? AND supprime_le IS NULL'
        );
        $client->execute([$clientId]);
        if ($client->fetchColumn() === false) {
            return false;
        }

        $statement = $this->db->prepare(
            'INSERT INTO reservations (client_id, utilisateur_id) VALUES (?, ?)'
        );
        $statement->execute([$clientId, $utilisateurId]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param int|string $id
     * @param int|string $trajetId
     */
    public function ajouterLigne($id, $trajetId, int $quantite): bool
    {
        if ($quantite < 1) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $trip = $this->db->prepare(
                "SELECT t.capacite - COALESCE((
                     SELECT SUM(l.quantite)
                     FROM lignes_reservation l
                     JOIN reservations r ON r.id = l.reservation_id
                     WHERE l.trajet_id = t.id AND r.statut <> 'annulee'
                 ), 0) AS places_restantes
                 FROM trajets t
                 WHERE t.id = ? AND t.statut = 'ouvert'"
            );
            $trip->execute([$trajetId]);
            $restantes = $trip->fetchColumn();
            if ($restantes === false || (int) $restantes < $quantite) {
                $this->db->rollBack();
                return false;
            }

            $update = $this->db->prepare(
                'UPDATE lignes_reservation
                 SET quantite = quantite + ?
                 WHERE reservation_id = ? AND trajet_id = ?'
            );
            $update->execute([$quantite, $id, $trajetId]);

            if ($update->rowCount() === 0) {
                $insert = $this->db->prepare(
                    "INSERT INTO lignes_reservation (reservation_id, trajet_id, quantite, prix_unitaire)
                     SELECT ?, id, ?, prix FROM trajets WHERE id = ? AND statut = 'ouvert'"
                );
                $insert->execute([$id, $quantite, $trajetId]);
                if ($insert->rowCount() !== 1) {
                    $this->db->rollBack();
                    return false;
                }
            }

            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param int|string $id
     * @param int|string $ligneId
     */
    public function supprimerLigne($id, $ligneId): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM lignes_reservation WHERE id = ? AND reservation_id = ?'
        );
        $statement->execute([$ligneId, $id]);

        return $statement->rowCount() === 1;
    }

    /**
     * @param int|string $id
     */
    public function changerStatut($id, string $statut): void
    {
        if (!in_array($statut, ['brouillon', 'validee', 'terminee', 'annulee'], true)) {
            throw new \InvalidArgumentException('Statut de réservation invalide.');
        }

        $statement = $this->db->prepare('UPDATE reservations SET statut = ? WHERE id = ?');
        $statement->execute([$statut, $id]);
    }
}
