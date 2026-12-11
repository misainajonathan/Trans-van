<?php
/** @var array<string, mixed> $client */
/** @var array<string, string> $erreurs */
include __DIR__ . '/../layout/haut.php';
?>

<nav><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; <?= isset($client['id']) ? 'Modifier' : 'Nouveau' ?></nav>

<h1><?= isset($client['id']) ? 'Modifier' : 'Nouveau' ?> client</h1>

<form method="post">
    <p>
        <input name="prenom" placeholder="Prénom" value="<?= htmlspecialchars((string) ($client['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($erreurs['prenom'])) { ?><small style="color:red">✖ <?= htmlspecialchars($erreurs['prenom'], ENT_QUOTES, 'UTF-8') ?></small><?php } ?>
    </p>
    <p>
        <input name="nom" placeholder="Nom" value="<?= htmlspecialchars((string) ($client['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($erreurs['nom'])) { ?><small style="color:red">✖ <?= htmlspecialchars($erreurs['nom'], ENT_QUOTES, 'UTF-8') ?></small><?php } ?>
    </p>
    <p>
        <input name="telephone" placeholder="Téléphone" value="<?= htmlspecialchars((string) ($client['telephone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($erreurs['telephone'])) { ?><small style="color:red">✖ <?= htmlspecialchars($erreurs['telephone'], ENT_QUOTES, 'UTF-8') ?></small><?php } ?>
    </p>
    <p><input name="adresse" placeholder="Adresse" value="<?= htmlspecialchars((string) ($client['adresse'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></p>
    <p>
        <input name="email" placeholder="E-mail" value="<?= htmlspecialchars((string) ($client['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <?php if (isset($erreurs['email'])) { ?><small style="color:red">✖ <?= htmlspecialchars($erreurs['email'], ENT_QUOTES, 'UTF-8') ?></small><?php } ?>
    </p>
    <button type="submit">Enregistrer</button>
</form>

<?php include __DIR__ . '/../layout/bas.php'; ?>
