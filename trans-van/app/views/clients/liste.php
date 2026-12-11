<?php
/** @var list<array<string, mixed>> $clients */
/** @var int $page */
/** @var int $nbPages */
/** @var int|null $total        nombre total de clients (après recherche) */
/** @var int|null $parPage      taille de page (10 par défaut) */
/** @var string|null $q         terme recherché */
/** @var string|null $tri       colonne de tri : nom | prenom | telephone */
/** @var string|null $ordre     asc | desc */
/** @var array{type: string, message: string}|null $flash */
include __DIR__ . '/../layout/haut.php';

$clients  = $clients ?? [];
$page     = max(1, (int) ($page ?? 1));
$nbPages  = max(1, (int) ($nbPages ?? 1));
$parPage  = max(1, (int) ($parPage ?? 10));
$total    = isset($total) ? (int) $total : null;
$q        = trim((string) ($q ?? ($_GET['q'] ?? '')));
$tri      = in_array($tri ?? ($_GET['tri'] ?? 'nom'), ['nom', 'prenom', 'telephone'], true) ? ($tri ?? $_GET['tri'] ?? 'nom') : 'nom';
$ordre    = strtolower((string) ($ordre ?? ($_GET['ordre'] ?? 'asc'))) === 'desc' ? 'desc' : 'asc';
$flash    = $flash ?? null;

$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

/** Construit une URL /clients?... en conservant recherche, tri et page. */
$url = static function (array $params) use ($q, $tri, $ordre, $page): string {
    $base = array_merge(['q' => $q, 'tri' => $tri, 'ordre' => $ordre, 'page' => $page], $params);
    $base = array_filter($base, static fn ($v) => $v !== '' && $v !== null);
    return '/clients' . ($base !== [] ? '?' . http_build_query($base) : '');
};

/** En-tête de colonne triable. */
$colonne = static function (string $cle, string $libelle) use ($tri, $ordre, $url, $e): string {
    $actif   = $tri === $cle;
    $suivant = $actif && $ordre === 'asc' ? 'desc' : 'asc';
    $fleche  = $actif ? ($ordre === 'asc' ? ' ▲' : ' ▼') : '';
    return '<a href="' . $e($url(['tri' => $cle, 'ordre' => $suivant, 'page' => 1])) . '">' . $e($libelle) . $fleche . '</a>';
};
?>
<div class="tv-container">
    <div class="tv-header">
        <h1>Clients</h1>
        <a class="tv-btn" href="/clients/nouveau">Nouveau client</a>
    </div>

    <?php if (is_array($flash) && ($flash['message'] ?? '') !== '') { ?>
        <div class="tv-alert <?= ($flash['type'] ?? 'success') === 'error' ? 'tv-alert-error' : 'tv-alert-success' ?>" role="status">
            <?= ($flash['type'] ?? 'success') === 'error' ? 'Erreur' : 'Succès' ?> : <?= $e($flash['message']) ?>
        </div>
    <?php } ?>

    <form class="tv-search" method="get" action="/clients" role="search">
        <label class="tv-sr-only" for="client-recherche">Rechercher un client</label>
        <input id="client-recherche" type="search" name="q" value="<?= $e($q) ?>" placeholder="Rechercher un nom ou un téléphone">
        <input type="hidden" name="tri" value="<?= $e($tri) ?>">
        <input type="hidden" name="ordre" value="<?= $e($ordre) ?>">
        <button class="tv-sr-only" type="submit">Rechercher</button>
    </form>

    <?php if (empty($clients)) { ?>
        <div class="tv-card tv-empty">
            <?php if ($q !== '') { ?>
                <h2>Aucun client trouvé pour « <?= $e($q) ?> »</h2>
                <p>Vérifiez l’orthographe ou créez un nouveau client.</p>
                <div class="tv-actions">
                    <a class="tv-btn tv-btn-secondary" href="/clients">Effacer la recherche</a>
                    <a class="tv-btn" href="/clients/nouveau">Nouveau client</a>
                </div>
            <?php } else { ?>
                <h2>Aucun client enregistré pour le moment</h2>
                <p>Commencez par créer votre premier client.</p>
                <div class="tv-actions">
                    <a class="tv-btn" href="/clients/nouveau">Nouveau client</a>
                </div>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="tv-table-wrap">
            <table class="tv-table">
                <thead>
                    <tr>
                        <th scope="col" aria-sort="<?= $tri === 'nom' ? ($ordre === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><?= $colonne('nom', 'Nom') ?></th>
                        <th scope="col" aria-sort="<?= $tri === 'prenom' ? ($ordre === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><?= $colonne('prenom', 'Prénom') ?></th>
                        <th scope="col" aria-sort="<?= $tri === 'telephone' ? ($ordre === 'asc' ? 'ascending' : 'descending') : 'none' ?>"><?= $colonne('telephone', 'Téléphone') ?></th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clients as $c) { ?>
                    <tr>
                        <td><?= $e($c['nom']) ?></td>
                        <td><?= $e($c['prenom']) ?></td>
                        <td><?= $e($c['telephone']) ?></td>
                        <td class="tv-table-actions">
                            <a href="/clients/<?= (int) $c['id'] ?>">Voir</a><a href="/clients/<?= (int) $c['id'] ?>/modifier">Modifier</a>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    <?php } ?>

    <div class="tv-pagination">
        <span>
            <?php if ($total !== null && $total > 0) { ?>
                Clients <?= ($page - 1) * $parPage + 1 ?> à <?= min($total, $page * $parPage) ?> sur <?= $total ?>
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
</div>

<?php include __DIR__ . '/../layout/bas.php'; ?>
