<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RoleMiddleware;
use flight\Engine;
use flight\net\Response;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class RoleMiddlewareTest extends TestCase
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

    public function testRedirectsUnauthenticatedUserToConnexion(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(302);

        (new RoleMiddleware($app, ['utilisateur']))->before([]);

        $this->assertSame('/connexion', $app->response()->getHeader('Location'));
    }

    public function testRejectsUserWithoutAllowedRole(): void
    {
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'utilisateur'];
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès interdit.');

        (new RoleMiddleware($app, ['gestionnaire', 'administrateur']))->before([]);
    }

    public function testAllowsUserWithAllowedRole(): void
    {
        $_SESSION['utilisateur'] = ['id' => 1, 'role' => 'gestionnaire'];
        $app = $this->createAppMock();
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())
            ->method('set')
            ->with('auth.user', $_SESSION['utilisateur']);

        (new RoleMiddleware($app, ['gestionnaire', 'administrateur']))->before([]);
    }

    /**
     * @return Engine&MockObject
     */
    private function createAppMock(): Engine
    {
        $response = new Response();
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set'])
            ->addMethods(['response', 'halt'])
            ->getMock();
        $app->method('response')->willReturn($response);

        return $app;
    }
}
