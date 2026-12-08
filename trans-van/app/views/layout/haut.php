<?php // haut.php ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Trans-van</title>
</head>
<body>
<nav><a href="/">Accueil</a> <a href="/clients">Clients</a>
<?php if (isset($_SESSION['utilisateur'])) { ?>
    <?= htmlspecialchars((string) $_SESSION['utilisateur']['nom'], ENT_QUOTES, 'UTF-8') ?>
    <form method="post" action="/deconnexion" style="display:inline">
        <button type="submit">Déconnexion</button>
    </form>
<?php } else { ?>
    <a href="/connexion">Connexion</a> <a href="/inscription">Inscription</a>
<?php } ?>
</nav>
