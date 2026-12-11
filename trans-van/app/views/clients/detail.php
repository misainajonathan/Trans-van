<?php
/** @var array<string, mixed> $client */
/** @var list<array<string, mixed>>|null $reservations  réservations du client (id, origine, destination, depart_le, statut) */
/** @var string|null $nonce */
include __DIR__ . '/../layout/haut.php';

$scriptNonce = $nonce ?? ($csp_nonce ?? '');
$nonceAttr   = $scriptNonce !== '' ? ' nonce="' . htmlspecialchars((string) $scriptNonce, ENT_QUOTES, 'UTF-8') . '"' : '';
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$nomComplet   = trim((string) $client['nom'] . ' ' . (string) $client['prenom']);
$peutSupprimer = isset($_SESSION['utilisateur']['role'])
    && in_array($_SESSION['utilisateur']['role'], ['gestionnaire', 'administrateur'], true);

$creeLe = $client['cree_le'] ?? $client['created_at'] ?? $client['date_creation'] ?? null;
$creeLe = ($creeLe !== null && ($ts = strtotime((string) $creeLe)) !== false) ? date('d/m/Y', $ts) : null;

$statuts = [
    'brouillon' => ['En attente', 'tv-badge-warning'],
    'validee'   => ['Confirmée', 'tv-badge-success'],
    'terminee'  => ['Terminée', ''],
    'annulee'   => ['Annulée', 'tv-badge-danger'],
];
?>
<div class="tv-container">
    <nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
        <a href="/clients">Clients</a> &rsaquo;
        <span><?= $e($nomComplet) ?></span>
    </nav>

    <div class="tv-header tv-header-detail">
        <h1><?= $e($nomComplet) ?></h1>
        <div class="tv-actions">
            <a class="tv-btn tv-btn-secondary" href="/clients">Retour à la liste</a>
            <a class="tv-btn tv-btn-secondary" href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
            <?php if ($peutSupprimer) { ?>
                <button class="tv-btn tv-btn-danger" type="button" data-open-dialog="dialogue-suppression">Supprimer</button>
            <?php } ?>
        </div>
    </div>

    <div class="tv-card">
        <dl class="tv-info-grid">
            <div><dt>Téléphone</dt><dd><?= $e($client['telephone']) ?></dd></div>
            <div><dt>E-mail</dt><dd><?= $e(($client['email'] ?? '') !== '' ? $client['email'] : '-') ?></dd></div>
            <div><dt>Adresse</dt><dd><?= $e(($client['adresse'] ?? '') !== '' ? $client['adresse'] : '-') ?></dd></div>
            <?php if ($creeLe !== null) { ?>
                <div><dt>Créé le</dt><dd><?= $e($creeLe) ?></dd></div>
            <?php } ?>
        </dl>
    </div>

    <?php if (isset($reservations)) { ?>
    <div class="tv-card">
        <h2>Réservations de ce client</h2>
        <?php if ($reservations === []) { ?>
            <p class="tv-muted">Aucune réservation pour ce client.</p>
        <?php } else { ?>
            <div class="tv-table-wrap">
                <table class="tv-table">
                    <thead>
                        <tr>
                            <th scope="col">N°</th>
                            <th scope="col">Trajet</th>
                            <th scope="col">Départ</th>
                            <th scope="col">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $r) {
                            [$libelle, $classe] = $statuts[(string) ($r['statut'] ?? '')] ?? [(string) ($r['statut'] ?? ''), '']; ?>
                        <tr>
                            <td><a href="/reservations/<?= (int) $r['id'] ?>"><?= (int) $r['id'] ?></a></td>
                            <td><?= $e((string) ($r['origine'] ?? '') . ' → ' . (string) ($r['destination'] ?? '')) ?></td>
                            <td><?= $e($r['depart_le'] ?? '') ?></td>
                            <td><span class="tv-badge <?= $classe ?>"><?= $e($libelle) ?></span></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>

<?php if ($peutSupprimer) { ?>
<dialog class="tv-dialog" id="dialogue-suppression" aria-labelledby="dialogue-titre">
    <h2 id="dialogue-titre">Supprimer « <?= $e($nomComplet) ?> » ?</h2>
    <p>Le client sera masqué de la liste (suppression logique). Ses réservations sont conservées.</p>
    <div class="tv-actions tv-actions-end">
        <button class="tv-btn tv-btn-secondary" type="button" data-close-dialog>Annuler</button>
        <form class="tv-inline-form" method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
            <button class="tv-btn tv-btn-danger" type="submit">Supprimer</button>
        </form>
    </div>
</dialog>

<script<?= $nonceAttr ?>>
document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var dlg = document.getElementById(btn.getAttribute('data-open-dialog'));
        if (dlg && typeof dlg.showModal === 'function') { dlg.showModal(); }
    });
});
document.querySelectorAll('dialog [data-close-dialog]').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('dialog').close(); });
});
</script>
<?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>
