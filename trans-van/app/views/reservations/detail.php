<?php
/** @var array<string, mixed> $r */
/** @var list<array<string, mixed>> $lignes */
/** @var list<array<string, mixed>> $trajets */
/** @var bool $editable */
/** @var bool $gestionnaire */
/** @var bool $peutModifier */
include __DIR__ . '/../layout/haut.php';
?>

<nav><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; N° <?= (int) $r['id'] ?></nav>

<h1>Réservation N° <?= (int) $r['id'] ?></h1>
<p>Client : <?= htmlspecialchars((string) $r['prenom'] . ' ' . (string) $r['nom'], ENT_QUOTES, 'UTF-8') ?></p>
<p>Statut : <?= htmlspecialchars((string) $r['statut'], ENT_QUOTES, 'UTF-8') ?></p>

<?php if (empty($lignes)) { ?>
    <p>Cette réservation est vide.<?= $editable ? ' Choisissez un trajet et une quantité ci-dessous, puis cliquez sur « Ajouter ».' : '' ?></p>
<?php } else { ?>
    <table>
        <?php foreach ($lignes as $l) { ?>
        <tr>
            <td><?= htmlspecialchars((string) $l['origine'] . ' → ' . (string) $l['destination'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string) $l['depart_le'], ENT_QUOTES, 'UTF-8') ?>)</td>
            <td><?= (int) $l['quantite'] ?> × <?= number_format((float) $l['prix_unitaire'], 0, ',', ' ') ?></td>
            <td><?= number_format((int) $l['quantite'] * (float) $l['prix_unitaire'], 0, ',', ' ') ?> Ar</td>
            <td>
                <?php if ($editable) { ?>
                <form method="post" action="/reservations/<?= (int) $r['id'] ?>/lignes/<?= (int) $l['id'] ?>/supprimer">
                    <button type="submit">Retirer</button>
                </form>
                <?php } ?>
            </td>
        </tr>
        <?php } ?>
    </table>
<?php } ?>
<p><strong>Total : <?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</strong></p>

<?php if ($editable && $trajets !== []) { ?>
    <form method="post" action="/reservations/<?= (int) $r['id'] ?>/lignes">
        <select name="trajet_id" required>
            <?php foreach ($trajets as $t) { ?>
                <option value="<?= (int) $t['id'] ?>"><?= htmlspecialchars((string) $t['origine'] . ' → ' . (string) $t['destination'] . ' ' . (string) $t['depart_le'], ENT_QUOTES, 'UTF-8') ?> (<?= number_format((float) $t['prix'], 0, ',', ' ') ?> Ar)</option>
            <?php } ?>
        </select>
        <input type="number" name="quantite" min="1" value="1" required>
        <button type="submit">Ajouter</button>
    </form>
<?php } ?>

<?php if (($r['statut'] === 'brouillon' && $peutModifier)
    || ($r['statut'] === 'validee' && $gestionnaire)
    || (in_array($r['statut'], ['brouillon', 'validee'], true) && $gestionnaire)
) { ?>
<form method="post" action="/reservations/<?= (int) $r['id'] ?>/statut">
    <?php if ($r['statut'] === 'brouillon' && $peutModifier) { ?>
        <button name="statut" value="validee">Valider</button>
    <?php } ?>
    <?php if ($r['statut'] === 'validee' && $gestionnaire) { ?>
        <button name="statut" value="terminee">Marquer terminée</button>
    <?php } ?>
    <?php if (in_array($r['statut'], ['brouillon', 'validee'], true) && $gestionnaire) { ?>
        <button name="statut" value="annulee" onclick="return confirm('Annuler cette réservation ?')">Annuler</button>
    <?php } ?>
</form>
<?php } ?>

<a href="/reservations">Retour</a>

<?php include __DIR__ . '/../layout/bas.php'; ?>
