<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\TripController;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class TripControllerTest extends TestCase
{
    public function testIndexRendersTripsWithCategoryOrderedByDeparture(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard'), (2, 'VIP')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) VALUES "
            . "(1, 2, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert'), "
            . "(2, 1, 'Antananarivo', 'Antsirabe', '2026-12-09 08:00', 25000, 18, 'ouvert')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return isset($data['trips'])
                        && count($data['trips']) === 2
                        && $data['trips'][0]['destination'] === 'Antsirabe'
                        && $data['trips'][0]['categorie'] === 'Standard'
                        && $data['trips'][1]['destination'] === 'Toamasina'
                        && $data['trips'][1]['categorie'] === 'VIP';
                })
            );

        (new TripController($app, $database))->index();
    }

    public function testIndexRendersEmptyListWhenNoTripsExist(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return isset($data['trips']) && $data['trips'] === [];
                })
            );

        (new TripController($app, $this->createDatabase()))->index();
    }

    private function createDatabase(): SimplePdo
    {
        $database = new SimplePdo('sqlite::memory:');
        $database->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT NOT NULL)');
        $database->exec(
            'CREATE TABLE trajets ('
            . 'id INTEGER PRIMARY KEY, categorie_id INTEGER NOT NULL, origine TEXT NOT NULL, '
            . 'destination TEXT NOT NULL, depart_le TEXT NOT NULL, prix INTEGER NOT NULL, '
            . 'capacite INTEGER NOT NULL, statut TEXT NOT NULL)'
        );

        return $database;
    }
}