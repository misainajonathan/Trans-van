<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\TestCase;

class ReservationStatusMigrationTest extends TestCase
{
    public function testMigrationMapsStatusesAndKeepsReservationLinesAndForeignKeys(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec(
            "PRAGMA foreign_keys = ON;
            CREATE TABLE clients (id INTEGER PRIMARY KEY);
            CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY);
            CREATE TABLE trajets (id INTEGER PRIMARY KEY);
            CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                statut TEXT NOT NULL DEFAULT 'en_attente'
                    CHECK (statut IN ('en_attente', 'confirmee', 'annulee')),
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
            CREATE INDEX idx_reservations_client ON reservations(client_id);
            CREATE INDEX idx_reservations_user ON reservations(utilisateur_id);
            CREATE INDEX idx_reservations_statut ON reservations(statut);
            CREATE INDEX idx_lignes_reservation ON lignes_reservation(reservation_id);
            CREATE INDEX idx_lignes_trajet ON lignes_reservation(trajet_id);
            INSERT INTO clients VALUES (1);
            INSERT INTO utilisateurs VALUES (1);
            INSERT INTO trajets VALUES (1);
            INSERT INTO reservations (id, client_id, utilisateur_id, statut) VALUES
                (1, 1, 1, 'en_attente'),
                (2, 1, 1, 'confirmee'),
                (3, 1, 1, 'annulee');
            INSERT INTO lignes_reservation VALUES (1, 1, 1, 2, 100);"
        );

        $db->beginTransaction();
        $migration = file_get_contents(
            dirname(__DIR__, 2) . '/migrations/20261208130000_update_reservation_statuses.sql'
        );
        self::assertNotFalse($migration);
        $db->exec($migration);
        $db->commit();

        $statuses = $db->query('SELECT statut FROM reservations ORDER BY id');
        self::assertNotFalse($statuses);
        self::assertSame(['brouillon', 'validee', 'annulee'], $statuses->fetchAll(PDO::FETCH_COLUMN));

        $lineCount = $db->query('SELECT COUNT(*) FROM lignes_reservation');
        self::assertNotFalse($lineCount);
        self::assertSame(1, (int) $lineCount->fetchColumn());

        $foreignKeyCheck = $db->query('PRAGMA foreign_key_check');
        self::assertNotFalse($foreignKeyCheck);
        self::assertSame([], $foreignKeyCheck->fetchAll(PDO::FETCH_ASSOC));

        $index = $db->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type = 'index' AND name = ?");
        self::assertNotFalse($index);
        $index->execute(['idx_lignes_reservation']);
        self::assertSame(1, (int) $index->fetchColumn());
    }
}
