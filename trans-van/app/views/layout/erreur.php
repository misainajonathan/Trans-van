<?php
/**
 * Page d'erreur sans menu (maquettes 404 / 403).
 * Variables à définir avant l'include :
 *   $code (int), $titre (string), $message (string), $lienUrl (string), $lienLibelle (string)
 * Exemple :
 *   $code = 404; $titre = 'Client introuvable'; $message = 'Ce client n’existe pas ou a été supprimé.';
 *   $lienUrl = '/clients'; $lienLibelle = 'Retour à la liste des clients';
 *   include __DIR__ . '/../layout/erreur.php';
 */
$layoutSimple = true;
$code        = (int) ($code ?? 404);
$titre       = (string) ($titre ?? 'Page introuvable');
$message     = (string) ($message ?? '');
$lienUrl     = (string) ($lienUrl ?? '/');
$lienLibelle = (string) ($lienLibelle ?? 'Retour à l’accueil');
http_response_code($code);
include __DIR__ . '/haut.php';
?>
<div class="tv-card tv-error-page">
    <h1><?= $code ?> · <?= htmlspecialchars($titre, ENT_QUOTES, 'UTF-8') ?></h1>
    <?php if ($message !== '') { ?><p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><?php } ?>
    <a class="tv-btn" href="<?= htmlspecialchars($lienUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lienLibelle, ENT_QUOTES, 'UTF-8') ?></a>
</div>
<?php include __DIR__ . '/bas.php'; ?>
 