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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $errors[] = "Token de securite invalide.";
    } else {
        $typeEval = $_POST['type_evaluation'] ?? 'manager';
        $niveau = filter_input(INPUT_POST, 'niveau_obtenu', FILTER_VALIDATE_INT);
        $dateEval = $_POST['date_evaluation'] ?? '';
        $commentaire = trim($_POST['commentaire'] ?? '');

        if (!$niveau || $niveau < 1 || $niveau > 5) $errors[] = "La note doit etre entre 1 et 5.";
        if (empty($dateEval)) $errors[] = "La date est obligatoire.";

        if (empty($errors)) {
            updateEvaluation($pdo, $id, [
                'type_evaluation' => $typeEval,
                'niveau_obtenu' => $niveau,
                'date_evaluation' => $dateEval,
                'commentaire' => $commentaire
            ]);
            auditLog($pdo, $_SESSION['user_id'], 'UPDATE', 'evaluations', $id, ['note' => $niveau]);
            $success = true;
            $eval = getEvaluationById($pdo, $id);
        }
    }
}

$pageTitle = "Modifier l evaluation";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Modifier l evaluation</div>
            <div class="card-body">
                <?php if ($success): ?>
                <div class="alert alert-success">Modifications enregistrees ! <a href="<?= BASE_URL ?>views/evaluations/">Retour a la liste</a></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="alert alert-info mb-4">
                    <strong>Collaborateur :</strong> <?= e($eval['col_prenom'] . ' ' . $eval['col_nom']) ?><br>
                    <strong>Competence :</strong> <?= e($eval['comp_nom']) ?> (<?= e($eval['comp_code']) ?>)
                </div>

                <form method="POST" action="" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Type d evaluation *</label>
                            <select name="type_evaluation" class="form-select" required>
                                <option value="manager" <?= $eval['type_evaluation'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                                <option value="auto" <?= $eval['type_evaluation'] === 'auto' ? 'selected' : '' ?>>Auto-evaluation</option>
                                <option value="360" <?= $eval['type_evaluation'] === '360' ? 'selected' : '' ?>>360 degres</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Note obtenue * (1-5)</label>
                            <input type="number" name="niveau_obtenu" class="form-control text-center fw-bold" min="1" max="5" value="<?= $eval['niveau_obtenu'] ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Date *</label>
                            <input type="date" name="date_evaluation" class="form-control" value="<?= e($eval['date_evaluation']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="3"><?= e($eval['commentaire'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/evaluations/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
