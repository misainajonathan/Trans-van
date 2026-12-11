<?php
/** @var list<array<string, mixed>> $reservations */
include __DIR__ . '/../layout/haut.php';
$confirmNonce = $nonce ?? ($csp_nonce ?? '');
?>
<link rel="stylesheet" href="/assets/css/transvan.css"<?= $confirmNonce !== '' ? ' nonce="' . htmlspecialchars((string) $confirmNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
<div class="tv-container">
    <div class="tv-header">
        <h1>Réservations</h1>
        <a class="tv-btn" href="/reservations/nouveau">+ Nouvelle réservation</a>
    </div>

    <?php if (empty($reservations)) { ?>
        <div class="tv-card">
            <p class="tv-muted">Aucune réservation enregistrée pour le moment.</p>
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
                        <th scope="col">Fiche</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $r) { ?>
                    <tr>
                        <td>N° <?= (int) $r['id'] ?></td>
                        <td><?= htmlspecialchars((string) $r['nom'] . ' ' . (string) $r['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $r['statut'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</td>
                        <td><a href="/reservations/<?= (int) $r['id'] ?>">Voir</a></td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>
</div>

<?php include __DIR__ . '/../layout/bas.php'; ?>