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
 
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="tv-header">
    <h1>Réservations</h1>
    <a class="tv-btn" href="/reservations/nouveau">Nouvelle réservation</a>
</div>

<form method="get" action="/reservations">
    <input type="hidden" name="tri" value="<?= $e($tri) ?>">
    <input type="hidden" name="ordre" value="<?= $e($ordre) ?>">
    <input type="search" name="q" placeholder="Rechercher un client" value="<?= $e($recherche) ?>">
    <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['brouillon' => 'Brouillon', 'validee' => 'Validée', 'terminee' => 'Terminée', 'annulee' => 'Annulée'] as $valeur => $libelle) { ?>
            <option value="<?= $valeur ?>" <?= $statut === $valeur ? 'selected' : '' ?>><?= $libelle ?></option>
        <?php } ?>
    </select>
    <button class="tv-btn" type="submit">Filtrer</button>
</form>

<?php if (empty($reservations)) { ?>
    <div class="tv-card tv-empty">
        <?php if ($recherche !== '' || $statut !== '') { ?>
            <h2>Aucun résultat pour cette recherche</h2>
            <p>Modifiez les critères ou réinitialisez les filtres.</p>
            <div class="tv-actions">
                <a class="tv-btn" href="/reservations">Réinitialiser les filtres</a>
            </div>
        <?php } else { ?>
            <h2>Aucune réservation enregistrée pour le moment</h2>
            <p>Créez la première réservation pour un client.</p>
            <div class="tv-actions">
                <a class="tv-btn" href="/reservations/nouveau">Nouvelle réservation</a>
            </div>
        <?php } ?>
    </div>
<?php } else { ?>
    <div class="tv-table-wrap">
        <table class="tv-table">
            <thead>
                <tr>
                    <th scope="col"><?= $lienTri('id', 'Référence') ?></th>
                    <th scope="col"><?= $lienTri('client', 'Client') ?></th>
                    <th scope="col"><?= $lienTri('date', 'Date') ?></th>
                    <th scope="col"><?= $lienTri('statut', 'Statut') ?></th>
                    <th scope="col"><?= $lienTri('total', 'Montant total') ?></th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r) { ?>
                <tr>
                    <td>N° <?= (int) $r['id'] ?></td>
                    <td><?= $e((string) $r['nom'] . ' ' . (string) $r['prenom']) ?></td>
                    <td><?= $e(substr((string) $r['cree_le'], 0, 10)) ?></td>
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
 