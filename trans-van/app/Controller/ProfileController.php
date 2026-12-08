<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class ProfileController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $user = $this->findUserById($userId);
        if ($user === false) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $this->app->render('profil/index', [
            'user' => $user,
            'errors' => [],
            'success' => '',
        ]);
    }

    public function updateProfile(): void
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            $this->app->redirect('/connexion');
            return;
        }

        $currentUser = $this->findUserById($userId);
        if ($currentUser === false) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $nom = trim($this->dataString($data, 'nom'));
        $email = strtolower(trim($this->dataString($data, 'email')));

        $errors = [];
        if ($nom === '') {
            $errors[] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 120) {
            $errors[] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        if ($email === '') {
            $errors[] = 'L’adresse e-mail est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L’adresse e-mail n’est pas valide.';
        } else {
            $existing = $this->db->runQuery(
                'SELECT id FROM utilisateurs WHERE LOWER(email) = ? AND id <> ? LIMIT 1',
                [$email, $userId]
            )->fetchColumn();
            if ($existing !== false) {
                $errors[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
            }
        }

        $formUser = [
            'id' => $userId,
            'nom' => $nom,
            'email' => $email,
            'role' => (string) ($currentUser['role'] ?? 'utilisateur'),
        ];

        if ($errors !== []) {
            $this->app->render('profil/index', [
                'user' => $formUser,
                'errors' => $errors,
                'success' => '',
            ]);
            return;
        }

        $this->db->runQuery(
            'UPDATE utilisateurs SET nom = ?, email = ? WHERE id = ?',
            [$nom, $email, $userId]
        );

        $updatedUser = $this->findUserById($userId);
        if (is_array($updatedUser)) {
            $authUser = $this->app->get('auth.user');
            if (is_array($authUser)) {
                $authUser['nom'] = $updatedUser['nom'];
                $authUser['email'] = $updatedUser['email'];
                $this->app->set('auth.user', $authUser);
            }
            if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['auth_user']) && is_array($_SESSION['auth_user'])) {
                $_SESSION['auth_user']['nom'] = $updatedUser['nom'];
                $_SESSION['auth_user']['email'] = $updatedUser['email'];
            }
        }

        $this->app->render('profil/index', [
            'user' => is_array($updatedUser) ? $updatedUser : $formUser,
            'errors' => [],
            'success' => 'Profil mis à jour.',
        ]);
    }

    private function currentUserId(): ?int
    {
        $user = $this->app->get('auth.user');
        if (is_array($user) && isset($user['id']) && is_scalar($user['id'])) {
            $id = filter_var($user['id'], FILTER_VALIDATE_INT);
            if ($id !== false && $id > 0) {
                return (int) $id;
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['auth_user']) && is_array($_SESSION['auth_user'])) {
            $sessionId = $_SESSION['auth_user']['id'] ?? null;
            if (is_scalar($sessionId)) {
                $id = filter_var($sessionId, FILTER_VALIDATE_INT);
                if ($id !== false && $id > 0) {
                    return (int) $id;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|false
     */
    private function findUserById(int $id)
    {
        $statement = $this->db->runQuery(
            'SELECT id, nom, email, role, cree_le FROM utilisateurs WHERE id = ?',
            [$id]
        );

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param object $data
     */
    private function dataString($data, string $key): string
    {
        $value = $data->$key ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}