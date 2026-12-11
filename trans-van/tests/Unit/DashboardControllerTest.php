<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Model\DashboardModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    public function testIndexUsesValidDateRangeAndProvidesMatchingRevenueTotals(): void
    {
        $database = $this->createDatabase();
        $database->exec(
            "INSERT INTO reservations (id, statut, cree_le) VALUES
                (1, 'validee', '2026-12-03 09:00:00'),
                (2, 'brouillon', '2026-12-03 10:00:00');
            INSERT INTO lignes_reservation (reservation_id, quantite, prix_unitaire) VALUES
                (1, 2, 100),
                (2, 1, 500);"
        );

        $app = $this->createAppMock([
            'debut' => '2026-12-01',
            'fin' => '2026-12-11',
        ]);
        $app->expects(self::once())
            ->method('render')
            ->with(
                'dashboard/index',
                self::callback(static function (array $data): bool {
                    return $data['debut'] === '2026-12-01'
                        && $data['fin'] === '2026-12-11'
                        && $data['jour'] === 0
                        && $data['attente'] === 1
                        && $data['ca'] === 200
                        && $data['jours'] === ['2026-12-03']
                        && $data['totaux'] === [200]
                        && $data['nonce'] === 'dashboard-test-nonce';
                })
            );

        (new DashboardController($app, new DashboardModel($database)))->index();
    }

    public function testIndexReplacesMalformedDatesWithSafeDefaults(): void
    {
        $app = $this->createAppMock([
            'debut' => '2026-02-30',
            'fin' => ['not-a-date'],
        ]);
        $app->expects(self::once())
            ->method('render')
            ->with(
                'dashboard/index',
                self::callback(static function (array $data): bool {
                    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['debut']) === 1
                        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['fin']) === 1
                        && $data['jours'] === []
                        && $data['totaux'] === [];
                })
            );

        (new DashboardController($app, new DashboardModel($this->createDatabase())))->index();
    }

    /**
     * @param array<string, mixed> $queryData
     * @return Engine&MockObject
     */
    private function createAppMock(array $queryData): Engine
    {
        $request = new \stdClass();
        $request->query = new Collection($queryData);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('get')->with('csp_nonce')->willReturn('dashboard-test-nonce');

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $database = new SimplePdo('sqlite::memory:');
        $database->exec(
            'CREATE TABLE reservations ('
            . 'id INTEGER PRIMARY KEY, statut TEXT NOT NULL, cree_le TEXT NOT NULL)'
        );
        $database->exec(
            'CREATE TABLE lignes_reservation ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, reservation_id INTEGER NOT NULL, '
            . 'quantite INTEGER NOT NULL, prix_unitaire INTEGER NOT NULL)'
        );

        return $database;
    }
}
