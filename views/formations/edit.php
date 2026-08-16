<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

$baseUrl = defined('BASE_URL') ? BASE_URL : '/gpec-rh/';

/* ─── AUTH ─── */
if (empty($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . 'login.php');
    exit;
}

/* ─── RÉCUPÉRATION DU PLAN ─── */
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM plans_formation WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$plan = $stmt->fetch();

if (!$plan) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

/* ─── DÉTECTION COLONNES ─── */
$cols = $pdo->query("SHOW COLUMNS FROM plans_formation")->fetchAll(PDO::FETCH_COLUMN);
$hasFichierExcel = in_array('fichier_excel', $cols);

/* ─── TRAITEMENT DU FORMULAIRE ─── */
$success = '';
$errors  = [];
$post    = $plan;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $dateDebut   = $_POST['date_debut'] ?: null;
    $dateFin     = $_POST['date_fin'] ?: null;
    $budgetTotal = filter_input(INPUT_POST, 'budget_total', FILTER_VALIDATE_FLOAT);
    $budgetTotal = $budgetTotal !== false ? $budgetTotal : 0;
    $statut      = $_POST['statut'] ?? 'brouillon';

    if ($titre === '') {
        $errors[] = "Le titre est obligatoire.";
    }
    if ($dateFin && $dateDebut && $dateFin < $dateDebut) {
        $errors[] = "La date de fin doit être postérieure à la date de début.";
    }

    // Upload fichier Excel
    $fichierExcelNom = $plan['fichier_excel'] ?? null;
    if ($hasFichierExcel && !empty($_FILES['fichier_excel']['name'])) {
        $file = $_FILES['fichier_excel'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['xlsx', 'xls', 'csv'];

        if (!in_array($ext, $allowed)) {
            $errors[] = "Format non autorisé. Utilisez : .xlsx, .xls, .csv";
        } elseif ($file['size'] > 10 * 1024 * 1024) {
            $errors[] = "Le fichier ne doit pas dépasser 10 Mo.";
        } else {
            $uploadDir = __DIR__ . '/../../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $safeName = 'plan_' . $id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $safeName)) {
                if (!empty($plan['fichier_excel']) && file_exists($uploadDir . $plan['fichier_excel'])) {
                    unlink($uploadDir . $plan['fichier_excel']);
                }
                $fichierExcelNom = $safeName;
            } else {
                $errors[] = "Erreur lors de l'upload.";
            }
        }
    }

    if (empty($errors)) {
        try {
            $sql = "UPDATE plans_formation 
                    SET titre = ?, description = ?, date_debut = ?, date_fin = ?, 
                        budget_total = ?, statut = ?";
            $params = [$titre, $description, $dateDebut, $dateFin, $budgetTotal, $statut];

            if ($hasFichierExcel && $fichierExcelNom !== null) {
                $sql .= ", fichier_excel = ?";
                $params[] = $fichierExcelNom;
            }
            $sql .= " WHERE id = ?";
            $params[] = $id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            // Recharge
            $stmt = $pdo->prepare("SELECT * FROM plans_formation WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $plan = $stmt->fetch();
            $post = $plan;
            $success = "Plan modifié avec succès !";

        } catch (PDOException $e) {
            $errors[] = "Erreur base de données : " . $e->getMessage();
        }
    } else {
        $post = array_merge($plan, $_POST);
    }
}

$pageTitle = "Modifier : " . ($plan['titre'] ?? 'Plan');
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/formations/index.php">Formations</a></li>
            <li class="breadcrumb-item active">Modifier le plan</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">✏️ Modifier le plan de formation</h4>
                </div>
                <div class="card-body">

                    <?php if ($success): ?>
                        <div class="alert alert-success">✅ <?= e($success) ?></div>
                        <a href="show.php?id=<?= $id ?>" class="btn btn-primary">← Retour au plan</a>
                    <?php else: ?>

                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Titre *</label>
                                <input type="text" name="titre" class="form-control" required
                                       value="<?= e($post['titre'] ?? '') ?>">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?= e($post['description'] ?? '') ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Date début</label>
                                    <input type="date" name="date_debut" class="form-control"
                                           value="<?= e($post['date_debut'] ?? '') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Date fin</label>
                                    <input type="date" name="date_fin" class="form-control"
                                           value="<?= e($post['date_fin'] ?? '') ?>">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Budget (€)</label>
                                    <input type="number" name="budget_total" class="form-control" min="0" step="0.01"
                                           value="<?= e($post['budget_total'] ?? '0') ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Statut</label>
                                <select name="statut" class="form-select">
                                    <?php foreach (['brouillon'=>'Brouillon','valide'=>'Validé','en_cours'=>'En cours','termine'=>'Terminé'] as $v=>$l):
                                        $sel = ($post['statut'] ?? 'brouillon') === $v ? 'selected' : '';
                                    ?>
                                    <option value="<?= $v ?>" <?= $sel ?>><?= $l ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Fichier Excel -->
                            <?php if ($hasFichierExcel): ?>
                            <div class="card bg-light mb-4">
                                <div class="card-body">
                                    <h6 class="fw-bold">📎 Plan Excel 2026</h6>
                                    <?php if (!empty($plan['fichier_excel'])): ?>
                                    <div class="alert alert-success d-flex justify-content-between align-items-center py-2">
                                        <span>Fichier actuel : <strong><?= e($plan['fichier_excel']) ?></strong></span>
                                        <a href="<?= $baseUrl ?>uploads/<?= e($plan['fichier_excel']) ?>" class="btn btn-sm btn-success" download>📥 Télécharger</a>
                                    </div>
                                    <?php else: ?>
                                    <p class="text-muted small">Aucun fichier joint.</p>
                                    <?php endif; ?>
                                    <input type="file" name="fichier_excel" class="form-control" accept=".xlsx,.xls,.csv">
                                    <small class="text-muted">Formats : .xlsx, .xls, .csv (max 10 Mo)</small>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-info mb-4">
                                ℹ️ Pour joindre un fichier Excel, ajoute la colonne <code>fichier_excel VARCHAR(255)</code> 
                                dans <code>plans_formation</code> via PhpMyAdmin.
                            </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between">
                                <a href="show.php?id=<?= $id ?>" class="btn btn-outline-secondary">Annuler</a>
                                <button type="submit" class="btn btn-primary">💾 Enregistrer</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>