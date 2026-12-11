<?php
/** @var list<array<string, mixed>> $clients */
include __DIR__ . '/../layout/haut.php';
$confirmNonce = $nonce ?? ($csp_nonce ?? '');
?>
<link rel="stylesheet" href="/assets/css/transvan.css"<?= $confirmNonce !== '' ? ' nonce="' . htmlspecialchars((string) $confirmNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>

<div class="tv-container">
    <nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt;
        <a href="/reservations">Réservations</a> &gt;
        <span>Nouvelle</span>
    </nav>

    <div class="tv-card">
        <h1>Nouvelle réservation</h1>

        <form class="tv-form" method="post" action="/reservations">
            <div class="tv-form-row">
                <label for="resa-client">Client</label>
                <select id="resa-client" name="client_id" required>
                    <option value="">-- Choisir un client --</option>
                    <?php foreach ($clients as $c) { ?>
                        <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['nom'] . ' ' . (string) $c['prenom'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="tv-actions">
                <button class="tv-btn" type="submit">Continuer</button>
                <a class="tv-btn tv-btn-secondary" href="/reservations">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../layout/bas.php'; ?>