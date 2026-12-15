<?php
/** @var list<array<string, mixed>> $utilisateurs */
/** @var array<string, string> $roles  code => libellé */
/** @var int|null $moi  identifiant de l'administrateur connecté */
/** @var int $maj       identifiant de l'utilisateur dont le rôle vient d'être modifié (0 = aucun) */
include __DIR__ . '/../layout/haut.php';

$e = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="tv-header">
    <h1>Utilisateurs et rôles</h1>
    <a class="tv-btn tv-btn-secondary" href="/admin/journal">Voir le journal</a>
</div>

<?php if ($maj > 0) { ?>
    <div class="tv-alert tv-alert-success" role="status">Succès : le rôle a été mis à jour (action enregistrée dans le journal).</div>
<?php } ?>

<div class="tv-table-wrap">
    <table class="tv-table">
        <thead>
            <tr>
                <th scope="col">Nom</th>
                <th scope="col">E-mail</th>
                <th scope="col">Rôle actuel</th>
                <th scope="col">Nouveau rôle</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u) {
                $estMoi = $moi !== null && (int) $u['id'] === $moi; ?>
            <tr>
                <td data-label="Nom"><?= $e($u['nom']) ?><?= $estMoi ? ' <span class="tv-muted">(vous)</span>' : '' ?></td>
                <td data-label="E-mail"><?= $e($u['email']) ?></td>
                <td data-label="Rôle actuel"><span class="tv-badge"><?= $e($roles[$u['role']] ?? $u['role']) ?></span></td>
                <td data-label="Nouveau rôle">
                    <?php if ($estMoi) { ?>
                        <span class="tv-muted">Non modifiable</span>
                    <?php } else { ?>
                        <form class="tv-form tv-form-inline tv-role-form" method="post" action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role"
                              data-confirm="Modifier le rôle de « <?= $e($u['nom']) ?> » ?"
                              data-confirm-text="Le changement est enregistré dans le journal. La personne doit se reconnecter pour que son accès soit mis à jour."
                              data-confirm-label="Modifier le rôle">
                            <label class="tv-sr-only" for="role-<?= (int) $u['id'] ?>">Rôle de <?= $e($u['nom']) ?></label>
                            <select id="role-<?= (int) $u['id'] ?>" name="role">
                                <?php foreach ($roles as $code => $libelle) { ?>
                                    <option value="<?= $e($code) ?>"<?= $u['role'] === $code ? ' selected' : '' ?>><?= $e($libelle) ?></option>
                                <?php } ?>
                            </select>
                            <button class="tv-btn tv-btn-secondary tv-btn-sm" type="submit">Appliquer</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../layout/bas.php'; ?>