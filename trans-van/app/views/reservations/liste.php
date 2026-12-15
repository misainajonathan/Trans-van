<?php
/** @var list<array<string, mixed>> $reservations */
/** @var string $recherche */
/** @var string $statut */
/** @var string $tri */
/** @var string $ordre */

$lienTri = static function (string $colonne, string $libelle) use ($tri, $ordre, $recherche, $statut): string {
    $sens = $tri === $colonne && $ordre === 'asc' ? 'desc' : 'asc';
    $fleche = $tri === $colonne ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '';
    $url = '/reservations?' . http_build_query([
        'q' => $recherche,
        'statut' => $statut,
        'tri' => $colonne,
        'ordre' => $sens,
    ]);

    return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">'
        . htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') . $fleche . '</a>';
};

include __DIR__ . '/../layout/haut.php';
?>

<h1>Réservations</h1>
<a href="/reservations/nouveau">+ Nouvelle réservation</a>

<form method="get" action="/reservations">
    <input type="hidden" name="tri" value="<?= htmlspecialchars($tri, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="ordre" value="<?= htmlspecialchars($ordre, ENT_QUOTES, 'UTF-8') ?>">
    <input type="search" name="q" placeholder="Rechercher un client" value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>">
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['brouillon', 'validee', 'terminee', 'annulee'] as $optionStatut) { ?>
            <option value="<?= $optionStatut ?>" <?= $statut === $optionStatut ? 'selected' : '' ?>><?= $optionStatut ?></option>
        <?php } ?>
    </select>
    <button type="submit">Filtrer</button>
</form>

<?php if (empty($reservations)) { ?>
    <?php if ($recherche !== '' || $statut !== '') { ?>
        <p>Aucun résultat pour cette recherche. Modifiez les critères ou <a href="/reservations">réinitialisez les filtres</a>.</p>
    <?php } else { ?>
        <p>Aucune réservation pour l'instant. <a href="/reservations/nouveau">Créez une réservation</a> en choisissant un client.</p>
    <?php } ?>
<?php } else { ?>
    <table>
        <thead>
            <tr>
                <th><?= $lienTri('id', 'N°') ?></th>
                <th><?= $lienTri('client', 'Client') ?></th>
                <th><?= $lienTri('date', 'Date') ?></th>
                <th><?= $lienTri('statut', 'Statut') ?></th>
                <th><?= $lienTri('total', 'Total') ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($reservations as $r) { ?>
        <tr>
            <td><?= (int) $r['id'] ?></td>
            <td><?= htmlspecialchars((string) $r['nom'] . ' ' . (string) $r['prenom'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars(substr((string) $r['cree_le'], 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $r['statut'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= number_format((float) $r['total'], 0, ',', ' ') ?> Ar</td>
            <td><a href="/reservations/<?= (int) $r['id'] ?>">Voir</a></td>
        </tr>
        <?php } ?>
        </tbody>
    </table>
<?php } ?>

<?php include __DIR__ . '/../layout/bas.php'; ?>
