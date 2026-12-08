<?php

namespace App\Model;

use PDO;

class ClientModel
{
    private $db;

    public function __construct()
    {
        $this->db = new PDO('sqlite:' . __DIR__ . '/../../database/transvan.sqlite');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function compter()
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM clients WHERE supprime_le IS NULL')->fetchColumn();
    }

    public function lister($page)
    {
        $s = $this->db->prepare('SELECT * FROM clients WHERE supprime_le IS NULL ORDER BY nom LIMIT 10 OFFSET ?');
        $s->bindValue(1, ($page - 1) * 10, PDO::PARAM_INT);
        $s->execute();
        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    public function trouver($id)
    {
        $s = $this->db->prepare('SELECT * FROM clients WHERE id = ? AND supprime_le IS NULL');
        $s->execute([$id]);
        return $s->fetch(PDO::FETCH_ASSOC);
    }

    public function creer($d)
    {
        $s = $this->db->prepare('INSERT INTO clients (prenom, nom, telephone, email) VALUES (?, ?, ?, ?)');
        $s->execute([$d['prenom'], $d['nom'], $d['telephone'], $d['email']]);
    }

    public function modifier($id, $d)
    {
        $s = $this->db->prepare('UPDATE clients SET prenom = ?, nom = ?, telephone = ?, email = ? WHERE id = ?');
        $s->execute([$d['prenom'], $d['nom'], $d['telephone'], $d['email'], $id]);
    }

    public function supprimer($id)
    {
        $s = $this->db->prepare("UPDATE clients SET supprime_le = datetime('now') WHERE id = ?");
        $s->execute([$id]);
    }
}