<?php
/** @var list<array<string, mixed>> $reservations */
include __DIR__ . '/../layout/haut.php';
 
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="tv-header">
    <h1>Réservations</h1>
    <a class="tv-btn" href="/reservations/nouveau">Nouvelle réservation</a>
</div>
 
<?php if (empty($reservations)) { ?>
    <div class="tv-card tv-empty">
        <h2>Aucune réservation enregistrée pour le moment</h2>
        <p>Créez la première réservation pour un client.</p>
        <div class="tv-actions">
            <a class="tv-btn" href="/reservations/nouveau">Nouvelle réservation</a>
        </div>
    </div>
<?php } else { ?>
    <div class="tv-table-wrap">
        <table class="tv-table">
            <thead>
                <tr>
                    <th scope="col">Référence</th>
                    <th scope="col">Client</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Montant total</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r) { ?>
                <tr>
                    <td>N° <?= (int) $r['id'] ?></td>
                    <td><?= $e((string) $r['nom'] . ' ' . (string) $r['prenom']) ?></td>
                    <td><?= tv_statut_reservation((string) $r['statut']) ?></td>
                    <td><?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</td>
                    <td class="tv-table-actions"><a href="/reservations/<?= (int) $r['id'] ?>">Voir</a></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 