<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ReservationController;
use App\Model\ReservationModel;
use flight\Engine;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ReservationControllerTest extends TestCase
{
    /** @var array<string, mixed>|null */
    private $session;

    protected function setUp(): void
    {
        $this->session = $_SESSION ?? null;
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        if ($this->session === null) {
            unset($_SESSION);
            return;
        }

        $_SESSION = $this->session;
    }

    public function testUserCannotAddLineToAnotherUsersReservation(): void
    {
        $model = $this->createModel();
        $reservationId = $model->creer(1, 2);
        self::assertNotFalse($reservationId);
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock([]);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès interdit.');
        $app->expects($this->never())->method('redirect');

        (new ReservationController($app, $model))->ajouterLigne($reservationId);

        self::assertSame([], $model->lignes($reservationId));
    }

    public function testUserCanAddLineToOwnReservation(): void
    {
        $model = $this->createModel();
        $reservationId = $model->creer(1, 1);
        self::assertNotFalse($reservationId);
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock(['trajet_id' => '1', 'quantite' => '2']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/reservations/' . $reservationId);

        (new ReservationController($app, $model))->ajouterLigne($reservationId);

        self::assertCount(1, $model->lignes($reservationId));
        self::assertSame(['succes', 'Ligne ajoutée.'], $_SESSION['flash']);
    }

    public function testCreatingReservationWithoutClientRedirectsWithFlashError(): void
    {
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock(['client_id' => '']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/reservations/nouveau');

        (new ReservationController($app, $this->createModel()))->creer();

        self::assertSame(['erreur', 'Choisissez un client.'], $_SESSION['flash']);
    }

    public function testCreatingReservationSetsSuccessFlash(): void
    {
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock(['client_id' => '1']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/reservations/1');

        (new ReservationController($app, $this->createModel()))->creer();

        self::assertSame(['succes', 'Réservation créée.'], $_SESSION['flash']);
    }

    public function testInvalidLineQuantityRedirectsWithFlashError(): void
    {
        $model = $this->createModel();
        $reservationId = $model->creer(1, 1);
        self::assertNotFalse($reservationId);
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock(['trajet_id' => '1', 'quantite' => '0']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/reservations/' . $reservationId);

        (new ReservationController($app, $model))->ajouterLigne($reservationId);

        self::assertSame(['erreur', 'Quantité invalide.'], $_SESSION['flash']);
        self::assertSame([], $model->lignes($reservationId));
    }

    public function testUserCannotChangeStatusOfAnotherUsersReservation(): void
    {
        $model = $this->createModel();
        $reservationId = $model->creer(1, 2);
        self::assertNotFalse($reservationId);
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock(['statut' => 'validee']);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Action interdite.');
        $app->expects($this->never())->method('redirect');

        (new ReservationController($app, $model))->statut($reservationId);

        $reservation = $model->trouver($reservationId);
        self::assertIsArray($reservation);
        self::assertSame('brouillon', $reservation['statut']);
    }

    private function createModel(): ReservationModel
    {
        $db = new PDO('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec(
            "CREATE TABLE clients (
                id INTEGER PRIMARY KEY,
                prenom TEXT NOT NULL,
                nom TEXT NOT NULL,
                supprime_le TEXT
            );
            CREATE TABLE utilisateurs (id INTEGER PRIMARY KEY);
            CREATE TABLE trajets (
                id INTEGER PRIMARY KEY,
                origine TEXT,
                destination TEXT,
                depart_le TEXT,
                prix INTEGER,
                statut TEXT
            );
            CREATE TABLE reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                client_id INTEGER,
                utilisateur_id INTEGER,
                statut TEXT NOT NULL DEFAULT 'brouillon',
                cree_le TEXT NOT NULL DEFAULT (datetime('now'))
            );
            CREATE TABLE lignes_reservation (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                reservation_id INTEGER,
                trajet_id INTEGER,
                quantite INTEGER,
                prix_unitaire INTEGER,
                UNIQUE(reservation_id, trajet_id)
            );
            INSERT INTO clients VALUES (1, 'Tiana', 'Rakoto', NULL);
            INSERT INTO utilisateurs VALUES (1);
            INSERT INTO utilisateurs VALUES (2);
            INSERT INTO trajets VALUES (1, 'A', 'B', '2026-12-10 10:00', 150, 'ouvert');"
        );

        return new ReservationModel($db);
    }

    /**
     * @param array<string, string> $postData
     * @return Engine&MockObject
     */
    private function createAppMock(array $postData): Engine
    {
        $request = new \stdClass();
        $request->data = new Collection($postData);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
