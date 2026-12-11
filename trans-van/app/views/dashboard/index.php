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
 
$scriptNonce = $nonce ?? ($csp_nonce ?? '');
$nonceAttr = $scriptNonce !== '' ? ' nonce="' . htmlspecialchars((string) $scriptNonce, ENT_QUOTES, 'UTF-8') . '"' : '';
$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
?>
<div class="tv-container">
    <div class="tv-header">
        <h1>Tableau de bord</h1>
    </div>
 
    <div class="tv-card">
        <form class="tv-form tv-form-inline" method="get">
            <div class="tv-form-row">
                <label for="dash-debut">Du</label>
                <input id="dash-debut" type="date" name="debut" value="<?= htmlspecialchars($debut, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="tv-form-row">
                <label for="dash-fin">Au</label>
                <input id="dash-fin" type="date" name="fin" value="<?= htmlspecialchars($fin, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <button class="tv-btn" type="submit">Afficher</button>
        </form>
    </div>
 
    <div class="tv-kpi-grid">
        <div class="tv-kpi">
            <span class="tv-kpi-label">Commandes du jour</span>
            <span class="tv-kpi-value"><?= (int) $jour ?></span>
        </div>
        <div class="tv-kpi">
            <span class="tv-kpi-label">Commandes en attente</span>
            <span class="tv-kpi-value"><?= (int) $attente ?></span>
        </div>
        <div class="tv-kpi">
            <span class="tv-kpi-label">Chiffre d'affaires du <?= htmlspecialchars($debut, ENT_QUOTES, 'UTF-8') ?> au <?= htmlspecialchars($fin, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="tv-kpi-value"><?= number_format((int) $ca, 0, ',', ' ') ?> Ar</span>
        </div>
    </div>
 
    <div class="tv-card">
        <?php if (empty($jours)) { ?>
            <p class="tv-muted">Aucune réservation validée sur cette période.</p>
        <?php } else { ?>
            <div class="tv-chart">
                <canvas id="graphique" aria-label="Évolution du chiffre d'affaires" role="img"></canvas>
            </div>
            <script<?= $nonceAttr ?> src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
            <script<?= $nonceAttr ?>>
            Chart.defaults.color = '#94a3b8';
            Chart.defaults.borderColor = '#243247';
            new Chart(document.getElementById('graphique'), {
                type: 'line',
                data: {
                    labels: <?= json_encode($jours, $jsonFlags) ?>,
                    datasets: [{
                        label: "Chiffre d'affaires (Ar)",
                        data: <?= json_encode($totaux, $jsonFlags) ?>,
                        borderColor: '#38bdf8',
                        backgroundColor: 'rgba(56, 189, 248, 0.15)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: '#cbd5e1' } } }
                }
            });
            </script>
        <?php } ?>
    </div>
</div>
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 