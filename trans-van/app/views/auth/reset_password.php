<?php
declare(strict_types=1);

$layoutSimple = true;
$nonce = $nonce ?? ($csp_nonce ?? '');
$tokenValue = (string) ($token ?? '');
$tokenValid = (bool) ($token_valid ?? false);
$errorText = isset($error) && is_string($error) && $error !== '' ? $error : null;

require dirname(__DIR__) . '/layout/haut.php';
?>

<div class="tv-card">
    <h1>Nouveau mot de passe</h1>

    <?php if ($errorText !== null) { ?>
        <div class="tv-alert tv-alert-error" role="alert">
            <?= htmlspecialchars($errorText, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php } ?>

    <?php if ($tokenValid) { ?>
        <form class="tv-form" method="post" action="/reinitialiser-mot-de-passe" data-loading="Mise à jour en cours…">
            <input type="hidden" name="token" value="<?= htmlspecialchars($tokenValue, ENT_QUOTES, 'UTF-8') ?>">

            <div class="tv-form-row">
                <label for="new-password">Nouveau mot de passe *</label>
                <input
                    id="new-password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <div class="tv-form-row">
                <label for="new-password-confirmation">Confirmer le nouveau mot de passe *</label>
                <input
                    id="new-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <div class="tv-actions tv-actions-end">
                <a class="tv-btn tv-btn-secondary" href="/connexion">Annuler</a>
                <button class="tv-btn" type="submit">Enregistrer le mot de passe</button>
            </div>
        </form>
    <?php } else { ?>
        <p class="tv-muted">Ce lien ne permet pas de réinitialiser le mot de passe.</p>
        <div class="tv-actions">
            <a class="tv-btn" href="/mot-de-passe-oublie">Demander un nouveau lien</a>
            <a class="tv-btn tv-btn-secondary" href="/connexion">Retour à la connexion</a>
        </div>
    <?php } ?>
</div>

<?php
require dirname(__DIR__) . '/layout/bas.php';