<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\UtilisateurModel;
use flight\Engine;
use flight\util\Collection;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testInscriptionCreatesAccountWithNormalizedEmail(): void
    {
        $model = $this->createModel();
        $app = $this->createAppMock([
            'nom' => 'Compte test',
            'email' => ' TEST@example.com ',
            'mot_de_passe' => 'correct-horse',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/connexion');

        (new AuthController($app, $model))->inscription();

        $user = $model->trouverParEmail('test@example.com');
        $this->assertIsArray($user);
        $this->assertSame('utilisateur', $user['role']);
        $this->assertTrue(password_verify('correct-horse', $user['mot_de_passe_hash']));
    }

    public function testInscriptionRendersValidationErrors(): void
    {
        $app = $this->createAppMock([
            'nom' => '',
            'email' => 'invalid',
            'mot_de_passe' => 'short',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/inscription',
                $this->callback(static function (array $data): bool {
                    return count($data['erreurs']) === 3;
                })
            );
        $app->expects($this->never())->method('redirect');

        (new AuthController($app, $this->createModel()))->inscription();
    }

    public function testConnexionRendersGenericErrorForUnknownAccount(): void
    {
        $app = $this->createAppMock([
            'email' => 'TEST@example.com',
            'mot_de_passe' => 'correct-horse',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/connexion',
                $this->callback(static function (array $data): bool {
                    return $data['erreur'] === 'E-mail ou mot de passe incorrect.'
                        && $data['email'] === 'test@example.com';
                })
            );
        $app->expects($this->never())->method('redirect');

        (new AuthController($app, $this->createModel()))->connexion();
    }

    private function createModel(): UtilisateurModel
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

        return new UtilisateurModel($db);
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
            ->addMethods(['request', 'render', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
