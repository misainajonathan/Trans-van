<?php
/** @var array<string, mixed> $r */
/** @var list<array<string, mixed>> $lignes */
/** @var list<array<string, mixed>> $trajets */
/** @var bool $editable */
/** @var bool $gestionnaire */
/** @var bool $peutModifier */
include __DIR__ . '/../layout/haut.php';
 
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$id = (int) $r['id'];
$statut = (string) $r['statut'];
 
$peutValider  = $statut === 'brouillon' && $peutModifier;
$peutTerminer = $statut === 'validee' && $gestionnaire;
$peutAnnuler  = in_array($statut, ['brouillon', 'validee'], true) && $gestionnaire;
?>
<nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
    <a href="/reservations">Réservations</a> &rsaquo;
    <span>N° <?= $id ?></span>
</nav>
 
<div class="tv-header">
    <h1>Réservation N° <?= $id ?></h1>
    <div class="tv-actions">
        <a class="tv-btn tv-btn-secondary" href="/reservations">Retour</a>
        <?php if ($peutValider || $peutTerminer || $peutAnnuler) { ?>
        <form class="tv-inline-form" method="post" action="/reservations/<?= $id ?>/statut">
            <?php if ($peutValider) { ?>
                <button class="tv-btn" name="statut" value="validee" type="submit">Valider</button>
            <?php } ?>
            <?php if ($peutTerminer) { ?>
                <button class="tv-btn tv-btn-secondary" name="statut" value="terminee" type="submit">Marquer terminée</button>
            <?php } ?>
            <?php if ($peutAnnuler) { ?>
                <button class="tv-btn tv-btn-danger" name="statut" value="annulee" type="submit"
                        data-confirm="Annuler cette réservation ?" data-confirm-label="Annuler la réservation">Annuler</button>
            <?php } ?>
        </form>
        <?php } ?>
    </div>
</div>
 
<div class="tv-card">
    <dl class="tv-info-grid">
        <div><dt>Client</dt><dd><?= $e((string) $r['prenom'] . ' ' . (string) $r['nom']) ?></dd></div>
        <div><dt>Statut</dt><dd><?= tv_statut_reservation($statut) ?></dd></div>
    </dl>
</div>
 
<div class="tv-card">
    <h2>Trajets réservés</h2>
 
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
                        <?php if ($editable) { ?><th scope="col">Actions</th><?php } ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $l) { ?>
                    <tr>
                        <td><?= $e((string) $l['origine'] . ' → ' . (string) $l['destination']) ?> (<?= $e($l['depart_le']) ?>)</td>
                        <td><?= (int) $l['quantite'] ?> × <?= number_format((float) $l['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                        <td><?= number_format((int) $l['quantite'] * (float) $l['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
                        <?php if ($editable) { ?>
                        <td>
                            <form class="tv-inline-form" method="post" action="/reservations/<?= $id ?>/lignes/<?= (int) $l['id'] ?>/supprimer">
                                <button class="tv-btn tv-btn-danger tv-btn-sm" type="submit">Retirer</button>
                            </form>
                        </td>
                        <?php } ?>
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
    <form class="tv-form tv-form-inline" method="post" action="/reservations/<?= $id ?>/lignes" data-loading>
        <div class="tv-form-row">
            <label for="resa-trajet">Trajet</label>
            <select id="resa-trajet" name="trajet_id" required>
                <?php foreach ($trajets as $t) { ?>
                    <option value="<?= (int) $t['id'] ?>"><?= $e((string) $t['origine'] . ' → ' . (string) $t['destination'] . ' ' . (string) $t['depart_le']) ?> (<?= number_format((float) $t['prix'], 0, ',', ' ') ?> Ar)</option>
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
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 