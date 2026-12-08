<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ReservationModel;
use PDO;
use PHPUnit\Framework\TestCase;

class ReservationModelTest extends TestCase
{
    public function testReservationTotalUsesSnapshotsAndTracksAddedOrRemovedLines(): void
    {
        $db = $this->createDatabase();
        $model = new ReservationModel($db);
        $reservationId = $model->creer(1, 1);
        self::assertNotFalse($reservationId);

        self::assertTrue($model->ajouterLigne($reservationId, 1, 2));
        $db->exec('UPDATE trajets SET prix = 900 WHERE id = 1');
        self::assertTrue($model->ajouterLigne($reservationId, 1, 1));
        self::assertTrue($model->ajouterLigne($reservationId, 2, 1));

        $reservation = $model->trouver($reservationId);
        self::assertIsArray($reservation);
        self::assertSame(550, (int) $reservation['total']);
        $lines = $model->lignes($reservationId);
        self::assertCount(2, $lines);
        $prices = array_map(static function (array $line): int {
            return (int) $line['prix_unitaire'];
        }, $lines);
        sort($prices);
        self::assertSame([100, 150], $prices);
        self::assertTrue($model->supprimerLigne($reservationId, (int) $lines[0]['id']));
        $reservation = $model->trouver($reservationId);
        self::assertIsArray($reservation);
        self::assertSame(100, (int) $reservation['total']);
    }

    public function testClosedOrMissingTripsCannotBeAddedToReservation(): void
    {
        $db = $this->createDatabase();
        $model = new ReservationModel($db);
        $reservationId = $model->creer(1, 1);
        self::assertNotFalse($reservationId);

        self::assertFalse($model->ajouterLigne($reservationId, 3, 1));
        self::assertFalse($model->ajouterLigne($reservationId, 999, 1));
        self::assertFalse($model->ajouterLigne($reservationId, 1, 0));
        self::assertSame([], $model->lignes($reservationId));
    }

    private function createDatabase(): PDO
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec(
            "CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                prenom TEXT NOT NULL,
                nom TEXT NOT NULL,
                supprime_le TEXT
            );
            CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL
            );
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY,
                origine TEXT NOT NULL,
                destination TEXT NOT NULL,
                depart_le TEXT NOT NULL,
                prix INTEGER NOT NULL,
                statut TEXT NOT NULL
            );
            CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                statut TEXT NOT NULL DEFAULT 'brouillon',
                cree_le TEXT NOT NULL DEFAULT (datetime('now')),
                FOREIGN KEY (client_id) REFERENCES clients(id),
                FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
            );
            CREATE TABLE lignes_reservation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reservation_id INTEGER NOT NULL,
                trajet_id INTEGER NOT NULL,
                quantite INTEGER NOT NULL,
                prix_unitaire INTEGER NOT NULL,
                FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
                FOREIGN KEY (trajet_id) REFERENCES trajets(id),
                UNIQUE (reservation_id, trajet_id)
            );
            INSERT INTO clients VALUES (1, 'Tiana', 'Rakoto', NULL);
            INSERT INTO utilisateurs VALUES (1, 'Employé');
            INSERT INTO trajets VALUES (1, 'A', 'B', '2026-12-10 10:00', 150, 'ouvert');
            INSERT INTO trajets VALUES (2, 'C', 'D', '2026-12-11 10:00', 100, 'ouvert');
            INSERT INTO trajets VALUES (3, 'E', 'F', '2026-12-12 10:00', 200, 'ferme');"
        );

        return $db;
    }
}
