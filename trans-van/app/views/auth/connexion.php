<?php
/** @var string $erreur */
/** @var string $email */
include __DIR__ . '/../layout/haut.php';
?>

<h1>Connexion</h1>

<?php if ($erreur) { ?><p><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p><?php } ?>

<form method="post" action="/connexion" onsubmit="setTimeout(() => this.querySelector('button').disabled = true, 0)">
    <input type="email" name="email" placeholder="E-mail" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
    <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
    <button type="submit">Se connecter</button>
</form>
<a href="/inscription">S'inscrire</a>

<?php include __DIR__ . '/../layout/bas.php'; ?>
