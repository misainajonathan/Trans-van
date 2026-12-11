<?php
/** @var array<string, mixed> $client */
include __DIR__ . '/../layout/haut.php';
?>

<nav><a href="/">Accueil</a> &gt; <a href="/clients">Clients</a> &gt; <?= htmlspecialchars((string) $client['prenom'] . ' ' . (string) $client['nom'], ENT_QUOTES, 'UTF-8') ?></nav>

<h1><?= htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
<p>Téléphone : <?= htmlspecialchars($client['telephone'], ENT_QUOTES, 'UTF-8') ?></p>
<p>E-mail : <?= htmlspecialchars($client['email'] ?? '-', ENT_QUOTES, 'UTF-8') ?></p>

<a href="/clients/<?= htmlspecialchars((string) $client['id'], ENT_QUOTES, 'UTF-8') ?>/modifier">Modifier</a>
<?php if (isset($_SESSION['utilisateur']['role']) && in_array($_SESSION['utilisateur']['role'], ['gestionnaire', 'administrateur'], true)) { ?>
<form method="post" action="/clients/<?= htmlspecialchars((string) $client['id'], ENT_QUOTES, 'UTF-8') ?>/supprimer" onsubmit="return confirm('Supprimer ce client ?')">
    <button type="submit">Supprimer</button>
</form>
<?php } ?>
<a href="/clients">Retour</a>

<?php include __DIR__ . '/../layout/bas.php'; ?>
