<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;

class ProfileController
{
    private const MIN_PASSWORD_LENGTH = 8;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var AuditLogger */
    private $audit;

    public function __construct(Engine $app, SimplePdo $db, AuditLogger $audit)
    {
        $this->app = $app;
        $this->db = $db;
        $this->audit = $audit;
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

        $this->renderView($user, [], '', [], '');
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

        // Le champ "role" n'est volontairement jamais lu ni accepté depuis la requête.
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
            $this->renderView($formUser, $errors, '', [], '');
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

        $this->renderView(
            is_array($updatedUser) ? $updatedUser : $formUser,
            [],
            'Profil mis à jour.',
            [],
            ''
        );
    }

    public function updatePassword(): void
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

        // Le champ "role" n'est volontairement jamais lu ni accepté depuis la requête.
        $data = $this->app->request()->data;
        $currentPassword = $this->dataString($data, 'current_password');
        $newPassword = $this->dataString($data, 'new_password');
        $confirmPassword = $this->dataString($data, 'new_password_confirmation');

        $passwordErrors = [];
        $storedHash = is_string($currentUser['mot_de_passe_hash'] ?? null)
            ? $currentUser['mot_de_passe_hash']
            : '';

        if ($currentPassword === '' || $storedHash === '' || !password_verify($currentPassword, $storedHash)) {
            $passwordErrors[] = 'L’ancien mot de passe est incorrect.';
        }

        if ($newPassword === '') {
            $passwordErrors[] = 'Le nouveau mot de passe est obligatoire.';
        } elseif (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
            $passwordErrors[] = 'Le nouveau mot de passe doit contenir au moins '
                . self::MIN_PASSWORD_LENGTH . ' caractères.';
        }

        if ($confirmPassword !== '' && $newPassword !== $confirmPassword) {
            $passwordErrors[] = 'La confirmation du nouveau mot de passe ne correspond pas.';
        } elseif ($confirmPassword === '' && $newPassword !== '') {
            $passwordErrors[] = 'Veuillez confirmer le nouveau mot de passe.';
        }

        if ($passwordErrors !== []) {
            $this->renderView($currentUser, [], '', $passwordErrors, '');
            return;
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->runQuery(
            'UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id = ?',
            [$newHash, $userId]
        );
        $this->audit->record('mot_de_passe.modifie', $userId, 'utilisateur', [], [
            'id' => $userId,
            'libelle' => (string) ($currentUser['nom'] ?? ''),
        ]);

        $refreshedUser = $this->findUserById($userId);
        $this->renderView(
            is_array($refreshedUser) ? $refreshedUser : $currentUser,
            [],
            '',
            [],
            'Mot de passe mis à jour.'
        );
    }

    /**
     * @param array<string, mixed> $user
     * @param list<string> $profileErrors
     * @param list<string> $passwordErrors
     */
    private function renderView(
        array $user,
        array $profileErrors,
        string $profileSuccess,
        array $passwordErrors,
        string $passwordSuccess
    ): void {
        unset($user['mot_de_passe_hash']);

        $this->app->render('profil/index', [
            'user' => $user,
            'errors' => $profileErrors,
            'success' => $profileSuccess,
            'password_errors' => $passwordErrors,
            'password_success' => $passwordSuccess,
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
            'SELECT id, nom, email, mot_de_passe_hash, role, cree_le FROM utilisateurs WHERE id = ?',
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