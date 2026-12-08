<?php

namespace App\Model;

use PDO;
use RuntimeException;

class ClientModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = new PDO(
            'sqlite:' . dirname(__DIR__, 2) . '/migrations/database/trans_van.sqlite'
        );
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function compter(): int
    {
        $statement = $this->db->query('SELECT COUNT(*) FROM clients WHERE supprime_le IS NULL');
        if ($statement === false) {
            throw new RuntimeException('Failed to count active clients.');
        }

        return (int) $statement->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function lister(int $page): array
    {
        $s = $this->db->prepare('SELECT * FROM clients WHERE supprime_le IS NULL ORDER BY nom LIMIT 10 OFFSET ?');
        $s->bindValue(1, ($page - 1) * 10, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|false
     */
    public function trouver($id)
    {
        $s = $this->db->prepare('SELECT * FROM clients WHERE id = ? AND supprime_le IS NULL');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array{prenom: string, nom: string, telephone: string, email: string|null} $d
     */
    public function creer(array $d): void
    {
        $s = $this->db->prepare('INSERT INTO clients (prenom, nom, telephone, email) VALUES (?, ?, ?, ?)');
        $s->execute([$d['prenom'], $d['nom'], $d['telephone'], $d['email']]);
    }

    /**
     * @param string|int $id
     * @param array{prenom: string, nom: string, telephone: string, email: string|null} $d
     */
    public function modifier($id, array $d): void
    {
        $s = $this->db->prepare('UPDATE clients SET prenom = ?, nom = ?, telephone = ?, email = ? WHERE id = ?');
        $s->execute([$d['prenom'], $d['nom'], $d['telephone'], $d['email'], $id]);
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $s = $this->db->prepare("UPDATE clients SET supprime_le = datetime('now') WHERE id = ?");
        $s->execute([$id]);
    }
}