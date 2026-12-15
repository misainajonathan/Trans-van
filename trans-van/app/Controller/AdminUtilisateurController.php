<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Gestion des rôles (administrateur uniquement). Chaque changement est journalisé.
 */
class AdminUtilisateurController
{
    /** @var array<string, string> code du rôle => libellé */
    public const ROLES = [
        'utilisateur' => 'Utilisateur',
        'gestionnaire' => 'Gestionnaire',
        'administrateur' => 'Administrateur',
    ];

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var AuditLogger */
    private $audit;

    public function __construct(Engine $app, SimplePdo $db, AuditLogger $audit)
    {
        $this->app = $app;
        $this->db = $db;
        $this->audit = $audit;
    }

    public function liste(): void
    {
        if (!$this->isAdmin()) {
            $this->app->halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $utilisateurs = $this->db->runQuery(
            'SELECT id, nom, email, role, cree_le FROM utilisateurs ORDER BY nom ASC, id ASC'
        )->fetchAll(PDO::FETCH_ASSOC);

        $majRaw = $this->app->request()->query->maj ?? '';
        $maj = is_scalar($majRaw) && ctype_digit((string) $majRaw) ? (int) $majRaw : 0;

        $this->app->render('admin/utilisateurs', [
            'utilisateurs' => $utilisateurs,
            'roles' => self::ROLES,
            'moi' => $this->currentUserId(),
            'maj' => $maj,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function changerRole($id): void
    {
        if (!$this->isAdmin()) {
            $this->app->halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $id = (int) $id;
        $nouveau = $this->postString('role');
        if (!isset(self::ROLES[$nouveau])) {
            $this->app->halt(400, 'Rôle invalide.');
            return;
        }

        // Un administrateur ne peut pas modifier son propre rôle (évite de se retirer l'accès).
        if ($id === $this->currentUserId()) {
            $this->app->halt(400, 'Vous ne pouvez pas modifier votre propre rôle.');
            return;
        }

        $cible = $this->db->runQuery('SELECT id, nom, role FROM utilisateurs WHERE id = ?', [$id])
            ->fetch(PDO::FETCH_ASSOC);
        if (!is_array($cible)) {
            $this->app->notFound();
            return;
        }

        $ancien = (string) $cible['role'];
        if ($ancien !== $nouveau) {
            $this->db->runQuery('UPDATE utilisateurs SET role = ? WHERE id = ?', [$nouveau, $id]);
            $this->audit->record('utilisateur.role_modifie', $id, 'utilisateur', [
                'utilisateur' => (string) $cible['nom'],
                'ancien_role' => $ancien,
                'nouveau_role' => $nouveau,
            ]);
        }

        $this->app->redirect('/admin/utilisateurs?maj=' . $id);
    }

    private function currentUserId(): ?int
    {
        $user = $_SESSION['utilisateur'] ?? null;

        return is_array($user) && isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null;
    }

    private function isAdmin(): bool
    {
        $user = $_SESSION['utilisateur'] ?? null;

        return is_array($user) && ($user['role'] ?? null) === 'administrateur';
    }

    private function postString(string $key): string
    {
        $value = $this->app->request()->data->$key;

        return is_string($value) ? $value : '';
    }
}