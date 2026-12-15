<?php
// haut.php
require_once __DIR__ . '/composants.php';
// Pour une page sans menu (connexion, inscription, erreurs) : définir $layoutSimple = true avant l'include.
$styleNonce   = $nonce ?? ($csp_nonce ?? '');
$layoutSimple = $layoutSimple ?? false;

$tvChemin = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$tvActif  = static fn (string $href): bool => $href === '/'
    ? $tvChemin === '/'
    : ($tvChemin === $href || str_starts_with($tvChemin, $href . '/'));

$tvUser = isset($_SESSION['utilisateur']) && is_array($_SESSION['utilisateur']) ? $_SESSION['utilisateur'] : null;

$tvLogo = '<span class="tv-brand-mark" aria-hidden="true">'
    . '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
    . '<path d="M3 17h1m16 0h1M5 17a2 2 0 1 0 4 0m6 0a2 2 0 1 0 4 0"/>'
    . '<path d="M5 17H3v-6l2-5h12l4 5v6h-2m-10 0h6"/>'
    . '<path d="M3 11h18"/>'
    . '</svg></span>'
    . '<span class="tv-brand-text">'
    . '<span class="tv-brand-name">Trans-van</span>'
    . '<span class="tv-brand-tagline">Transport &amp; Réservations</span>'
    . '</span>';

$tvLiens = [['/', 'Accueil']];
if ($tvUser !== null) {
    $tvLiens[] = ['/clients', 'Clients'];
    $tvLiens[] = ['/trips', 'Trajets'];
    $tvLiens[] = ['/reservations', 'Réservations'];
    if (in_array($tvUser['role'] ?? null, ['gestionnaire', 'administrateur'], true)) {
        $tvLiens[] = ['/dashboard', 'Tableau de bord'];
    }
    $tvLiens[] = ['/profil', 'Profil'];
    if (($tvUser['role'] ?? null) === 'administrateur') {
        $tvLiens[] = ['/admin/journal', 'Journal'];
        $tvLiens[] = ['/admin/utilisateurs', 'Utilisateurs'];
    }
} else {
    $tvLiens[] = ['/connexion', 'Connexion'];
    $tvLiens[] = ['/inscription', 'Inscription'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#101826">
    <title>Trans-van</title>
    <link rel="stylesheet" href="/assets/css/transvan.css"<?= $styleNonce !== '' ? ' nonce="' . htmlspecialchars((string) $styleNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
    <script src="/assets/js/transvan.js" defer<?= $styleNonce !== '' ? ' nonce="' . htmlspecialchars((string) $styleNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>></script>
</head>
<body>
<?php if ($layoutSimple) { ?>
<main class="tv-center">
    <div class="tv-narrow">
        <a class="tv-brand tv-brand-center" href="/"><?= $tvLogo ?></a>
<?php } else { ?>
<div class="tv-shell">
    <button class="tv-menu-toggle" type="button" aria-label="Ouvrir le menu" aria-controls="tv-sidebar" aria-expanded="false" id="tv-menu-toggle">
        <span></span><span></span><span></span>
    </button>
    <button class="tv-sidebar-overlay" type="button" aria-label="Fermer le menu" tabindex="-1"></button>
    <aside class="tv-sidebar" id="tv-sidebar">
        <a class="tv-brand" href="/"><?= $tvLogo ?></a>
        <nav class="tv-side-nav" aria-label="Navigation principale">
            <?php foreach ($tvLiens as [$href, $libelle]) { ?>
                <a class="tv-side-link<?= $tvActif($href) ? ' is-active' : '' ?>" href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"<?= $tvActif($href) ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($libelle, ENT_QUOTES, 'UTF-8') ?></a>
            <?php } ?>
        </nav>
        <?php if ($tvUser !== null) { ?>
        <div class="tv-side-footer">
            <form class="tv-inline-form" method="post" action="/deconnexion">
                <button class="tv-btn tv-btn-secondary" type="submit">Déconnexion</button>
            </form>
            <span class="tv-side-user">Connecté : <?= htmlspecialchars((string) ($tvUser['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <?php } ?>
    </aside>
    <div class="tv-content">
<main class="tv-container">
<?php } ?>