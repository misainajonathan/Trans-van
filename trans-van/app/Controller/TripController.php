<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class TripController
{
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
        $statement = $this->db->runQuery(
            'SELECT t.id, t.origine, t.destination, t.depart_le, t.prix, t.capacite, t.statut, c.nom AS categorie '
            . 'FROM trajets AS t '
            . 'INNER JOIN categories AS c ON c.id = t.categorie_id '
            . 'ORDER BY t.depart_le ASC, t.id ASC'
        );

        $this->app->render('trips/index', [
            'trips' => $statement->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }
}