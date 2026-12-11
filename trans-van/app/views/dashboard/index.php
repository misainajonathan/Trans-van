<?php
/** @var string $debut */
/** @var string $fin */
/** @var int $jour */
/** @var int $attente */
/** @var int $ca */
/** @var list<string> $jours */
/** @var list<int> $totaux */
/** @var string $nonce */
include __DIR__ . '/../layout/haut.php';
?>

<h1>Tableau de bord</h1>

<form method="get">
    Du <input type="date" name="debut" value="<?= htmlspecialchars($debut, ENT_QUOTES, 'UTF-8') ?>">
    au <input type="date" name="fin" value="<?= htmlspecialchars($fin, ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit">Afficher</button>
</form>

<ul>
    <li>Commandes du jour : <?= $jour ?></li>
    <li>Commandes en attente : <?= $attente ?></li>
    <li>Chiffre d'affaires du <?= htmlspecialchars($debut, ENT_QUOTES, 'UTF-8') ?> au <?= htmlspecialchars($fin, ENT_QUOTES, 'UTF-8') ?> : <?= number_format($ca, 0, ',', ' ') ?> Ar</li>
</ul>

<?php if (empty($jours)) { ?>
    <p>Aucune réservation validée sur cette période. Changez les dates ci-dessus ou validez une réservation.</p>
<?php } else { ?>
    <canvas id="graphique"></canvas>
    <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
    <script nonce="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">
    new Chart(document.getElementById('graphique'), {
        type: 'line',
        data: {
            labels: <?= json_encode($jours, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>,
            datasets: [{ label: "Chiffre d'affaires (Ar)", data: <?= json_encode($totaux, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?> }]
        }
    });
    </script>
<?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>
