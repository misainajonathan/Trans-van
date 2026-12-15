<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 */

use App\Controller\AuthController;
use App\Controller\ClientController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\DashboardController;
use App\Controller\ProfileController;
use App\Controller\TripController;
use App\Middleware\AuthOriginMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\net\Router;
use App\Controller\ReservationController;
use App\Controller\PasswordResetController;
use App\Controller\JournalController;
use App\Controller\AdminUtilisateurController;

return static function (Router $router, Engine $app, Config $config): void {
    $router->group('', function (Router $router) use ($config, $app) {
        $router->get('/', [DashboardController::class, 'index']);
        $router->get('/hello', function () {
            echo 'Hello World!';
        });

        // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
        if (DatabaseFactory::isEnabled($config)) {
            $router->get('/inscription', [AuthController::class, 'formInscription']);
            $router->post('/inscription', [AuthController::class, 'inscription'])
                ->addMiddleware(AuthOriginMiddleware::class);
            $router->get('/connexion', [AuthController::class, 'formConnexion']);
            $router->post('/connexion', [AuthController::class, 'connexion'])
                ->addMiddleware(AuthOriginMiddleware::class);
            $router->post('/deconnexion', [AuthController::class, 'deconnexion'])
                ->addMiddleware(AuthOriginMiddleware::class);

            $router->get('/trips', [TripController::class, 'index']);
            $router->get('/trips/@id:[0-9]+', [TripController::class, 'show']);

            $router->get('/posts', [PostController::class, 'index']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

            $router->group('', function (Router $router) {
                $router->get('/profil', [ProfileController::class, 'index']);
                $router->post('/profil', [ProfileController::class, 'updateProfile'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['utilisateur', 'gestionnaire', 'administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->get('/clients', [ClientController::class, 'liste']);
                $router->get('/clients/nouveau', [ClientController::class, 'formulaire']);
                $router->post('/clients', [ClientController::class, 'enregistrer'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->get('/clients/@id:[0-9]+', [ClientController::class, 'detail']);
                $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'formulaire']);
                $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'enregistrer'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['utilisateur', 'gestionnaire', 'administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->get('/reservations', [ReservationController::class, 'liste']);
                $router->get('/reservations/nouveau', [ReservationController::class, 'formulaire']);
                $router->post('/reservations', [ReservationController::class, 'creer'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->get('/reservations/@id:[0-9]+', [ReservationController::class, 'detail']);
                $router->post('/reservations/@id:[0-9]+/lignes', [ReservationController::class, 'ajouterLigne'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->post('/reservations/@id:[0-9]+/lignes/@ligne:[0-9]+/supprimer', [ReservationController::class, 'supprimerLigne'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->post('/reservations/@id:[0-9]+/statut', [ReservationController::class, 'statut'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['utilisateur', 'gestionnaire', 'administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->get('/dashboard', [DashboardController::class, 'index']);
                $router->get('/trips/nouveau', [TripController::class, 'createForm']);
                $router->post('/trips/nouveau', [TripController::class, 'create'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->get('/trips/@id:[0-9]+/modifier', [TripController::class, 'editForm']);
                $router->post('/trips/@id:[0-9]+/modifier', [TripController::class, 'update'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->post('/trips/@id:[0-9]+/supprimer', [TripController::class, 'delete'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['gestionnaire', 'administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->post('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'supprimer'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['gestionnaire', 'administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->post('/clients/@id:[0-9]+/supprimer-definitivement', [ClientController::class, 'supprimerDefinitivement'])
                    ->addMiddleware(AuthOriginMiddleware::class);
                $router->post('/trips/@id:[0-9]+/supprimer-definitivement', [TripController::class, 'forceDelete'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('', function (Router $router) {
                $router->get('/admin/journal', [JournalController::class, 'index']);
                $router->get('/admin/utilisateurs', [AdminUtilisateurController::class, 'liste']);
                $router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminUtilisateurController::class, 'changerRole'])
                    ->addMiddleware(AuthOriginMiddleware::class);
            }, [
                static function (array $params = []) use ($app): void {
                    (new RoleMiddleware($app, ['administrateur']))
                        ->before($params);
                },
            ]);

            $router->group('/api', function (Router $router) {
                $router->get('/posts', [PostController::class, 'apiIndex']);
                $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
            });

            $router->get('/mot-de-passe-oublie', [PasswordResetController::class, 'showForgotForm']);
            $router->post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendResetLink'])
                ->addMiddleware(AuthOriginMiddleware::class);
            $router->get('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'showResetForm']);
            $router->post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'resetPassword'])
                ->addMiddleware(AuthOriginMiddleware::class);
        }
    }, [SecurityHeadersMiddleware::class]);
};