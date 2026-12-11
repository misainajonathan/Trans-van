<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\DashboardModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class DashboardModelTest extends TestCase
{
    public function testDailyRevenueIncludesOnlyValidatedAndCompletedReservationsInRange(): void
    {
        $database = $this->createDatabase();
        $database->exec(
            "INSERT INTO reservations (id, statut, cree_le) VALUES
                (1, 'validee', '2026-12-01 09:00:00'),
                (2, 'terminee', '2026-12-02 09:00:00'),
                (3, 'brouillon', '2026-12-02 10:00:00'),
                (4, 'annulee', '2026-12-02 11:00:00'),
                (5, 'validee', '2026-11-30 09:00:00');
            INSERT INTO lignes_reservation (reservation_id, quantite, prix_unitaire) VALUES
                (1, 2, 100),
                (1, 1, 50),
                (2, 3, 100),
                (3, 1, 900),
                (4, 1, 900),
                (5, 1, 900);"
        );

        $result = (new DashboardModel($database))->parJour('2026-12-01', '2026-12-02');

        self::assertSame(['2026-12-01', '2026-12-02'], array_column($result, 'jour'));
        self::assertSame([250, 300], array_map('intval', array_column($result, 'total')));
        self::assertSame(550, array_sum(array_map('intval', array_column($result, 'total'))));
    }

    public function testDashboardCountersAreIndependentOfRevenueDateRange(): void
    {
        $database = $this->createDatabase();
        $database->exec(
            "INSERT INTO reservations (id, statut, cree_le) VALUES
                (1, 'brouillon', datetime('now', 'localtime')),
                (2, 'brouillon', '2000-01-01 09:00:00'),
                (3, 'validee', datetime('now', 'localtime'));"
        );

        $model = new DashboardModel($database);

        self::assertSame(2, $model->commandesEnAttente());
        self::assertSame(2, $model->commandesDuJour());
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
