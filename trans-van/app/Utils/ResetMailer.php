<?php

declare(strict_types=1);

namespace App\Utils;

use RuntimeException;

class ResetMailer
{
    private string $logFile;
    private string $mode;

    public function __construct(string $logFile, string $mode = 'log')
    {
        $this->logFile = $logFile;
        $this->mode = $mode;
    }

    public function sendResetLink(string $email, string $resetUrl, string $expiresAt): void
    {
        if ($this->mode !== 'log') {
            throw new RuntimeException('Mode d’envoi non configuré : ' . $this->mode);
        }

        $dir = dirname($this->logFile);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Impossible de créer le dossier de log : ' . $dir);
        }

        $line = sprintf(
            "[%s] TO=%s | EXPIRES=%s | URL=%s%s",
            date('c'),
            $email,
            $expiresAt,
            $resetUrl,
            PHP_EOL
        );

        if (file_put_contents($this->logFile, $line, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Impossible d’écrire dans le fichier de log : ' . $this->logFile);
        }
    }
}