<?php
/** @var array<int, array<string, mixed>> $clients */
/** @var int $page */
/** @var int $nbPages */
include __DIR__ . '/../layout/haut.php';
?>

<h1>Clients</h1>
<a href="/clients/nouveau">+ Nouveau client</a>

<?php if (empty($clients)) { ?>
    <p>Aucun client pour l'instant. <a href="/clients/nouveau">Ajoutez votre premier client</a> pour commencer.</p>
<?php } else { ?>
    <table>
        <?php foreach ($clients as $c) { ?>
        <tr>
            <td><?= htmlspecialchars($c['nom'], ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars($c['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($c['telephone'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><a href="/clients/<?= htmlspecialchars((string) $c['id'], ENT_QUOTES, 'UTF-8') ?>">Voir</a></td>
        </tr>
        <?php } ?>
    </table>
<?php } ?>

<?php if ($page > 1) { ?><a href="/clients?page=<?= $page - 1 ?>">« Précédent</a><?php } ?>
Page <?= $page ?> / <?= $nbPages ?>
<?php if ($page < $nbPages) { ?><a href="/clients?page=<?= $page + 1 ?>">Suivant »</a><?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>
