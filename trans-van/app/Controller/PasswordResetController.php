<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\AuditLogger;
use App\Utils\Config;
use App\Utils\ResetMailer;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use PDO;
use Throwable;

class PasswordResetController
{
    private const TOKEN_TTL_MINUTES = 30;
    private const MAX_REQUESTS_PER_HOUR = 4;
    private const MIN_PASSWORD_LENGTH = 8;
    private const NEUTRAL_MESSAGE = 'Si un compte correspond à cette adresse e-mail, un lien de réinitialisation vient d’être envoyé.';

    private Engine $app;
    private SimplePdo $db;
    private Config $config;
    private ResetMailer $mailer;
    private AuditLogger $audit;

    public function __construct(Engine $app, SimplePdo $db, Config $config, ResetMailer $mailer, AuditLogger $audit)
    {
        $this->app = $app;
        $this->db = $db;
        $this->config = $config;
        $this->mailer = $mailer;
        $this->audit = $audit;
    }

    public function showForgotForm(): void
    {
        $this->app->render('auth/forgot_password', [
            'email' => '',
            'message' => null,
            'error' => null,
            'layoutSimple' => true,
            'nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    public function sendResetLink(): void
    {
        $rawEmail = $this->dataString($this->app->request()->data, 'email');
        $email = strtolower(trim($rawEmail));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->app->render('auth/forgot_password', [
                'email' => $email,
                'message' => null,
                'error' => 'Veuillez saisir une adresse e-mail valide.',
                'layoutSimple' => true,
                'nonce' => (string) $this->app->get('csp_nonce'),
            ]);
            return;
        }

        if ($this->isRateLimited($email)) {
            $this->app->render('auth/forgot_password', [
                'email' => '',
                'message' => self::NEUTRAL_MESSAGE,
                'error' => null,
                'layoutSimple' => true,
                'nonce' => (string) $this->app->get('csp_nonce'),
            ]);
            return;
        }

        $stmt = $this->db->runQuery(
            'SELECT id, email FROM utilisateurs WHERE LOWER(email) = ? LIMIT 1',
            [$email]
        );
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($user) && isset($user['id'], $user['email'])) {
            $userId = (int) $user['id'];
            $userEmail = (string) $user['email'];

            $plainToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $plainToken);

            $now = new DateTimeImmutable('now');
            $expiresAt = $now->modify('+' . self::TOKEN_TTL_MINUTES . ' minutes')->format('Y-m-d H:i:s');
            $createdAt = $now->format('Y-m-d H:i:s');

            $pdo = $this->db->getPdo();
            $pdo->beginTransaction();
            try {
                $this->db->runQuery(
                    'DELETE FROM reinitialisations_mot_de_passe WHERE utilisateur_id = ? AND used_at IS NULL',
                    [$userId]
                );

                $this->db->runQuery(
                    'INSERT INTO reinitialisations_mot_de_passe (utilisateur_id, email, token_hash, expires_at, used_at, created_at) '
                    . 'VALUES (?, ?, ?, ?, NULL, ?)',
                    [$userId, $userEmail, $tokenHash, $expiresAt, $createdAt]
                );

                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $baseUrl = rtrim($this->config->baseUrl(), '/');
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:8000');
            $prefix = ($baseUrl === '' || $baseUrl === '/') ? '' : $baseUrl;
            $resetUrl = $scheme . '://' . $host . $prefix . '/reinitialiser-mot-de-passe?token=' . urlencode($plainToken);

            $this->mailer->sendResetLink($userEmail, $resetUrl, $expiresAt);
        }

        $this->app->render('auth/forgot_password', [
            'email' => '',
            'message' => self::NEUTRAL_MESSAGE,
            'error' => null,
            'layoutSimple' => true,
            'nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    public function showResetForm(): void
    {
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $token = trim($this->queryString($this->app->request()->query, 'token'));
        $validationError = $this->validateTokenState($token);

        $this->app->render('auth/reset_password', [
            'token' => $token,
            'token_valid' => $validationError === null,
            'error' => $validationError,
            'layoutSimple' => true,
            'nonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    public function resetPassword(): void
    {
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $data = $this->app->request()->data;
        $token = trim($this->dataString($data, 'token'));
        $password = $this->dataString($data, 'password');
        $passwordConfirmation = $this->dataString($data, 'password_confirmation');

        $tokenError = $this->validateTokenState($token);
        if ($tokenError !== null) {
            $this->app->render('auth/reset_password', [
                'token' => $token,
                'token_valid' => false,
                'error' => $tokenError,
                'layoutSimple' => true,
                'nonce' => (string) $this->app->get('csp_nonce'),
            ]);
            return;
        }

        $errors = [];
        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $errors[] = 'Le mot de passe doit contenir au moins ' . self::MIN_PASSWORD_LENGTH . ' caractères.';
        }
        if ($password !== $passwordConfirmation) {
            $errors[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        if ($errors !== []) {
            $this->app->render('auth/reset_password', [
                'token' => $token,
                'token_valid' => true,
                'error' => implode(' ', $errors),
                'layoutSimple' => true,
                'nonce' => (string) $this->app->get('csp_nonce'),
            ]);
            return;
        }

        $tokenHash = hash('sha256', $token);
        $nowStr = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $pdo = $this->db->getPdo();
        $pdo->beginTransaction();
        try {
            $stmt = $this->db->runQuery(
                'SELECT id, utilisateur_id, expires_at, used_at '
                . 'FROM reinitialisations_mot_de_passe WHERE token_hash = ? LIMIT 1',
                [$tokenHash]
            );
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($row) || $row['used_at'] !== null || (string) $row['expires_at'] <= $nowStr) {
                $pdo->rollBack();
                $this->app->render('auth/reset_password', [
                    'token' => '',
                    'token_valid' => false,
                    'error' => 'Ce lien de réinitialisation est invalide ou a expiré.',
                    'layoutSimple' => true,
                    'nonce' => (string) $this->app->get('csp_nonce'),
                ]);
                return;
            }

            $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe_hash = ? WHERE id = ?',
                [$newHash, (int) $row['utilisateur_id']]
            );

            $this->db->runQuery(
                'UPDATE reinitialisations_mot_de_passe SET used_at = ? WHERE id = ? AND used_at IS NULL',
                [$nowStr, (int) $row['id']]
            );

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Journal : l'identité du compte, jamais le jeton ni le nouveau mot de passe.
        $resetUserId = (int) $row['utilisateur_id'];
        $resetNom = $this->db->runQuery('SELECT nom FROM utilisateurs WHERE id = ?', [$resetUserId])->fetchColumn();
        $this->audit->record('mot_de_passe.reinitialise', $resetUserId, 'utilisateur', [], [
            'id' => $resetUserId,
            'libelle' => is_string($resetNom) ? $resetNom : '',
        ]);

        $this->app->redirect('/connexion?reset=1');
    }

    private function isRateLimited(string $email): bool
    {
        $oneHourAgo = (new DateTimeImmutable('now'))->modify('-1 hour')->format('Y-m-d H:i:s');
        $stmt = $this->db->runQuery(
            'SELECT COUNT(*) FROM reinitialisations_mot_de_passe WHERE LOWER(email) = ? AND created_at >= ?',
            [$email, $oneHourAgo]
        );
        $count = (int) $stmt->fetchColumn();

        return $count >= self::MAX_REQUESTS_PER_HOUR;
    }

    private function validateTokenState(string $token): ?string
    {
        if ($token === '' || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return 'Le lien de réinitialisation est invalide.';
        }

        $tokenHash = hash('sha256', $token);
        $nowStr = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $stmt = $this->db->runQuery(
            'SELECT expires_at, used_at FROM reinitialisations_mot_de_passe WHERE token_hash = ? LIMIT 1',
            [$tokenHash]
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return 'Le lien de réinitialisation est invalide.';
        }
        if ($row['used_at'] !== null) {
            return 'Ce lien de réinitialisation a déjà été utilisé.';
        }
        if ((string) $row['expires_at'] <= $nowStr) {
            return 'Ce lien de réinitialisation a expiré.';
        }

        return null;
    }

    private function dataString(object $data, string $key): string
    {
        $value = $data->$key ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    private function queryString(object $query, string $key): string
    {
        $value = $query->$key ?? '';

        return is_scalar($value) ? trim((string) $value) : '';
    }
}