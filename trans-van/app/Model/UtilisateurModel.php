<?php

namespace App\Model;

use PDO;

class UtilisateurModel
{
    /** @var PDO */
    private $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? new PDO(
            'sqlite:' . dirname(__DIR__, 2) . '/migrations/database/trans_van.sqlite'
        );
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    /**
     * @return array<string, mixed>|false
     */
    public function trouverParEmail(string $email)
    {
        $statement = $this->db->prepare('SELECT * FROM utilisateurs WHERE email = ?');
        $statement->execute([$email]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function creer(string $nom, string $email, string $hash): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, 'utilisateur')"
        );
        $statement->execute([$nom, $email, $hash]);
    }
}
