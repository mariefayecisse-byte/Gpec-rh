<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Formation.php';

if (!can('formations_crud')) {
    die("Acces refuse.");
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect(BASE_URL . 'views/formations/');

$action = getActionById($pdo, $id);
if (!$action) redirect(BASE_URL . 'views/formations/');

$planId = $action['plan_id'];

$csrf = $_POST['csrf_token'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($csrf)) {
    deleteAction($pdo, $id);
    auditLog($pdo, $_SESSION['user_id'], 'DELETE', 'actions_formation', $id, ['intitule' => $action['intitule']]);
    redirect(BASE_URL . 'views/formations/show.php?id=' . $planId);
}

$pageTitle = "Supprimer l action";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold text-danger">Confirmation de suppression</div>
            <div class="card-body text-center">
                <p class="mb-4">Voulez-vous vraiment supprimer cette action ?</p>
                <h5 class="text-primary mb-3"><?= e($action['intitule']) ?></h5>
                <p class="text-muted">Collaborateur : <?= e($action['col_prenom'] . ' ' . $action['col_nom']) ?></p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>views/formations/show.php?id=<?= $planId ?>" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
