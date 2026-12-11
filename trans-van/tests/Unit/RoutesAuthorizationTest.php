<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthOriginMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Controller\ReservationController;
use App\Utils\Config;
use flight\Engine;
use flight\net\Route;
use PHPUnit\Framework\TestCase;

class RoutesAuthorizationTest extends TestCase
{
    public function testClientRoutesAreRoleProtectedAndMutationsCheckOrigin(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $clientRoutes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return strpos($route->pattern, '/clients') === 0;
            }
        ));

        $this->assertCount(8, $clientRoutes);
        foreach ($clientRoutes as $route) {
            $this->assertContains(SecurityHeadersMiddleware::class, $route->middleware);
            $this->assertCount(1, array_filter(
                $route->middleware,
                static function ($middleware): bool {
                    return $middleware instanceof \Closure;
                }
            ));

            if (in_array('POST', $route->methods, true)) {
                $this->assertContains(AuthOriginMiddleware::class, $route->middleware);
            }
        }
    }

    public function testTripListRouteRemainsPublic(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $tripRoutes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return $route->pattern === '/trips';
            }
        ));

        $this->assertCount(1, $tripRoutes);
        $this->assertContains('GET', $tripRoutes[0]->methods);
        $this->assertContains(SecurityHeadersMiddleware::class, $tripRoutes[0]->middleware);
        $this->assertCount(0, array_filter(
            $tripRoutes[0]->middleware,
            static function ($middleware): bool {
                return $middleware instanceof \Closure;
            }
        ));
    }

    public function testTripDetailRouteRemainsPublic(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $detailRoutes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return $route->pattern === '/trips/@id:[0-9]+';
            }
        ));

        $this->assertCount(1, $detailRoutes);
        $this->assertContains('GET', $detailRoutes[0]->methods);
        $this->assertContains(SecurityHeadersMiddleware::class, $detailRoutes[0]->middleware);
        $this->assertCount(0, array_filter(
            $detailRoutes[0]->middleware,
            static function ($middleware): bool {
                return $middleware instanceof \Closure;
            }
        ));
    }

    public function testTripWriteRoutesRequireManagerRoleAndCheckOriginOnPosts(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $writeRoutes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return in_array($route->pattern, [
                    '/trips/nouveau',
                    '/trips/@id:[0-9]+/modifier',
                ], true);
            }
        ));

        $this->assertCount(4, $writeRoutes);
        foreach ($writeRoutes as $route) {
            $this->assertContains(SecurityHeadersMiddleware::class, $route->middleware);
            $this->assertCount(1, array_filter(
                $route->middleware,
                static function ($middleware): bool {
                    return $middleware instanceof \Closure;
                }
            ));

            if (in_array('POST', $route->methods, true)) {
                $this->assertContains(AuthOriginMiddleware::class, $route->middleware);
            }
        }
    }

    public function testReservationRoutesAreRoleProtectedAndPostRoutesCheckOrigin(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $routes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return strpos($route->pattern, '/reservations') === 0;
            }
        ));

        self::assertCount(7, $routes);
        foreach ($routes as $route) {
            self::assertContains(SecurityHeadersMiddleware::class, $route->middleware);
            self::assertCount(1, array_filter(
                $route->middleware,
                static function ($middleware): bool {
                    return $middleware instanceof \Closure;
                }
            ));

            if (in_array('POST', $route->methods, true)) {
                self::assertContains(AuthOriginMiddleware::class, $route->middleware);
            }
        }

        self::assertContains(ReservationController::class, array_map(
            static function (Route $route): string {
                return is_array($route->callback) ? $route->callback[0] : '';
            },
            $routes
        ));
    }

    public function testDashboardRouteIsProtectedByRoleMiddleware(): void
    {
        $app = new Engine();
        $router = $app->router();
        $config = new Config(['database' => ['driver' => 'sqlite']]);
        $registerRoutes = require dirname(__DIR__, 2) . '/app/config/routes.php';
        $registerRoutes($router, $app, $config);

        $routes = array_values(array_filter(
            $router->getRoutes(),
            static function (Route $route): bool {
                return $route->pattern === '/dashboard';
            }
        ));

        self::assertCount(1, $routes);
        self::assertContains('GET', $routes[0]->methods);
        self::assertContains(SecurityHeadersMiddleware::class, $routes[0]->middleware);
        self::assertCount(1, array_filter(
            $routes[0]->middleware,
            static function ($middleware): bool {
                return $middleware instanceof \Closure;
            }
        ));
    }
}