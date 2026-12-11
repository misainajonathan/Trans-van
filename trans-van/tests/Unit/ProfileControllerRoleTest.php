<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\TestCase;

class ProfileControllerRoleTest extends TestCase
{
    private string $dbPath;
    private string $viewsDir;
    private SimplePdo $db;

    protected function setUp(): void
    {
        parent::setUp();

        $tmpFile = tempnam(sys_get_temp_dir(), 'trans_van_profile_test_');
        if ($tmpFile === false) {
            self::fail('Impossible de créer un fichier SQLite temporaire.');
        }

        $this->dbPath = $tmpFile;
        $this->db = new SimplePdo('sqlite:' . $this->dbPath);
        $this->db->runQuery(
            'CREATE TABLE utilisateurs ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT, '
            . 'nom TEXT NOT NULL, '
            . 'email TEXT NOT NULL UNIQUE, '
            . 'mot_de_passe_hash TEXT NOT NULL, '
            . 'role TEXT NOT NULL DEFAULT \'utilisateur\', '
            . 'cree_le TEXT NOT NULL DEFAULT (datetime(\'now\'))'
            . ')'
        );

        $hash = password_hash('AncienMotDePasse123!', PASSWORD_DEFAULT);
        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe_hash, role) VALUES (?, ?, ?, ?)',
            ['Rado', 'rado@example.mg', $hash, 'utilisateur']
        );

        $this->viewsDir = sys_get_temp_dir() . '/trans_van_views_' . uniqid('', true);
        mkdir($this->viewsDir . '/profil', 0777, true);
        file_put_contents($this->viewsDir . '/profil/index.php', '');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->dbPath)) {
            @unlink($this->dbPath);
        }

        $dummyView = $this->viewsDir . '/profil/index.php';
        if (file_exists($dummyView)) {
            @unlink($dummyView);
        }
        if (is_dir($this->viewsDir . '/profil')) {
            @rmdir($this->viewsDir . '/profil');
        }
        if (is_dir($this->viewsDir)) {
            @rmdir($this->viewsDir);
        }

        parent::tearDown();
    }

    public function testRoleCannotBeModifiedFromUpdateProfile(): void
    {
        $app = $this->createAppWithPostData(1, 'utilisateur', [
            'nom' => 'Rado Modifié',
            'email' => 'rado.nouveau@example.mg',
            'role' => 'administrateur',
        ]);

        $controller = new ProfileController($app, $this->db);

        ob_start();
        $controller->updateProfile();
        ob_end_clean();

        $row = $this->db->runQuery('SELECT nom, email, role FROM utilisateurs WHERE id = 1')
            ->fetch(PDO::FETCH_ASSOC);

        self::assertIsArray($row);
        self::assertSame('Rado Modifié', $row['nom']);
        self::assertSame('rado.nouveau@example.mg', $row['email']);
        self::assertSame('utilisateur', $row['role']);

        $authUser = $app->get('auth.user');
        self::assertIsArray($authUser);
        self::assertSame('utilisateur', $authUser['role']);
    }

    public function testRoleCannotBeModifiedFromUpdatePassword(): void
    {
        $app = $this->createAppWithPostData(1, 'utilisateur', [
            'current_password' => 'AncienMotDePasse123!',
            'new_password' => 'NouveauMotDePasse123!',
            'new_password_confirmation' => 'NouveauMotDePasse123!',
            'role' => 'administrateur',
        ]);

        $controller = new ProfileController($app, $this->db);

        ob_start();
        $controller->updatePassword();
        ob_end_clean();

        $row = $this->db->runQuery('SELECT mot_de_passe_hash, role FROM utilisateurs WHERE id = 1')
            ->fetch(PDO::FETCH_ASSOC);

        self::assertIsArray($row);
        self::assertTrue(password_verify('NouveauMotDePasse123!', (string) $row['mot_de_passe_hash']));
        self::assertSame('utilisateur', $row['role']);
    }

    /**
     * @param array<string, string> $postData
     */
    private function createAppWithPostData(int $id, string $role, array $postData): Engine
    {
        $app = new Engine();
        $app->view()->path = $this->viewsDir;
        $app->set('auth.user', [
            'id' => $id,
            'nom' => 'Rado',
            'email' => 'rado@example.mg',
            'role' => $role,
        ]);
        $collection = new Collection($postData);
        $app->map('request', static function () use ($collection) {
            return (object) ['data' => $collection];
        });

        return $app;
    }
}