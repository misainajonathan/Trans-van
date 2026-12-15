<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ReservationModel;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class ReservationModelTest extends TestCase
{
    public function testAddingLinesCannotExceedCapacityAndCancelledReservationsFreeSeats(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('CREATE TABLE trajets (
            id INTEGER PRIMARY KEY,
            capacite INTEGER NOT NULL,
            statut TEXT NOT NULL,
            prix INTEGER NOT NULL
        )');
        $db->exec('CREATE TABLE reservations (
            id INTEGER PRIMARY KEY,
            statut TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE lignes_reservation (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reservation_id INTEGER NOT NULL,
            trajet_id INTEGER NOT NULL,
            quantite INTEGER NOT NULL,
            prix_unitaire INTEGER NOT NULL,
            UNIQUE (reservation_id, trajet_id)
        )');
        $db->exec("INSERT INTO trajets (id, capacite, statut, prix) VALUES (1, 14, 'ouvert', 55000)");
        $db->exec("INSERT INTO reservations (id, statut) VALUES (1, 'validee'), (2, 'validee'), (3, 'brouillon')");
        $db->exec('INSERT INTO lignes_reservation (reservation_id, trajet_id, quantite, prix_unitaire)
            VALUES (1, 1, 2, 55000), (2, 1, 1, 55000)');

        $model = new ReservationModel($db);

        self::assertTrue($model->ajouterLigne(3, 1, 11));
        self::assertFalse($model->ajouterLigne(3, 1, 1));
        $quantityStatement = $db->query(
            'SELECT quantite FROM lignes_reservation WHERE reservation_id = 3 AND trajet_id = 1'
        );
        self::assertInstanceOf(PDOStatement::class, $quantityStatement);
        self::assertSame(11, (int) $quantityStatement->fetchColumn());

        $db->exec("UPDATE reservations SET statut = 'annulee' WHERE id = 1");
        self::assertTrue($model->ajouterLigne(3, 1, 1));
    }
}