<?php // bas.php ?>
</main>
<script nonce="<?= htmlspecialchars((string) ($nonce ?? ''), ENT_QUOTES, 'UTF-8') ?>">
document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var b = e.target.querySelector('button[type=submit]');
    if (b && !b.name) {
        setTimeout(function () { b.disabled = true; b.textContent = 'Envoi…'; }, 0);
    }
});
</script>
</body>
</html>
