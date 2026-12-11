<?php
/** @var list<array<string, mixed>> $clients */
include __DIR__ . '/../layout/haut.php';
?>

<nav><a href="/">Accueil</a> &gt; <a href="/reservations">Réservations</a> &gt; Nouvelle</nav>

<h1>Nouvelle réservation</h1>

<form method="post" action="/reservations">
    <select name="client_id" required>
        <option value="">-- Client --</option>
        <?php foreach ($clients as $c) { ?>
            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['nom'] . ' ' . (string) $c['prenom'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php } ?>
    </select>
    <button type="submit">Continuer</button>
</form>

<?php include __DIR__ . '/../layout/bas.php'; ?>
