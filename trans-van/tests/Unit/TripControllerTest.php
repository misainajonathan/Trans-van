<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\TripController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class TripControllerTest extends TestCase
{
    public function testEmptyTripListExplainsThatNoTripsAreAvailable(): void
    {
        $views = new Environment(new FilesystemLoader(dirname(__DIR__, 2) . '/app/views'));
        $html = $views->render('trips/index.twig', [
            'trips' => [],
        ]);

        self::assertStringContainsString('Aucun trajet disponible pour l\'instant.', $html);
    }

    public function testIndexRendersTripsWithCategoryOrderedByDeparture(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard'), (2, 'VIP')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) VALUES "
            . "(1, 2, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert'), "
            . "(2, 1, 'Antananarivo', 'Antsirabe', '2026-12-09 08:00', 25000, 18, 'ouvert')"
        );

        $app = $this->createIndexApp();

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
        $app = $this->createIndexApp();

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

    public function testReadOnlyUserDoesNotReceiveTripManagementActions(): void
    {
        $app = $this->createIndexApp([], 'utilisateur');
        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return $data['can_manage_trips'] === false;
                })
            );

        (new TripController($app, $this->createDatabase()))->index();
    }

    public function testManagerReceivesTripManagementActions(): void
    {
        $app = $this->createIndexApp([], 'gestionnaire');
        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return $data['can_manage_trips'] === true;
                })
            );

        (new TripController($app, $this->createDatabase()))->index();
    }

    public function testIndexSortsAllTripsByRequestedColumnAndDirection(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard'), (2, 'VIP')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) VALUES "
            . "(1, 1, 'Antananarivo', 'Antsirabe', '2026-12-10 06:30', 25000, 14, 'ouvert'), "
            . "(2, 2, 'Antananarivo', 'Toamasina', '2026-12-11 06:30', 55000, 14, 'ouvert'), "
            . "(3, 1, 'Antananarivo', 'Mahajanga', '2026-12-12 06:30', 40000, 14, 'ouvert')"
        );
        $app = $this->createIndexApp(['sort' => 'prix', 'direction' => 'desc']);

        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return $data['sort'] === 'prix'
                        && $data['direction'] === 'desc'
                        && array_column($data['trips'], 'destination') === [
                            'Toamasina',
                            'Mahajanga',
                            'Antsirabe',
                        ];
                })
            );

        (new TripController($app, $database))->index();
    }

    public function testIndexSearchesTripTextOnTheServer(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) VALUES "
            . "(1, 1, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert'), "
            . "(2, 1, 'Antananarivo', 'Antsirabe', '2026-12-11 06:30', 25000, 18, 'ouvert')"
        );
        $app = $this->createIndexApp(['q' => 'Toam']);

        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/index',
                $this->callback(static function (array $data): bool {
                    return $data['search'] === 'Toam'
                        && count($data['trips']) === 1
                        && $data['trips'][0]['destination'] === 'Toamasina';
                })
            );

        (new TripController($app, $database))->index();
    }

    public function testShowRendersTripDetailsAndItsCategory(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (2, 'VIP')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) "
            . "VALUES (8, 2, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'trips/show',
                $this->callback(static function (array $data): bool {
                    return isset($data['trip'])
                        && $data['trip']['id'] === 8
                        && $data['trip']['categorie'] === 'VIP'
                        && $data['trip']['destination'] === 'Toamasina';
                })
            );
        $app->expects($this->never())->method('halt');

        (new TripController($app, $database))->show('8');
    }

    public function testShowReturnsNotFoundForUnknownTrip(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();

        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Trajet introuvable.');
        $app->expects($this->never())->method('render');

        (new TripController($app, $this->createDatabase()))->show(999);
    }

    public function testCreateStoresTripAndRedirectsToList(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard')");
        $formData = [
            'origine' => 'Antananarivo',
            'destination' => 'Toamasina',
            'depart_le' => '2026-12-10T06:30',
            'categorie_id' => '1',
            'prix' => '55000',
            'capacite' => '14',
            'statut' => 'ouvert',
        ];
        $app = $this->createMappedApp($formData);
        $redirect = null;
        $app->map('redirect', static function (string $url) use (&$redirect): void {
            $redirect = $url;
        });

        (new TripController($app, $database))->create();

        $trip = $database->fetchRow('SELECT * FROM trajets WHERE id = 1');
        $this->assertNotNull($trip);
        $this->assertSame('2026-12-10 06:30', $trip['depart_le']);
        $this->assertSame(55000, (int) $trip['prix']);
        $this->assertSame(14, (int) $trip['capacite']);
        $this->assertSame('/trips', $redirect);
    }

    public function testCreateRendersValidationErrorsWithoutInserting(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard')");
        $formData = [
            'origine' => 'Antananarivo',
            'destination' => 'Antananarivo',
            'depart_le' => 'not-a-date',
            'categorie_id' => '99',
            'prix' => '-1',
            'capacite' => '0',
            'statut' => 'inconnu',
        ];
        $app = $this->createMappedApp($formData);
        $rendered = null;
        $app->map('render', static function (string $template, array $data) use (&$rendered): void {
            $rendered = [$template, $data];
        });

        (new TripController($app, $database))->create();

        $this->assertSame(0, (int) $database->fetchField('SELECT COUNT(*) FROM trajets'));
        $this->assertNotNull($rendered);
        $this->assertSame('trips/form', $rendered[0]);
        $this->assertGreaterThanOrEqual(5, count($rendered[1]['errors']));
    }

    public function testUpdateCannotReduceCapacityBelowNonCancelledReservations(): void
    {
        $database = $this->createDatabase();
        $database->exec("INSERT INTO categories (id, nom) VALUES (1, 'Standard')");
        $database->exec(
            "INSERT INTO trajets (id, categorie_id, origine, destination, depart_le, prix, capacite, statut) "
            . "VALUES (4, 1, 'Antananarivo', 'Toamasina', '2026-12-10 06:30', 55000, 14, 'ouvert')"
        );
        $database->exec("INSERT INTO reservations (id, statut) VALUES (1, 'confirmee'), (2, 'annulee')");
        $database->exec(
            'INSERT INTO lignes_reservation (reservation_id, trajet_id, quantite) VALUES (1, 4, 5), (2, 4, 3)'
        );
        $formData = [
            'origine' => 'Antananarivo',
            'destination' => 'Toamasina',
            'depart_le' => '2026-12-10T06:30',
            'categorie_id' => '1',
            'prix' => '55000',
            'capacite' => '4',
            'statut' => 'ouvert',
        ];
        $app = $this->createMappedApp($formData);
        $rendered = null;
        $app->map('render', static function (string $template, array $data) use (&$rendered): void {
            $rendered = [$template, $data];
        });

        (new TripController($app, $database))->update(4);

        $this->assertSame(14, (int) $database->fetchField('SELECT capacite FROM trajets WHERE id = 4'));
        $this->assertNotNull($rendered);
        $this->assertSame('trips/form', $rendered[0]);
        $this->assertStringContainsString('5', implode(' ', $rendered[1]['errors']));
    }

    private function createDatabase(): SimplePdo
    {
        $database = new SimplePdo('sqlite::memory:');
        $database->exec(
            'CREATE TABLE categories (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, description TEXT)'
        );
        $database->exec(
            'CREATE TABLE trajets ('
            . 'id INTEGER PRIMARY KEY, categorie_id INTEGER NOT NULL, origine TEXT NOT NULL, '
            . 'destination TEXT NOT NULL, depart_le TEXT NOT NULL, prix INTEGER NOT NULL, '
            . 'capacite INTEGER NOT NULL, statut TEXT NOT NULL, deleted_at TEXT)'
        );
        $database->exec(
            'CREATE TABLE reservations (id INTEGER PRIMARY KEY, statut TEXT NOT NULL)'
        );
        $database->exec(
            'CREATE TABLE lignes_reservation ('
            . 'reservation_id INTEGER NOT NULL, trajet_id INTEGER NOT NULL, quantite INTEGER NOT NULL)'
        );

        return $database;
    }

    /**
     * @param array<string, string> $query
     * @return Engine&MockObject
     */
    private function createIndexApp(array $query = [], string $role = 'utilisateur'): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('get')
            ->with('auth.user')
            ->willReturn(['id' => 1, 'role' => $role]);
        $app->method('request')
            ->willReturn((object) ['query' => new Collection($query)]);

        return $app;
    }

    /**
     * @param array<string, string> $formData
     */
    private function createMappedApp(array $formData): Engine
    {
        $app = new Engine();
        $app->map('request', static function () use ($formData) {
            return (object) ['data' => (object) $formData];
        });

        return $app;
    }
}