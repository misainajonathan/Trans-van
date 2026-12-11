<?php if (!headers_sent()) { header('Cache-Control: no-store'); } // haut.php ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Trans-van</title>
</head>
<body>
<header>
    <a class="brand" href="/">Trans-van</a>
    <nav aria-label="Navigation principale">
        <a href="/">Accueil</a>
        <?php if (isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur'])) { ?>
            <a href="/clients">Clients</a>
            <a href="/trips">Trajets</a>
            <a href="/reservations">Réservations</a>
            <?php if (in_array($_SESSION['utilisateur']['role'] ?? null, ['gestionnaire', 'administrateur'], true)) { ?>
                <a href="/dashboard">Tableau de bord</a>
            <?php } ?>
            <span><?= htmlspecialchars((string) ($_SESSION['utilisateur']['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
            <form method="post" action="/deconnexion">
                <button type="submit">Déconnexion</button>
            </form>
        <?php } else { ?>
            <a href="/connexion">Connexion</a>
            <a href="/inscription">Inscription</a>
        <?php } ?>
    </nav>
</header>
<main>
