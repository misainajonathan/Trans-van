<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class ClientController
{
    private const PER_PAGE = 10;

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
        $query = $this->app->request()->query;
        $sortableColumns = [
            'nom' => 'nom',
            'prenom' => 'prenom',
            'telephone' => 'telephone',
            'email' => 'email',
            'cree_le' => 'cree_le',
        ];

        $sort = $this->queryString($query, 'sort');
        if (!isset($sortableColumns[$sort])) {
            $sort = 'nom';
        }

        $direction = strtolower($this->queryString($query, 'direction'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $search = $this->queryString($query, 'q');

        $status = strtolower($this->queryString($query, 'statut'));
        if (!in_array($status, ['actif', 'supprime', 'tous'], true)) {
            $status = 'actif';
        }

        $date = $this->normalizeFilterDate($this->queryString($query, 'date'));

        $pageRaw = $this->queryString($query, 'page');
        $pageInt = filter_var($pageRaw, FILTER_VALIDATE_INT);
        $page = ($pageInt !== false && $pageInt > 0) ? $pageInt : 1;

        $whereClauses = [];
        $parameters = [];

        if ($status === 'actif') {
            $whereClauses[] = 'deleted_at IS NULL AND supprime_le IS NULL';
        } elseif ($status === 'supprime') {
            $whereClauses[] = '(deleted_at IS NOT NULL OR supprime_le IS NOT NULL)';
        }

        if ($search !== '') {
            $whereClauses[] = '(prenom LIKE ? OR nom LIKE ? OR telephone LIKE ? OR COALESCE(email, \'\') LIKE ? OR COALESCE(adresse, \'\') LIKE ?)';
            $term = '%' . $search . '%';
            $parameters[] = $term;
            $parameters[] = $term;
            $parameters[] = $term;
            $parameters[] = $term;
            $parameters[] = $term;
        }

        if ($date !== '') {
            $whereClauses[] = 'substr(cree_le, 1, 10) = ?';
            $parameters[] = $date;
        }

        $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) . ' ' : '';

        $countStatement = $this->db->runQuery('SELECT COUNT(*) FROM clients ' . $whereSql, $parameters);
        $total = (int) $countStatement->fetchColumn();
        $nbPages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $nbPages) {
            $page = $nbPages;
        }
        $offset = ($page - 1) * self::PER_PAGE;

        $sql = 'SELECT id, prenom, nom, telephone, email, adresse, cree_le, supprime_le, deleted_at '
            . 'FROM clients '
            . $whereSql
            . 'ORDER BY ' . $sortableColumns[$sort] . ' ' . strtoupper($direction) . ', id ASC '
            . 'LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset;

        $clients = $this->db->runQuery($sql, $parameters)->fetchAll(PDO::FETCH_ASSOC);

        $filterParams = [
            'q' => $search,
            'statut' => $status !== 'actif' ? $status : '',
            'date' => $date,
        ];

        $sortUrls = [];
        foreach (array_keys($sortableColumns) as $column) {
            $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
            $params = array_filter(
                array_merge($filterParams, [
                    'sort' => $column,
                    'direction' => $nextDirection,
                ]),
                static function (string $value): bool {
                    return $value !== '';
                }
            );
            $sortUrls[$column] = 'clients?' . http_build_query($params);
        }

        $baseQueryParams = array_filter(
            array_merge($filterParams, [
                'sort' => $sort,
                'direction' => $direction,
            ]),
            static function (string $value): bool {
                return $value !== '';
            }
        );

        $prevUrl = 'clients?' . http_build_query(array_merge($baseQueryParams, ['page' => $page - 1]));
        $nextUrl = 'clients?' . http_build_query(array_merge($baseQueryParams, ['page' => $page + 1]));
        $hasActiveFilter = $search !== '' || $status !== 'actif' || $date !== '';

        $this->app->render('clients/liste', [
            'clients' => $clients,
            'page' => $page,
            'nbPages' => $nbPages,
            'sort' => $sort,
            'direction' => $direction,
            'sort_urls' => $sortUrls,
            'search' => $search,
            'statut' => $status,
            'date' => $date,
            'prev_url' => $prevUrl,
            'next_url' => $nextUrl,
            'has_active_filter' => $hasActiveFilter,
            'is_admin' => $this->isAdmin(),
            'nonce' => $this->cspNonce(),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function detail($id): void
    {
        $client = $this->trouver($id);
        if (!$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/detail', [
            'client' => $client,
            'is_admin' => $this->isAdmin(),
            'nonce' => $this->cspNonce(),
        ]);
    }

    /**
     * @param string|int|null $id
     */
    public function formulaire($id = null): void
    {
        $client = $id ? $this->trouver($id) : [];
        if ($id && !$client) {
            $this->app->notFound();
            return;
        }
        $this->app->render('clients/formulaire', [
            'client' => $client,
            'erreurs' => [],
            'nonce' => $this->cspNonce(),
        ]);
    }

    /**
     * @param string|int|null $id
     */
    public function enregistrer($id = null): void
    {
        if ($id && !$this->trouver($id)) {
            $this->app->notFound();
            return;
        }

        $data = $this->app->request()->data;
        $d = [
            'prenom' => trim($this->dataString($data, 'prenom')),
            'nom' => trim($this->dataString($data, 'nom')),
            'telephone' => trim($this->dataString($data, 'telephone')),
            'email' => trim($this->dataString($data, 'email')),
            'adresse' => trim($this->dataString($data, 'adresse')),
        ];

        $erreurs = [];
        if ($d['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }
        if ($d['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if ($d['telephone'] === '') {
            $erreurs['telephone'] = 'Le téléphone est obligatoire.';
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'E-mail invalide.';
        }

        if ($erreurs !== []) {
            if ($id) {
                $d['id'] = (int) $id;
            }
            $this->app->render('clients/formulaire', [
                'client' => $d,
                'erreurs' => $erreurs,
                'nonce' => $this->cspNonce(),
            ]);
            return;
        }

        $d['email'] = $d['email'] === '' ? null : $d['email'];
        $d['adresse'] = $d['adresse'] === '' ? null : $d['adresse'];

        if ($id) {
            $this->db->runQuery(
                'UPDATE clients SET prenom = ?, nom = ?, telephone = ?, email = ?, adresse = ? WHERE id = ? AND deleted_at IS NULL AND supprime_le IS NULL',
                [$d['prenom'], $d['nom'], $d['telephone'], $d['email'], $d['adresse'], (int) $id]
            );
        } else {
            $this->db->runQuery(
                'INSERT INTO clients (prenom, nom, telephone, email, adresse) VALUES (?, ?, ?, ?, ?)',
                [$d['prenom'], $d['nom'], $d['telephone'], $d['email'], $d['adresse']]
            );
        }

        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     */
    public function supprimer($id): void
    {
        $libelle = $this->libelleClient($id);
        $statement = $this->db->runQuery(
            "UPDATE clients SET deleted_at = datetime('now'), supprime_le = COALESCE(supprime_le, datetime('now')) WHERE id = ? AND deleted_at IS NULL",
            [(int) $id]
        );
        if ($statement->rowCount() > 0) {
            $this->audit->record('client.supprime', (int) $id, 'client', ['client' => $libelle]);
        }
        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     */
    public function supprimerDefinitivement($id): void
    {
        if (!$this->isAdmin()) {
            $this->app->halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $libelle = $this->libelleClient($id);
        $statement = $this->db->runQuery('DELETE FROM clients WHERE id = ?', [(int) $id]);
        if ($statement->rowCount() > 0) {
            $this->audit->record('client.supprime_definitivement', (int) $id, 'client', ['client' => $libelle]);
        }
        $this->app->redirect('/clients');
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|false
     */
    private function trouver($id)
    {
        $statement = $this->db->runQuery(
            'SELECT id, prenom, nom, telephone, email, adresse, cree_le, supprime_le, deleted_at FROM clients WHERE id = ? AND deleted_at IS NULL AND supprime_le IS NULL',
            [(int) $id]
        );

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Nom du client pour le journal (conservé même si la ligne est ensuite supprimée).
     *
     * @param string|int $id
     */
    private function libelleClient($id): ?string
    {
        $row = $this->db->runQuery('SELECT prenom, nom FROM clients WHERE id = ?', [(int) $id])
            ->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? trim((string) $row['prenom'] . ' ' . (string) $row['nom']) : null;
    }

    private function cspNonce(): string
    {
        $nonce = $this->app->get('csp_nonce');

        return is_string($nonce) ? $nonce : '';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentUser(): ?array
    {
        $user = $this->app->get('auth.user');
        if (is_array($user)) {
            return $user;
        }

        if (isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])) {
            return $_SESSION['utilisateur'];
        }

        return null;
    }

    private function isAdmin(): bool
    {
        $user = $this->currentUser();
        $role = is_array($user) ? ($user['role'] ?? null) : null;

        return $role === 'administrateur';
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
     * @param object $data
     */
    private function dataString($data, string $key): string
    {
        $value = $data->$key ?? '';

        return is_scalar($value) ? (string) $value : '';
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