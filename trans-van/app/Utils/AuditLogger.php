<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use Throwable;

/**
 * Journal des actions sensibles (table audit_log).
 *
 * Règles :
 *  - une erreur d'écriture du journal ne doit jamais bloquer l'action métier (elle est signalée via error_log) ;
 *  - aucune donnée sensible n'est écrite : les clés de type mot de passe / jeton / hash sont supprimées,
 *    les valeurs ressemblant à un jeton sont masquées, les textes sont tronqués.
 */
final class AuditLogger
{
    /**
     * Actions journalisées : code => [libellé affiché, niveau de gravité pour le badge ('danger' | 'warning' | '')].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const ACTIONS = [
        'connexion.echec'                => ['Connexion échouée', 'danger'],
        'client.supprime'                => ['Client supprimé (logique)', 'warning'],
        'client.supprime_definitivement' => ['Client supprimé définitivement', 'danger'],
        'trajet.supprime'                => ['Trajet supprimé (logique)', 'warning'],
        'trajet.supprime_definitivement' => ['Trajet supprimé définitivement', 'danger'],
        'utilisateur.role_modifie'       => ['Rôle modifié', 'warning'],
        'mot_de_passe.modifie'           => ['Mot de passe modifié', ''],
        'mot_de_passe.reinitialise'      => ['Mot de passe réinitialisé', ''],
    ];

    /** Clés dont la valeur n'est jamais enregistrée. */
    private const SENSITIVE_KEYS = '/pass|mdp|pwd|token|jeton|hash|secret|cookie|session|authorization/i';

    private const MAX_STRING = 200;
    private const MAX_DETAILS = 1000;

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Enregistre une action.
     *
     * @param array<string, mixed>                       $details Informations utiles (filtrées avant écriture)
     * @param array{id: int|null, libelle: string}|null  $acteur  Par défaut : l'utilisateur de la session
     */
    public function record(
        string $action,
        ?int $cibleId = null,
        ?string $cibleType = null,
        array $details = [],
        ?array $acteur = null
    ): void {
        try {
            $acteur = $acteur ?? $this->acteurDeSession();

            $clean = $this->nettoyer($details);
            $json = $clean === [] ? null : json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($json) && strlen($json) > self::MAX_DETAILS) {
                $json = substr($json, 0, self::MAX_DETAILS);
            }

            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            $this->db->runQuery(
                'INSERT INTO audit_log (utilisateur_id, acteur, action, cible_type, cible_id, details, ip, cree_le) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $acteur['id'],
                    $this->tronquer($acteur['libelle']),
                    substr($action, 0, 60),
                    $cibleType,
                    $cibleId,
                    is_string($json) ? $json : null,
                    is_string($ip) ? substr($ip, 0, 45) : null,
                    date('Y-m-d H:i:s'),
                ]
            );
        } catch (Throwable $e) {
            error_log('[audit] écriture impossible pour ' . $action . ' : ' . $e->getMessage());
        }
    }

    /**
     * @return array{id: int|null, libelle: string}
     */
    private function acteurDeSession(): array
    {
        $user = $_SESSION['utilisateur'] ?? null;
        if (!is_array($user)) {
            return ['id' => null, 'libelle' => ''];
        }

        return [
            'id' => isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            'libelle' => (string) ($user['nom'] ?? ''),
        ];
    }

    /**
     * Supprime les clés sensibles, masque les valeurs de type jeton, tronque les textes.
     *
     * @param array<mixed> $donnees
     * @return array<mixed>
     */
    private function nettoyer(array $donnees): array
    {
        $resultat = [];
        foreach ($donnees as $cle => $valeur) {
            if (is_string($cle) && preg_match(self::SENSITIVE_KEYS, $cle) === 1) {
                continue;
            }
            if (is_array($valeur)) {
                $resultat[$cle] = $this->nettoyer($valeur);
            } elseif (is_string($valeur)) {
                $resultat[$cle] = preg_match('/^[A-Fa-f0-9]{32,}$/', $valeur) === 1
                    ? '[masqué]'
                    : $this->tronquer($valeur);
            } elseif (is_scalar($valeur) || $valeur === null) {
                $resultat[$cle] = $valeur;
            }
        }

        return $resultat;
    }

    private function tronquer(string $valeur): string
    {
        return mb_strlen($valeur) > self::MAX_STRING ? mb_substr($valeur, 0, self::MAX_STRING) . '…' : $valeur;
    }
}