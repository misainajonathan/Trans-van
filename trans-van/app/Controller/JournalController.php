<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

/**
 * Écran /admin/journal : consultation du journal des actions sensibles (administrateur uniquement).
 */
class JournalController
{
    private const PER_PAGE = 25;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        // Défense en profondeur : la route est déjà protégée par RoleMiddleware.
        if (!$this->isAdmin()) {
            $this->app->halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $query = $this->app->request()->query;

        $action = $this->queryString($query, 'action');
        if ($action !== '' && !isset(AuditLogger::ACTIONS[$action])) {
            $action = '';
        }

        $utilisateur = mb_substr($this->queryString($query, 'utilisateur'), 0, 100);
        $du = $this->normalizeFilterDate($this->queryString($query, 'du'));
        $au = $this->normalizeFilterDate($this->queryString($query, 'au'));
        if ($du !== '' && $au !== '' && $du > $au) {
            [$du, $au] = [$au, $du];
        }

        $pageInt = filter_var($this->queryString($query, 'page'), FILTER_VALIDATE_INT);
        $page = ($pageInt !== false && $pageInt > 0) ? $pageInt : 1;

        $where = [];
        $params = [];

        if ($action !== '') {
            $where[] = 'action = ?';
            $params[] = $action;
        }

        if ($utilisateur !== '') {
            if (ctype_digit($utilisateur)) {
                // Uniquement des chiffres : numéro d'utilisateur exact.
                $where[] = 'utilisateur_id = ?';
                $params[] = (int) $utilisateur;
            } else {
                // Sinon : recherche dans le nom (ou l'e-mail saisi pour une connexion échouée).
                // '!' sert de caractère d'échappement (portable SQLite / MySQL).
                $where[] = "acteur LIKE ? ESCAPE '!'";
                $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $utilisateur) . '%';
            }
        }

        if ($du !== '') {
            $where[] = 'substr(cree_le, 1, 10) >= ?';
            $params[] = $du;
        }
        if ($au !== '') {
            $where[] = 'substr(cree_le, 1, 10) <= ?';
            $params[] = $au;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) . ' ' : '';

        $total = (int) $this->db->runQuery('SELECT COUNT(*) FROM audit_log ' . $whereSql, $params)->fetchColumn();
        $nbPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $nbPages) {
            $page = $nbPages;
        }
        $offset = ($page - 1) * self::PER_PAGE;

        $entries = $this->db->runQuery(
            'SELECT id, utilisateur_id, acteur, action, cible_type, cible_id, details, ip, cree_le '
            . 'FROM audit_log ' . $whereSql
            . 'ORDER BY id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset,
            $params
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('admin/journal', [
            'entries' => $entries,
            'actions' => AuditLogger::ACTIONS,
            'filters' => ['action' => $action, 'utilisateur' => $utilisateur, 'du' => $du, 'au' => $au],
            'has_active_filter' => $action !== '' || $utilisateur !== '' || $du !== '' || $au !== '',
            'page' => $page,
            'nbPages' => $nbPages,
            'total' => $total,
            'perPage' => self::PER_PAGE,
        ]);
    }

    private function isAdmin(): bool
    {
        $user = $_SESSION['utilisateur'] ?? null;

        return is_array($user) && ($user['role'] ?? null) === 'administrateur';
    }

    private function normalizeFilterDate(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return '';
        }

        return $date->format('Y-m-d');
    }

    /**
     * @param object $query
     */
    private function queryString($query, string $key): string
    {
        $value = $query->$key ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }
}