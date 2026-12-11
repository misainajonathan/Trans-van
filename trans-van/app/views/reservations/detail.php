<?php
/** @var array<string, mixed> $r */
/** @var list<array<string, mixed>> $lignes */
/** @var list<array<string, mixed>> $trajets */
/** @var bool $editable */
/** @var bool $gestionnaire */
/** @var bool $peutModifier */
/** @var string|null $nonce */
include __DIR__ . '/../layout/haut.php';
$confirmNonce = $nonce ?? ($csp_nonce ?? '');
?>
<link rel="stylesheet" href="/assets/css/transvan.css"<?= $confirmNonce !== '' ? ' nonce="' . htmlspecialchars((string) $confirmNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>

<div class="tv-container">
    <nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
        <a href="/">Accueil</a> &gt;
        <a href="/reservations">Réservations</a> &gt;
        <span>N° <?= (int) $r['id'] ?></span>
    </nav>

    <div class="tv-card">
        <h1>Réservation N° <?= (int) $r['id'] ?></h1>
        <p>Client : <strong><?= htmlspecialchars((string) $r['prenom'] . ' ' . (string) $r['nom'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Statut : <strong><?= htmlspecialchars((string) $r['statut'], ENT_QUOTES, 'UTF-8') ?></strong></p>

        <?php if (empty($lignes)) { ?>
            <p class="tv-muted">Aucune ligne enregistrée pour cette réservation.</p>
        <?php } else { ?>
            <div class="tv-table-wrap">
                <table class="tv-table">
                    <thead>
                        <tr>
                            <th scope="col">Trajet</th>
                            <th scope="col">Tarif unitaire</th>
                            <th scope="col">Sous-total</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lignes as $l) { ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $l['origine'] . ' → ' . (string) $l['destination'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $l['depart_le'], ENT_QUOTES, 'UTF-8') ?>)</td>
                            <td><?= (int) $l['quantite'] ?> × <?= number_format((float) $l['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                            <td><?= number_format((int) $l['quantite'] * (float) $l['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                            <td>
                                <?php if ($editable) { ?>
                                <form class="tv-inline-form" method="post" action="/reservations/<?= (int) $r['id'] ?>/lignes/<?= (int) $l['id'] ?>/supprimer">
                                    <button class="tv-btn tv-btn-danger" type="submit">Retirer</button>
                                </form>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>

        <p class="tv-total"><strong>Total : <?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</strong></p>
    </div>

    <?php if ($editable && $trajets !== []) { ?>
    <div class="tv-card">
        <h2>Ajouter un trajet</h2>
        <form class="tv-form tv-form-inline" method="post" action="/reservations/<?= (int) $r['id'] ?>/lignes">
            <div class="tv-form-row">
                <label for="resa-trajet">Trajet</label>
                <select id="resa-trajet" name="trajet_id" required>
                    <?php foreach ($trajets as $t) { ?>
                        <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars((string) $t['origine'] . ' → ' . (string) $t['destination'] . ' ' . (string) $t['depart_le'], ENT_QUOTES, 'UTF-8') ?> (<?= number_format((float) $t['prix'], 0, ',', ' ') ?> Ar)</option>
                    <?php } ?>
                </select>
            </div>
            <div class="tv-form-row">
                <label for="resa-quantite">Places</label>
                <input id="resa-quantite" type="number" name="quantite" min="1" value="1" required>
            </div>
            <button class="tv-btn" type="submit">Ajouter</button>
        </form>
    </div>
    <?php } ?>

    <div class="tv-card">
        <?php if (($r['statut'] === 'brouillon' && $peutModifier)
            || ($r['statut'] === 'validee' && $gestionnaire)
            || (in_array($r['statut'], ['brouillon', 'validee'], true) && $gestionnaire)
        ) { ?>
        <form class="tv-form tv-form-inline" method="post" action="/reservations/<?= (int) $r['id'] ?>/statut">
            <?php if ($r['statut'] === 'brouillon' && $peutModifier) { ?>
                <button class="tv-btn" name="statut" value="validee">Valider</button>
            <?php } ?>
            <?php if ($r['statut'] === 'validee' && $gestionnaire) { ?>
                <button class="tv-btn tv-btn-secondary" name="statut" value="terminee">Marquer terminée</button>
            <?php } ?>
            <?php if (in_array($r['statut'], ['brouillon', 'validee'], true) && $gestionnaire) { ?>
                <button class="tv-btn tv-btn-danger" name="statut" value="annulee" data-confirm="Annuler cette réservation ?">Annuler</button>
            <?php } ?>
        </form>
        <?php } ?>

        <div class="tv-actions">
            <a class="tv-btn tv-btn-secondary" href="/reservations">Retour</a>
        </div>
    </div>
</div>

<?php if ($confirmNonce !== '') { ?>
<script nonce="<?= htmlspecialchars((string) $confirmNonce, ENT_QUOTES, 'UTF-8') ?>">
document.querySelectorAll('button[data-confirm]').forEach(function (button) {
    button.addEventListener('click', function (event) {
        var message = button.getAttribute('data-confirm') || 'Confirmer cette action ?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});
</script>
<?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>