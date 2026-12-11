<?php
/** @var list<array<string, mixed>> $clients */
include __DIR__ . '/../layout/haut.php';
 
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<nav class="tv-breadcrumb" aria-label="Fil d’Ariane">
    <a href="/reservations">Réservations</a> &rsaquo;
    <span>Nouvelle</span>
</nav>
 
<div class="tv-header">
    <h1>Nouvelle réservation</h1>
</div>
 
<form class="tv-form" method="post" action="/reservations" data-loading>
    <div class="tv-card">
        <div class="tv-form-row">
            <label for="resa-client">Client *</label>
            <select id="resa-client" name="client_id" required>
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $c) { ?>
                    <option value="<?= (int) $c['id'] ?>"><?= $e((string) $c['nom'] . ' ' . (string) $c['prenom']) ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
 
    <div class="tv-actions tv-actions-end">
        <a class="tv-btn tv-btn-secondary" href="/reservations">Annuler</a>
        <button class="tv-btn" type="submit">Continuer</button>
    </div>
</form>
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 