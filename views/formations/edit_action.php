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

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $errors[] = "Token de securite invalide.";
    } else {
        $niveauAvant = filter_input(INPUT_POST, 'niveau_avant', FILTER_VALIDATE_INT) ?: null;
        $niveauApres = filter_input(INPUT_POST, 'niveau_apres', FILTER_VALIDATE_INT) ?: null;
        $cout = filter_input(INPUT_POST, 'cout', FILTER_VALIDATE_FLOAT) ?: 0;

        $roi = calculerROI($niveauAvant, $niveauApres, $cout);

        $data = [
            'intitule' => trim($_POST['intitule'] ?? ''),
            'type_action' => $_POST['type_action'] ?? 'presentiel',
            'cout' => $cout,
            'duree_heures' => filter_input(INPUT_POST, 'duree_heures', FILTER_VALIDATE_INT) ?: 0,
            'statut' => $_POST['statut'] ?? 'planifie',
            'date_debut' => $_POST['date_debut'] ?: null,
            'date_fin' => $_POST['date_fin'] ?: null,
            'niveau_avant' => $niveauAvant,
            'niveau_apres' => $niveauApres,
            'roi_estime' => $roi
        ];

        if (empty($data['intitule'])) $errors[] = "L intitule est obligatoire.";

        if (empty($errors)) {
            updateAction($pdo, $id, $data);
            auditLog($pdo, $_SESSION['user_id'], 'UPDATE', 'actions_formation', $id, ['intitule' => $data['intitule'], 'roi' => $roi]);
            $success = true;
            $action = getActionById($pdo, $id);
        }
    }
}

$pageTitle = "Modifier l action";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Modifier l action : <?= e($action['intitule']) ?></div>
            <div class="card-body">
                <?php if ($success): ?>
                <div class="alert alert-success">Modifications enregistrees ! <a href="<?= BASE_URL ?>views/formations/show.php?id=<?= $action['plan_id'] ?>">Retour au plan</a></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="alert alert-info mb-4">
                    <strong>Collaborateur :</strong> <?= e($action['col_prenom'] . ' ' . $action['col_nom']) ?><br>
                    <strong>Competence :</strong> <?= e($action['comp_nom'] ?? 'Non ciblee') ?>
                </div>

                <form method="POST" action="" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Intitule *</label>
                        <input type="text" name="intitule" class="form-control" value="<?= e($action['intitule']) ?>" required maxlength="255">
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Type</label>
                            <select name="type_action" class="form-select">
                                <option value="presentiel" <?= $action['type_action'] === 'presentiel' ? 'selected' : '' ?>>Presentiel</option>
                                <option value="elearning" <?= $action['type_action'] === 'elearning' ? 'selected' : '' ?>>E-learning</option>
                                <option value="coaching" <?= $action['type_action'] === 'coaching' ? 'selected' : '' ?>>Coaching</option>
                                <option value="certification" <?= $action['type_action'] === 'certification' ? 'selected' : '' ?>>Certification</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Cout (EUR)</label>
                            <input type="number" name="cout" class="form-control" min="0" step="0.01" value="<?= $action['cout'] ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Duree (heures)</label>
                            <input type="number" name="duree_heures" class="form-control" min="0" value="<?= $action['duree_heures'] ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Date debut</label>
                            <input type="date" name="date_debut" class="form-control" value="<?= e($action['date_debut'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Date fin</label>
                            <input type="date" name="date_fin" class="form-control" value="<?= e($action['date_fin'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Statut</label>
                            <select name="statut" class="form-select">
                                <option value="planifie" <?= $action['statut'] === 'planifie' ? 'selected' : '' ?>>Planifie</option>
                                <option value="en_cours" <?= $action['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                <option value="termine" <?= $action['statut'] === 'termine' ? 'selected' : '' ?>>Termine</option>
                                <option value="annule" <?= $action['statut'] === 'annule' ? 'selected' : '' ?>>Annule</option>
                            </select>
                        </div>
                    </div>

                    <div class="card bg-light mb-3">
                        <div class="card-body">
                            <h6 class="fw-bold">Evaluation de l impact (pour calcul du ROI)</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Niveau avant (1-5)</label>
                                    <input type="number" name="niveau_avant" class="form-control" min="1" max="5" value="<?= $action['niveau_avant'] ?? '' ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Niveau apres (1-5)</label>
                                    <input type="number" name="niveau_apres" class="form-control" min="1" max="5" value="<?= $action['niveau_apres'] ?? '' ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">ROI estime</label>
                                    <div class="alert alert-secondary py-2 mb-0 text-center fw-bold">
                                        <?= $action['roi_estime'] !== null ? $action['roi_estime'] . '%' : 'A calculer' ?>
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">Le ROI est calcule automatiquement : gain de competence / cout * 1000.</small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/formations/show.php?id=<?= $action['plan_id'] ?>" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
