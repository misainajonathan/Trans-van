<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthOriginMiddleware;
use flight\Engine;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthOriginMiddlewareTest extends TestCase
{
    /** @var array<string, mixed> */
    private $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        unset($_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER']);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    public function testRejectsRequestWithoutOriginOrReferer(): void
    {
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Requête d’origine non autorisée.');

        (new AuthOriginMiddleware($app))->before([]);
    }

    public function testAllowsMatchingOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'https://example.com';
        $app = $this->createAppMock();
        $app->expects($this->never())->method('halt');

        (new AuthOriginMiddleware($app))->before([]);
    }

    public function testRejectsDifferentOrigin(): void
    {
        $_SERVER['HTTP_ORIGIN'] = 'https://attacker.example';
        $app = $this->createAppMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Requête d’origine non autorisée.');

        (new AuthOriginMiddleware($app))->before([]);
    }

    /**
     * @return Engine&MockObject
     */
    private function createAppMock(): Engine
    {
        $request = new \stdClass();
        $request->scheme = 'https';
        $request->host = 'example.com';

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }
}
