<?php
/** @var array<string, mixed> $client */
/** @var array<string, string> $erreurs */
/** @var string|null $nonce */
include __DIR__ . '/../layout/haut.php';

$client     = $client ?? [];
$erreurs    = $erreurs ?? [];
$estEdition = isset($client['id']);
$scriptNonce = $nonce ?? ($csp_nonce ?? '');
$nonceAttr   = $scriptNonce !== '' ? ' nonce="' . htmlspecialchars((string) $scriptNonce, ENT_QUOTES, 'UTF-8') . '"' : '';

$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$titre = $estEdition
    ? 'Modifier ' . trim((string) ($client['nom'] ?? '') . ' ' . (string) ($client['prenom'] ?? ''))
    : 'Nouveau client';

/** Attributs d'accessibilité d'un champ en erreur. */
$invalide = static fn (string $champ): string => isset($erreurs[$champ])
    ? ' aria-invalid="true" aria-describedby="err-' . $champ . '"'
    : '';
$erreur = static function (string $champ) use ($erreurs, $e): string {
    return isset($erreurs[$champ])
        ? '<span class="tv-field-error" id="err-' . $champ . '">Erreur : ' . $e($erreurs[$champ]) . '</span>'
        : '';
};
?>
<div class="tv-container">
    <nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
        <a href="/clients">Clients</a> &rsaquo;
        <span><?= $estEdition ? 'Modifier' : 'Nouveau' ?></span>
    </nav>

    <div class="tv-header">
        <h1><?= $e($titre) ?></h1>
    </div>

    <form class="tv-form" method="post" id="form-client">
        <div class="tv-card">
            <div class="tv-form-grid">
                <div class="tv-form-row">
                    <label for="client-prenom">Prénom *</label>
                    <input id="client-prenom" type="text" name="prenom" value="<?= $e($client['prenom'] ?? '') ?>"<?= $invalide('prenom') ?>>
                    <?= $erreur('prenom') ?>
                </div>

                <div class="tv-form-row">
                    <label for="client-nom">Nom *</label>
                    <input id="client-nom" type="text" name="nom" value="<?= $e($client['nom'] ?? '') ?>"<?= $invalide('nom') ?>>
                    <?= $erreur('nom') ?>
                </div>

                <div class="tv-form-row">
                    <label for="client-telephone">Téléphone *</label>
                    <input id="client-telephone" type="tel" name="telephone" value="<?= $e($client['telephone'] ?? '') ?>"<?= $invalide('telephone') ?>>
                    <?= $erreur('telephone') ?>
                </div>

                <div class="tv-form-row">
                    <label for="client-email">E-mail (facultatif)</label>
                    <input id="client-email" type="text" inputmode="email" name="email" value="<?= $e($client['email'] ?? '') ?>"<?= $invalide('email') ?>>
                    <?= $erreur('email') ?>
                </div>

                <div class="tv-form-row tv-col-full">
                    <label for="client-adresse">Adresse (facultatif)</label>
                    <input id="client-adresse" type="text" name="adresse" value="<?= $e($client['adresse'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="tv-actions tv-actions-end">
            <a class="tv-btn tv-btn-secondary" href="<?= $estEdition ? '/clients/' . (int) $client['id'] : '/clients' ?>">Annuler</a>
            <button class="tv-btn" type="submit" id="btn-enregistrer">Enregistrer</button>
        </div>
    </form>
</div>

<script<?= $nonceAttr ?>>
document.getElementById('form-client').addEventListener('submit', function () {
    var btn = document.getElementById('btn-enregistrer');
    btn.textContent = 'Enregistrement en cours…';
    btn.disabled = true;
});
</script>

<?php include __DIR__ . '/../layout/bas.php'; ?>
