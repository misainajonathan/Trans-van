<?php
/** @var list<string> $erreurs */
/** @var string $nom */
/** @var string $email */
include __DIR__ . '/../layout/haut.php';
?>

<h1>Inscription</h1>

<?php foreach ($erreurs as $e) { ?><p><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p><?php } ?>

<form method="post" action="/inscription" onsubmit="setTimeout(() => this.querySelector('button').disabled = true, 0)">
    <input name="nom" placeholder="Nom" value="<?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?>" required>
    <input type="email" name="email" placeholder="E-mail" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
    <input type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères min.)" required>
    <button type="submit">Créer mon compte</button>
</form>
<a href="/connexion">Se connecter</a>

<?php include __DIR__ . '/../layout/bas.php'; ?>
