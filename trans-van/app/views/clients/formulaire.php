<?php
/** @var array<string, mixed> $client */
/** @var list<string> $erreurs */
include __DIR__ . '/../layout/haut.php';
?>

<h1><?= isset($client['id']) ? 'Modifier' : 'Nouveau' ?> client</h1>

<?php foreach ($erreurs as $e) { ?>
    <p><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></p>
<?php } ?>

<form method="post" onsubmit="setTimeout(() => this.querySelector('button').disabled = true, 0)">
    <input name="prenom" placeholder="Prénom" value="<?= htmlspecialchars($client['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <input name="nom" placeholder="Nom" value="<?= htmlspecialchars($client['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <input name="telephone" placeholder="Téléphone" value="<?= htmlspecialchars($client['telephone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <input name="email" placeholder="E-mail" value="<?= htmlspecialchars($client['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">Enregistrer</button>
</form>

<?php include __DIR__ . '/../layout/bas.php'; ?>
