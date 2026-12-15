<?php
/** @var string $erreur */
/** @var string $email */
/** @var string|null $nonce */
$layoutSimple = true;
include __DIR__ . '/../layout/haut.php';
 
$erreur = $erreur ?? '';
$email  = $email ?? '';
?>
<div class="tv-card">
    <h1>Connexion</h1>
 
    <?php if ($erreur) { ?>
        <div class="tv-alert tv-alert-error" role="alert">Erreur : <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
    <?php } ?>
 
    <form class="tv-form" data-loading method="post" action="/connexion">
        <div class="tv-form-row">
            <label for="connexion-email">Adresse e-mail</label>
            <input id="connexion-email" type="email" name="email" autocomplete="email" autofocus required
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="tv-form-row">
            <label for="connexion-mdp">Mot de passe</label>
            <input id="connexion-mdp" type="password" name="mot_de_passe" autocomplete="current-password" required>
        </div>
        <button class="tv-btn tv-btn-block" type="submit">Se connecter</button>
    </form>
 
    <p class="tv-card-footer">Pas de compte ? <a href="/inscription">S’inscrire</a></p>
    <p class="tv-muted">
    <a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
</p>
</div>
 
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 