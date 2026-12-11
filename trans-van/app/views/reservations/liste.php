<?php
/** @var list<array<string, mixed>> $reservations */
include __DIR__ . '/../layout/haut.php';
?>

<h1>Réservations</h1>
<a href="/reservations/nouveau">+ Nouvelle réservation</a>

<?php if (empty($reservations)) { ?>
    <p>Aucune réservation pour l'instant. <a href="/reservations/nouveau">Créez une réservation</a> en choisissant un client.</p>
<?php } else { ?>
    <table>
        <?php foreach ($reservations as $r) { ?>
        <tr>
            <td>N° <?= (int) $r['id'] ?></td>
            <td><?= htmlspecialchars((string) $r['nom'] . ' ' . (string) $r['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $r['statut'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</td>
            <td><a href="/reservations/<?= (int) $r['id'] ?>">Voir</a></td>
        </tr>
        <?php } ?>
    </table>
<?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>
