<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Collaborateur.php';

if (!can('collaborateurs_crud')) {
    die("Acces refuse.");
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect(BASE_URL . 'views/collaborateurs/');

$collab = getCollaborateurById($pdo, $id);
if (!$collab) redirect(BASE_URL . 'views/collaborateurs/');

$csrf = $_POST['csrf_token'] ?? '';
$deleted = false;
$blocked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($csrf)) {
    if (deleteCollaborateur($pdo, $id)) {
        auditLog($pdo, $_SESSION['user_id'], 'DELETE', 'collaborateurs', $id, ['nom' => $collab['nom'], 'prenom' => $collab['prenom']]);
        $deleted = true;
    } else {
        $blocked = true;
    }
}

$pageTitle = "Supprimer le collaborateur";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold text-danger">Confirmation de suppression</div>
            <div class="card-body text-center">
                <?php if ($deleted): ?>
                <div class="alert alert-success">Collaborateur supprime avec succes.</div>
                <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-primary">Retour a la liste</a>
                <?php elseif ($blocked): ?>
                <div class="alert alert-warning">
                    <strong>Impossible de supprimer</strong><br>
                    Ce collaborateur possede des evaluations, des actions de formation ou est identifie comme successeur. Vous devez d abord supprimer ces elements.
                </div>
                <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary">Retour</a>
                <?php else: ?>
                <p class="mb-4">Voulez-vous vraiment supprimer le collaborateur suivant ?</p>
                <h4 class="text-primary mb-4"><?= e($collab['prenom'] . ' ' . $collab['nom']) ?></h4>
                <p class="text-muted"><?= e($collab['poste_titre'] ?? 'Sans poste') ?></p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
