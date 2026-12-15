<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ReservationModel;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class ReservationModelTest extends TestCase
{
    public function testListingFiltersByClientAndStatusAndSortsByTotal(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec('CREATE TABLE clients (
            id INTEGER PRIMARY KEY,
            prenom TEXT NOT NULL,
            nom TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE reservations (
            id INTEGER PRIMARY KEY,
            client_id INTEGER NOT NULL,
            statut TEXT NOT NULL,
            cree_le TEXT NOT NULL
        )');
        $db->exec('CREATE TABLE lignes_reservation (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reservation_id INTEGER NOT NULL,
            trajet_id INTEGER NOT NULL,
            quantite INTEGER NOT NULL,
            prix_unitaire INTEGER NOT NULL
        )');
        $db->exec("INSERT INTO clients (id, prenom, nom) VALUES
            (1, 'Miora', 'Rasoamanarivo'), (2, 'Faly', 'Randria'), (3, 'Solo', 'Rasolofo')");
        $db->exec("INSERT INTO reservations (id, client_id, statut, cree_le) VALUES
            (1, 1, 'validee', '2026-12-01'),
            (2, 2, 'annulee', '2026-12-02'),
            (3, 3, 'brouillon', '2026-12-03')");
        $db->exec('INSERT INTO lignes_reservation (reservation_id, trajet_id, quantite, prix_unitaire) VALUES
            (1, 1, 1, 3000), (2, 2, 1, 5000), (3, 3, 1, 1000)');

        $model = new ReservationModel($db);

        self::assertSame([3], array_map(
            'intval',
            array_column($model->lister('rasolofo'), 'id')
        ));
        self::assertSame([2], array_map(
            'intval',
            array_column($model->lister('', 'annulee'), 'id')
        ));
        self::assertSame([2, 1, 3], array_map(
            'intval',
            array_column($model->lister('', '', 'total', 'desc'), 'id')
        ));
    }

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