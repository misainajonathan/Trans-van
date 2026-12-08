<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

class RoleMiddleware
{
    /** @var Engine */
    private $app;

    /** @var list<string> */
    private $roles;

    /**
     * @param list<string> $roles
     */
    public function __construct(Engine $app, array $roles)
    {
        $this->app = $app;
        $this->roles = $roles;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $user = $_SESSION['utilisateur'] ?? null;
        if (!is_array($user)) {
            $this->app->response()->header('Location', '/connexion');
            $this->app->halt(302);
            return;
        }

        $role = $user['role'] ?? null;
        if (!is_string($role) || !in_array($role, $this->roles, true)) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $this->app->set('auth.user', $user);
    }
}
