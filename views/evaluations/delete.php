<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Evaluation.php';

if (!can('evaluations_crud')) {
    die("Acces refuse.");
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect(BASE_URL . 'views/evaluations/');

$eval = getEvaluationById($pdo, $id);
if (!$eval) redirect(BASE_URL . 'views/evaluations/');

$csrf = $_POST['csrf_token'] ?? '';
$deleted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrfToken($csrf)) {
    deleteEvaluation($pdo, $id);
    auditLog($pdo, $_SESSION['user_id'], 'DELETE', 'evaluations', $id, ['collaborateur' => $eval['col_nom'], 'competence' => $eval['comp_nom']]);
    $deleted = true;
}

$pageTitle = "Supprimer l evaluation";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold text-danger">Confirmation de suppression</div>
            <div class="card-body text-center">
                <?php if ($deleted): ?>
                <div class="alert alert-success">Evaluation supprimee avec succes.</div>
                <a href="<?= BASE_URL ?>views/evaluations/" class="btn btn-primary">Retour a la liste</a>
                <?php else: ?>
                <p class="mb-4">Voulez-vous vraiment supprimer cette evaluation ?</p>
                <h5 class="text-primary mb-3"><?= e($eval['col_prenom'] . ' ' . $eval['col_nom']) ?></h5>
                <p class="text-muted">Competence : <?= e($eval['comp_nom']) ?> (<?= e($eval['comp_code']) ?>)</p>
                <p class="text-muted">Note : <?= $eval['niveau_obtenu'] ?>/5 - Date : <?= e($eval['date_evaluation']) ?></p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>views/evaluations/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
