<?php
/**
 * Test du journal d'audit : vérifie qu'aucune donnée sensible n'est écrite.
 * Usage (depuis la racine du projet) : php outils/test_audit.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Utils\AuditLogger;
use flight\database\SimplePdo;

$db = new SimplePdo('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
// Retrouve la migration où qu'elle soit rangée dans le projet (hors vendor).
$migration = null;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__), FilesystemIterator::SKIP_DOTS));
foreach ($it as $fichier) {
    $chemin = $fichier->getPathname();
    if (strpos($chemin, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) === false
        && preg_match('/_create_audit_log\.sql$/', $chemin) === 1) {
        $migration = $chemin;
        break;
    }
}
if ($migration === null) {
    fwrite(STDERR, "Migration *_create_audit_log.sql introuvable dans le projet." . PHP_EOL);
    exit(1);
}
$db->exec((string) file_get_contents($migration));

$logger = new AuditLogger($db);
$jeton = bin2hex(random_bytes(32));

$logger->record('mot_de_passe.reinitialise', 7, 'utilisateur', [
    'password'      => 'MotDePasseSecret123',
    'mot_de_passe'  => 'MotDePasseSecret123',
    'new_password'  => 'MotDePasseSecret123',
    'token'         => $jeton,
    'reset_token'   => $jeton,
    'mot_de_passe_hash' => '$2y$10$abcdefghijklmnopqrstuv',
    'valeur_hexa'   => $jeton,                 // clé banale mais valeur ressemblant à un jeton
    'imbrique'      => ['password' => 'MotDePasseSecret123', 'ok' => 'visible'],
    'email'         => 'a@b.mg',
], ['id' => 7, 'libelle' => 'Test']);

$logger->record('connexion.echec', null, 'utilisateur', ['email' => str_repeat('x', 500)], ['id' => null, 'libelle' => 'x@y.mg']);

$lignes = $db->runQuery('SELECT * FROM audit_log ORDER BY id')->fetchAll();
$tout = json_encode($lignes, JSON_UNESCAPED_UNICODE);

$echecs = [];
foreach ([
    'mot de passe en clair' => 'MotDePasseSecret123',
    'jeton'                 => $jeton,
    'hash bcrypt'           => '$2y$10$',
] as $nom => $interdit) {
    if (strpos((string) $tout, $interdit) !== false) {
        $echecs[] = "FUITE : $nom présent dans le journal";
    }
}
if (count($lignes) !== 2) {
    $echecs[] = 'Attendu : 2 entrées, obtenu ' . count($lignes);
}
if (strpos((string) $lignes[0]['details'], 'visible') === false || strpos((string) $lignes[0]['details'], 'a@b.mg') === false) {
    $echecs[] = 'Les données non sensibles auraient dû être conservées';
}
if (strlen((string) $lignes[1]['details']) > 1000) {
    $echecs[] = 'Les détails devraient être tronqués';
}

echo "Détails écrits : " . $lignes[0]['details'] . PHP_EOL;
if ($echecs !== []) {
    echo implode(PHP_EOL, $echecs) . PHP_EOL . 'ÉCHEC' . PHP_EOL;
    exit(1);
}
echo 'OK : aucune donnée sensible dans le journal (2 entrées vérifiées).' . PHP_EOL;