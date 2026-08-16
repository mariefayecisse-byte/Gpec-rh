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

$plan = getPlanById($pdo, $id);
if (!$plan) redirect(BASE_URL . 'views/formations/');

$csrf = $_POST['csrf_token'] ?? '';
$deleted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($csrf)) {
    deletePlan($pdo, $id);
    auditLog($pdo, $_SESSION['user_id'], 'DELETE', 'plans_formation', $id, ['titre' => $plan['titre']]);
    $deleted = true;
}

$pageTitle = "Supprimer le plan";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold text-danger">Confirmation de suppression</div>
            <div class="card-body text-center">
                <?php if ($deleted): ?>
                <div class="alert alert-success">Plan supprime avec succes.</div>
                <a href="<?= BASE_URL ?>views/formations/" class="btn btn-primary">Retour a la liste</a>
                <?php else: ?>
                <p class="mb-4">Voulez-vous vraiment supprimer ce plan ?</p>
                <h4 class="text-primary mb-3"><?= e($plan['titre']) ?></h4>
                <p class="text-muted">Les actions liees seront egalement supprimees.</p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>views/formations/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
