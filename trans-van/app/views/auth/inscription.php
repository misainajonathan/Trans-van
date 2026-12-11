<?php
/** @var array<int|string, string> $erreurs  liste de messages, ou tableau par champ ['nom' => ..., 'email' => ..., 'mot_de_passe' => ...] */
/** @var string $nom */
/** @var string $email */
/** @var string|null $nonce */
$layoutSimple = true;
include __DIR__ . '/../layout/haut.php';
 
$erreurs = $erreurs ?? [];
$nom     = $nom ?? '';
$email   = $email ?? '';
$scriptNonce = $nonce ?? ($csp_nonce ?? '');
$nonceAttr   = $scriptNonce !== '' ? ' nonce="' . htmlspecialchars((string) $scriptNonce, ENT_QUOTES, 'UTF-8') . '"' : '';
 
$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
 
// Erreurs rattachées à un champ (clés nom / email / mot_de_passe) vs messages généraux (liste simple)
$champs    = ['nom', 'email', 'mot_de_passe'];
$parChamp  = array_intersect_key($erreurs, array_flip($champs));
$generales = array_values(array_diff_key($erreurs, array_flip($champs)));
 
$invalide = static fn (string $c): string => isset($parChamp[$c]) ? ' aria-invalid="true" aria-describedby="err-' . $c . '"' : '';
$erreur   = static fn (string $c): string => isset($parChamp[$c])
    ? '<span class="tv-field-error" id="err-' . $c . '">Erreur : ' . htmlspecialchars((string) $parChamp[$c], ENT_QUOTES, 'UTF-8') . '</span>'
    : '';
?>
<div class="tv-card">
    <h1>Créer un compte</h1>
 
    <?php if ($generales !== []) { ?>
        <div class="tv-alert tv-alert-error" role="alert">
            <?php if (count($generales) === 1) { ?>
                Erreur : <?= $e($generales[0]) ?>
            <?php } else { ?>
                <ul>
                    <?php foreach ($generales as $msg) { ?><li><?= $e($msg) ?></li><?php } ?>
                </ul>
            <?php } ?>
        </div>
    <?php } ?>
 
    <form class="tv-form" id="form-inscription" method="post" action="/inscription">
        <div class="tv-form-row">
            <label for="inscription-nom">Nom *</label>
            <input id="inscription-nom" type="text" name="nom" autocomplete="name" autofocus required value="<?= $e($nom) ?>"<?= $invalide('nom') ?>>
            <?= $erreur('nom') ?>
        </div>
        <div class="tv-form-row">
            <label for="inscription-email">Adresse e-mail *</label>
            <input id="inscription-email" type="email" name="email" autocomplete="email" required value="<?= $e($email) ?>"<?= $invalide('email') ?>>
            <?= $erreur('email') ?>
        </div>
        <div class="tv-form-row">
            <label for="inscription-mdp">Mot de passe *</label>
            <input id="inscription-mdp" type="password" name="mot_de_passe" autocomplete="new-password" minlength="8" required<?= $invalide('mot_de_passe') ?>>
            <?= $erreur('mot_de_passe') ?>
            <span class="tv-muted">8 caractères minimum.</span>
        </div>
        <button class="tv-btn tv-btn-block" type="submit">S’inscrire</button>
    </form>
 
    <p class="tv-muted tv-card-footer">Le compte créé a le rôle Utilisateur par défaut.</p>
    <p class="tv-card-footer">Déjà inscrit ? <a href="/connexion">Se connecter</a></p>
</div>
 
<script<?= $nonceAttr ?>>
document.getElementById('form-inscription').addEventListener('submit', function (event) {
    var btn = event.currentTarget.querySelector('button[type="submit"]');
    setTimeout(function () { btn.disabled = true; }, 0);
});
</script>
 
<?php include __DIR__ . '/../layout/bas.php'; ?>
 