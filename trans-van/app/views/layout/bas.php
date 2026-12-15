<?php // bas.php ?>
<?php if ($layoutSimple ?? false) { ?>
    </div>
</main>
<?php } else { ?>
</main>
        <footer class="tv-footer">
            <div class="tv-footer-inner">
                <span>Trans-van — Gestion des trajets, clients et réservations</span>
                <span>Coopérative interurbaine</span>
            </div>
        </footer>
    </div>
</div>
<?php } ?>
<script<?= isset($styleNonce) && $styleNonce !== '' ? ' nonce="' . htmlspecialchars((string) $styleNonce, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
(function () {
    var toggle = document.getElementById('tv-menu-toggle');
    var sidebar = document.getElementById('tv-sidebar');
    var overlay = document.querySelector('.tv-sidebar-overlay');
    if (!toggle || !sidebar || !overlay) return;

    function fermerMenu() {
        document.body.classList.remove('tv-sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Ouvrir le menu');
    }
    function basculerMenu() {
        var ouvert = toggle.getAttribute('aria-expanded') !== 'true';
        document.body.classList.toggle('tv-sidebar-open', ouvert);
        toggle.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        toggle.setAttribute('aria-label', ouvert ? 'Fermer le menu' : 'Ouvrir le menu');
    }
    toggle.addEventListener('click', basculerMenu);
    overlay.addEventListener('click', fermerMenu);
    sidebar.querySelectorAll('a').forEach(function (lien) {
        lien.addEventListener('click', fermerMenu);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') fermerMenu();
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 860) fermerMenu();
    });
})();
</script>
</body>
</html>
