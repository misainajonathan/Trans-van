<?php
/** @var list<array<string, mixed>> $entries */
/** @var array<string, array{0: string, 1: string}> $actions  code => [libellé, gravité] */
/** @var array{action: string, utilisateur: string, du: string, au: string} $filters */
/** @var bool $has_active_filter */
/** @var int $page */
/** @var int $nbPages */
/** @var int $total */
/** @var int $perPage */
include __DIR__ . '/../layout/haut.php';

$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

/** URL /admin/journal?... en conservant les filtres. */
$url = static function (array $params) use ($filters, $page): string {
    $base = array_merge($filters, ['page' => $page], $params);
    $base = array_filter($base, static fn ($v) => $v !== '' && $v !== null);
    return '/admin/journal' . ($base !== [] ? '?' . http_build_query($base) : '');
};

/** Détails JSON => « clé : valeur · clé : valeur ». */
$detailsTexte = static function (?string $json) use ($e): string {
    if ($json === null || $json === '') {
        return '';
    }
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return '';
    }
    $parts = [];
    foreach ($data as $cle => $valeur) {
        $valeur = is_array($valeur) ? json_encode($valeur, JSON_UNESCAPED_UNICODE) : (string) $valeur;
        $parts[] = $e(str_replace('_', ' ', (string) $cle)) . ' : <strong>' . $e($valeur) . '</strong>';
    }
    return implode(' · ', $parts);
};

$badge = static function (string $code) use ($actions, $e): string {
    [$libelle, $gravite] = $actions[$code] ?? [$code, ''];
    $classe = $gravite === 'danger' ? ' tv-badge-danger' : ($gravite === 'warning' ? ' tv-badge-warning' : '');
    return '<span class="tv-badge' . $classe . '">' . $e($libelle) . '</span>';
};
?>
<div class="tv-header">
    <h1>Journal des actions</h1>
</div>

<div class="tv-card">
    <form class="tv-form tv-form-inline" method="get" action="/admin/journal" role="search">
        <div class="tv-form-row">
            <label for="journal-action">Action</label>
            <select id="journal-action" name="action">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $code => [$libelle, $gravite]) { ?>
                    <option value="<?= $e($code) ?>"<?= $filters['action'] === $code ? ' selected' : '' ?>><?= $e($libelle) ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="tv-form-row">
            <label for="journal-utilisateur">Utilisateur</label>
            <input id="journal-utilisateur" type="text" name="utilisateur" value="<?= $e($filters['utilisateur']) ?>" placeholder="Nom, e-mail saisi ou n° d’utilisateur">
        </div>
        <div class="tv-form-row">
            <label for="journal-du">Du</label>
            <input id="journal-du" type="date" name="du" value="<?= $e($filters['du']) ?>">
        </div>
        <div class="tv-form-row">
            <label for="journal-au">Au</label>
            <input id="journal-au" type="date" name="au" value="<?= $e($filters['au']) ?>">
        </div>
        <div class="tv-actions">
            <button class="tv-btn" type="submit">Filtrer</button>
            <?php if ($has_active_filter) { ?>
                <a class="tv-btn tv-btn-secondary" href="/admin/journal">Réinitialiser</a>
            <?php } ?>
        </div>
    </form>
</div>

<?php if (empty($entries)) { ?>
    <div class="tv-card tv-empty">
        <?php if ($has_active_filter) { ?>
            <h2>Aucune entrée ne correspond à ces filtres</h2>
            <p>Modifiez vos critères ou réinitialisez les filtres.</p>
            <div class="tv-actions">
                <a class="tv-btn tv-btn-secondary" href="/admin/journal">Réinitialiser les filtres</a>
            </div>
        <?php } else { ?>
            <h2>Le journal est vide</h2>
            <p>Les actions sensibles apparaîtront ici dès qu’elles auront lieu.</p>
        <?php } ?>
    </div>
<?php } else { ?>
    <div class="tv-table-wrap">
        <table class="tv-table">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col">Utilisateur</th>
                    <th scope="col">Action</th>
                    <th scope="col">Cible</th>
                    <th scope="col">Détails</th>
                    <th scope="col">Adresse IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($entries as $row) {
                    $ts = strtotime((string) $row['cree_le']);
                    $cible = ($row['cible_type'] ?? '') !== ''
                        ? $e($row['cible_type']) . ($row['cible_id'] !== null ? ' n° ' . (int) $row['cible_id'] : '')
                        : '-';
                    $acteur = (string) $row['acteur'] !== '' ? (string) $row['acteur'] : '-';
                    ?>
                <tr>
                    <td data-label="Date"><?= $ts !== false ? $e(date('d/m/Y H:i', $ts)) : $e($row['cree_le']) ?></td>
                    <td data-label="Utilisateur"><?= $e($acteur) ?><?= $row['utilisateur_id'] !== null ? ' <span class="tv-muted">(n° ' . (int) $row['utilisateur_id'] . ')</span>' : '' ?></td>
                    <td data-label="Action"><?= $badge((string) $row['action']) ?></td>
                    <td data-label="Cible"><?= $cible ?></td>
                    <td data-label="Détails" class="tv-details"><?= $detailsTexte($row['details'] ?? null) ?: '-' ?></td>
                    <td data-label="Adresse IP"><?= $e($row['ip'] ?? '-') ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php } ?>

<div class="tv-pagination">
    <span>
        <?php if ($total > 0) { ?>
            Entrées <?= ($page - 1) * $perPage + 1 ?> à <?= min($total, $page * $perPage) ?> sur <?= $total ?>
        <?php } ?>
    </span>
    <div class="tv-pagination-nav">
        <?php if ($page > 1) { ?>
            <a class="tv-btn tv-btn-secondary" href="<?= $e($url(['page' => $page - 1])) ?>">Précédent</a>
        <?php } else { ?>
            <span class="tv-btn tv-btn-secondary is-disabled" aria-disabled="true">Précédent</span>
        <?php } ?>
        <span>Page <?= $page ?> / <?= $nbPages ?></span>
        <?php if ($page < $nbPages) { ?>
            <a class="tv-btn tv-btn-secondary" href="<?= $e($url(['page' => $page + 1])) ?>">Suivant</a>
        <?php } else { ?>
            <span class="tv-btn tv-btn-secondary is-disabled" aria-disabled="true">Suivant</span>
        <?php } ?>
    </div>
</div>

<?php include __DIR__ . '/../layout/bas.php'; ?>