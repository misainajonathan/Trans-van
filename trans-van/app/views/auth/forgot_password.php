<?php
declare(strict_types=1);

$layoutSimple = true;
$nonce = $nonce ?? ($csp_nonce ?? '');
$emailValue = (string) ($email ?? '');
$messageText = isset($message) && is_string($message) && $message !== '' ? $message : null;
$errorText = isset($error) && is_string($error) && $error !== '' ? $error : null;

require dirname(__DIR__) . '/layout/haut.php';
?>

<div class="tv-card">
    <h1>Mot de passe oublié</h1>
    <p class="tv-muted">Saisissez votre adresse e-mail pour recevoir un lien de réinitialisation.</p>

    <?php if ($messageText !== null) { ?>
        <div class="tv-alert tv-alert-success" role="status">
            <?= htmlspecialchars($messageText, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php } ?>

    <?php if ($errorText !== null) { ?>
        <div class="tv-alert tv-alert-error" role="alert">
            <?= htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php } ?>

    <form class="tv-form" method="post" action="/mot-de-passe-oublie" data-loading="Envoi en cours…">
        <div class="tv-form-row">
            <label for="reset-email">Adresse e-mail *</label>
            <input
                id="reset-email"
                name="email"
                type="email"
                autocomplete="email"
                required
                value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="tv-actions tv-actions-end">
            <a class="tv-btn tv-btn-secondary" href="/connexion">Retour à la connexion</a>
            <button class="tv-btn" type="submit">Envoyer le lien</button>
        </div>
    </form>
</div>

<?php
require dirname(__DIR__) . '/layout/bas.php';