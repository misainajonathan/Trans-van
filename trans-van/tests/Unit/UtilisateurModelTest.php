<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurModelTest extends TestCase
{
    public function testCreerStoresPasswordHashWithUtilisateurRole(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "utilisateur"
            )'
        );
        $model = new UtilisateurModel($db);
        $hash = password_hash('correct-horse', PASSWORD_DEFAULT);

        $model->creer('Compte test', 'test@example.com', $hash);

        $user = $model->trouverParEmail('test@example.com');
        $this->assertIsArray($user);
        $this->assertSame('Compte test', $user['nom']);
        $this->assertSame('utilisateur', $user['role']);
        $this->assertTrue(password_verify('correct-horse', $user['mot_de_passe_hash']));
    }

    public function testTrouverParEmailReturnsFalseWhenUserDoesNotExist(): void
    {
        $db = new PDO('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateurs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "utilisateur"
            )'
        );
        $model = new UtilisateurModel($db);

        $this->assertFalse($model->trouverParEmail('missing@example.com'));
    }
}
