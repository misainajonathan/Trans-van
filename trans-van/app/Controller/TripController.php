<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class TripController
{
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

    public function index(): void
    {
        $query = $this->app->request()->query;
        $sortableColumns = [
            'origine' => 't.origine',
            'destination' => 't.destination',
            'depart_le' => 't.depart_le',
            'categorie' => 'c.nom',
            'prix' => 't.prix',
            'capacite' => 't.capacite',
            'statut' => 't.statut',
        ];

        $sort = $this->queryString($query, 'sort');
        if (!isset($sortableColumns[$sort])) {
            $sort = 'depart_le';
        }

        $direction = strtolower($this->queryString($query, 'direction'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'asc';
        }

        $search = $this->queryString($query, 'q');

        $status = strtolower($this->queryString($query, 'statut'));
        if (!in_array($status, ['ouvert', 'ferme'], true)) {
            $status = '';
        }

        $categoryRaw = $this->queryString($query, 'categorie');
        $categoryId = filter_var($categoryRaw, FILTER_VALIDATE_INT);
        $category = ($categoryId !== false && $categoryId > 0) ? (string) $categoryId : '';

        $date = $this->normalizeFilterDate($this->queryString($query, 'date'));

        $whereClauses = ['t.deleted_at IS NULL'];
        $parameters = [];

        if ($search !== '') {
            $whereClauses[] = '(t.origine LIKE ? OR t.destination LIKE ? OR c.nom LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $parameters[] = $searchTerm;
            $parameters[] = $searchTerm;
            $parameters[] = $searchTerm;
        }

        if ($status !== '') {
            $whereClauses[] = 't.statut = ?';
            $parameters[] = $status;
        }

        if ($category !== '') {
            $whereClauses[] = 't.categorie_id = ?';
            $parameters[] = (int) $category;
        }

        if ($date !== '') {
            $whereClauses[] = 'substr(t.depart_le, 1, 10) = ?';
            $parameters[] = $date;
        }

        $sql = 'SELECT t.id, t.origine, t.destination, t.depart_le, t.prix, t.capacite, t.statut, c.nom AS categorie '
            . 'FROM trajets AS t '
            . 'INNER JOIN categories AS c ON c.id = t.categorie_id ';

        if ($whereClauses !== []) {
            $sql .= 'WHERE ' . implode(' AND ', $whereClauses) . ' ';
        }

        $sql .= 'ORDER BY ' . $sortableColumns[$sort] . ' ' . strtoupper($direction) . ', t.id ASC';

        $statement = $this->db->runQuery($sql, $parameters);
        $categories = $this->db->runQuery('SELECT id, nom FROM categories ORDER BY nom ASC')
            ->fetchAll(PDO::FETCH_ASSOC);

        $activeFilters = [
            'q' => $search,
            'statut' => $status,
            'categorie' => $category,
            'date' => $date,
        ];

        $sortUrls = [];
        foreach (array_keys($sortableColumns) as $column) {
            $nextDirection = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
            $params = array_filter(
                array_merge($activeFilters, [
                    'sort' => $column,
                    'direction' => $nextDirection,
                ]),
                static function (string $value): bool {
                    return $value !== '';
                }
            );
            $sortUrls[$column] = 'trips?' . http_build_query($params);
        }

        $hasActiveFilter = $search !== '' || $status !== '' || $category !== '' || $date !== '';

        $this->app->render('trips/index', [
            'trips' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'categories' => $categories,
            'can_manage_trips' => $this->canManageTrips(),
            'sort' => $sort,
            'direction' => $direction,
            'sort_urls' => $sortUrls,
            'search' => $search,
            'statut' => $status,
            'categorie' => $category,
            'date' => $date,
            'has_active_filter' => $hasActiveFilter,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $statement = $this->db->runQuery(
            'SELECT t.id, t.origine, t.destination, t.depart_le, t.prix, t.capacite, t.statut, '
            . 'c.nom AS categorie, c.description AS description_categorie '
            . 'FROM trajets AS t '
            . 'INNER JOIN categories AS c ON c.id = t.categorie_id '
            . 'WHERE t.id = ? AND t.deleted_at IS NULL',
            [(int) $id]
        );
        $trip = $statement->fetch(PDO::FETCH_ASSOC);

        if ($trip === false) {
            $this->app->halt(404, 'Trajet introuvable.');
            return;
        }

        $this->app->render('trips/show', [
            'trip' => $trip,
            'can_manage_trips' => $this->canManageTrips(),
            'can_hard_delete' => $this->isAdmin(),
        ]);
    }

    public function createForm(): void
    {
        $this->renderForm([], [], '/trips/nouveau', 'Créer un trajet');
    }

    public function create(): void
    {
        $trip = $this->readFormData();
        $errors = $this->validateTrip($trip);

        if ($errors !== []) {
            $this->renderForm($trip, $errors, '/trips/nouveau', 'Créer un trajet');
            return;
        }

        $this->db->runQuery(
            'INSERT INTO trajets (categorie_id, origine, destination, depart_le, prix, capacite, statut) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                (int) $trip['categorie_id'],
                $trip['origine'],
                $trip['destination'],
                $trip['depart_le'],
                (int) $trip['prix'],
                (int) $trip['capacite'],
                $trip['statut'],
            ]
        );

        $this->app->redirect('/trips');
    }

    /**
     * @param string|int $id
     */
    public function editForm($id): void
    {
        $trip = $this->findTrip($id);
        if ($trip === false) {
            $this->app->halt(404, 'Trajet introuvable.');
            return;
        }

        $trip['depart_le'] = str_replace(' ', 'T', substr((string) $trip['depart_le'], 0, 16));
        $this->renderForm($trip, [], '/trips/' . (int) $id . '/modifier', 'Modifier le trajet');
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $existingTrip = $this->findTrip($id);
        if ($existingTrip === false) {
            $this->app->halt(404, 'Trajet introuvable.');
            return;
        }

        $trip = $this->readFormData();
        $errors = $this->validateTrip($trip);
        $reservedSeats = $this->reservedSeats((int) $id);
        if ((int) $trip['capacite'] < $reservedSeats) {
            $errors[] = 'La capacité ne peut pas être inférieure aux places déjà réservées ('
                . $reservedSeats . ').';
        }

        if ($errors !== []) {
            $trip['id'] = (int) $id;
            $this->renderForm(
                $trip,
                $errors,
                '/trips/' . (int) $id . '/modifier',
                'Modifier le trajet'
            );
            return;
        }

        $this->db->runQuery(
            'UPDATE trajets SET categorie_id = ?, origine = ?, destination = ?, depart_le = ?, '
            . 'prix = ?, capacite = ?, statut = ? WHERE id = ? AND deleted_at IS NULL',
            [
                (int) $trip['categorie_id'],
                $trip['origine'],
                $trip['destination'],
                $trip['depart_le'],
                (int) $trip['prix'],
                (int) $trip['capacite'],
                $trip['statut'],
                (int) $id,
            ]
        );

        $this->app->redirect('/trips/' . (int) $id);
    }

    /**
     * @param string|int $id
     */
    public function delete($id): void
    {
        $libelle = $this->libelleTrip($id);
        $statement = $this->db->runQuery(
            "UPDATE trajets SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL",
            [(int) $id]
        );
        if ($statement->rowCount() > 0) {
            $this->audit->record('trajet.supprime', (int) $id, 'trajet', ['trajet' => $libelle]);
        }

        $this->app->redirect('/trips');
    }

    /**
     * @param string|int $id
     */
    public function forceDelete($id): void
    {
        if (!$this->isAdmin()) {
            $this->app->halt(403, 'Accès réservé à l’administrateur.');
            return;
        }

        $libelle = $this->libelleTrip($id);
        $statement = $this->db->runQuery('DELETE FROM trajets WHERE id = ?', [(int) $id]);
        if ($statement->rowCount() > 0) {
            $this->audit->record('trajet.supprime_definitivement', (int) $id, 'trajet', ['trajet' => $libelle]);
        }
        $this->app->redirect('/trips');
    }

    /**
     * @return array<string, string>
     */
    private function readFormData(): array
    {
        $data = $this->app->request()->data;
        $departure = $this->dataString($data, 'depart_le');

        return [
            'origine' => trim($this->dataString($data, 'origine')),
            'destination' => trim($this->dataString($data, 'destination')),
            'depart_le' => $departure,
            'categorie_id' => trim($this->dataString($data, 'categorie_id')),
            'prix' => trim($this->dataString($data, 'prix')),
            'capacite' => trim($this->dataString($data, 'capacite')),
            'statut' => trim($this->dataString($data, 'statut')),
        ];
    }

    /**
     * @param array<string, string> $trip
     * @return list<string>
     */
    private function validateTrip(array &$trip): array
    {
        $errors = [];

        if ($trip['origine'] === '' || $trip['destination'] === '') {
            $errors[] = 'L’origine et la destination sont obligatoires.';
        } elseif (mb_strtolower($trip['origine']) === mb_strtolower($trip['destination'])) {
            $errors[] = 'L’origine doit être différente de la destination.';
        }

        $departure = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $trip['depart_le']);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if ($departure === false || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            $errors[] = 'La date et l’heure de départ sont invalides.';
        } else {
            $trip['depart_le'] = $departure->format('Y-m-d H:i');
        }

        $categoryId = filter_var($trip['categorie_id'], FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            $errors[] = 'Sélectionnez une catégorie valide.';
        } else {
            $category = $this->db->runQuery('SELECT id FROM categories WHERE id = ?', [$categoryId]);
            if ($category->fetchColumn() === false) {
                $errors[] = 'La catégorie sélectionnée n’existe pas.';
            }
        }

        $price = filter_var($trip['prix'], FILTER_VALIDATE_INT);
        if ($price === false || $price < 0) {
            $errors[] = 'Le prix doit être un nombre entier positif ou nul.';
        }

        $capacity = filter_var($trip['capacite'], FILTER_VALIDATE_INT);
        if ($capacity === false || $capacity < 1) {
            $errors[] = 'La capacité doit être un nombre entier supérieur à zéro.';
        }

        if (!in_array($trip['statut'], ['ouvert', 'ferme'], true)) {
            $errors[] = 'Sélectionnez un statut valide.';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $trip
     * @param list<string> $errors
     */
    private function renderForm(array $trip, array $errors, string $action, string $title): void
    {
        $categories = $this->db->runQuery('SELECT id, nom FROM categories ORDER BY nom ASC')
            ->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('trips/form', [
            'trip' => $trip,
            'errors' => $errors,
            'categories' => $categories,
            'form_action' => $action,
            'form_title' => $title,
        ]);
    }

    /**
     * @param string|int $id
     * @return array<string, mixed>|false
     */
    private function findTrip($id)
    {
        $statement = $this->db->runQuery(
            'SELECT id, categorie_id, origine, destination, depart_le, prix, capacite, statut '
            . 'FROM trajets WHERE id = ? AND deleted_at IS NULL',
            [(int) $id]
        );

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Description du trajet pour le journal (conservée même si la ligne est ensuite supprimée).
     *
     * @param string|int $id
     */
    private function libelleTrip($id): ?string
    {
        $row = $this->db->runQuery('SELECT origine, destination, depart_le FROM trajets WHERE id = ?', [(int) $id])
            ->fetch(PDO::FETCH_ASSOC);

        return is_array($row)
            ? $row['origine'] . ' → ' . $row['destination'] . ' (' . $row['depart_le'] . ')'
            : null;
    }

    private function reservedSeats(int $tripId): int
    {
        $statement = $this->db->runQuery(
            "SELECT COALESCE(SUM(l.quantite), 0) FROM lignes_reservation AS l "
            . "INNER JOIN reservations AS r ON r.id = l.reservation_id "
            . "WHERE l.trajet_id = ? AND r.statut <> 'annulee'",
            [$tripId]
        );

        return (int) $statement->fetchColumn();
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

    private function canManageTrips(): bool
    {
        $user = $this->currentUser();
        $role = is_array($user) ? ($user['role'] ?? null) : null;

        return is_string($role) && in_array($role, ['gestionnaire', 'administrateur'], true);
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