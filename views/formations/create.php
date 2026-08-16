<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Formation.php';

if (!can('formations_crud')) {
    die("Acces refuse.");
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $errors[] = "Token de securite invalide.";
    } else {
        $data = [
            'titre' => trim($_POST['titre'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'date_debut' => $_POST['date_debut'] ?: null,
            'date_fin' => $_POST['date_fin'] ?: null,
            'budget_total' => filter_input(INPUT_POST, 'budget_total', FILTER_VALIDATE_FLOAT) ?: 0,
            'statut' => $_POST['statut'] ?? 'brouillon',
            'created_by' => $_SESSION['user_id']
        ];

        if (empty($data['titre'])) $errors[] = "Le titre est obligatoire.";
        if ($data['date_fin'] && $data['date_debut'] && $data['date_fin'] < $data['date_debut']) {
            $errors[] = "La date de fin doit etre posterieure a la date de debut.";
        }

        if (empty($errors)) {
            $id = createPlan($pdo, $data);
            auditLog($pdo, $_SESSION['user_id'], 'CREATE', 'plans_formation', $id, ['titre' => $data['titre']]);
            redirect(BASE_URL . 'views/formations/show.php?id=' . $id);
        }
    }
}

$pageTitle = "Nouveau plan de formation";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Creer un plan de formation</div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Titre *</label>
                        <input type="text" name="titre" class="form-control" required maxlength="255">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Date de debut</label>
                            <input type="date" name="date_debut" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Date de fin</label>
                            <input type="date" name="date_fin" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Budget total (EUR)</label>
                            <input type="number" name="budget_total" class="form-control" min="0" step="0.01" value="0">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="brouillon">Brouillon</option>
                            <option value="valide">Valide</option>
                            <option value="en_cours">En cours</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/formations/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Creer le plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
