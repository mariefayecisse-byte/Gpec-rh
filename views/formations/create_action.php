<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';

$baseUrl = defined('BASE_URL') ? BASE_URL : '/gpec-rh/';

if (empty($_SESSION['user_id'])) {
    header('Location: ' . $baseUrl . 'login.php');
    exit;
}

if (function_exists('can') && !can('formations_crud')) {
    die("Accès refusé.");
}

$planId = filter_input(INPUT_GET, 'plan_id', FILTER_VALIDATE_INT);
if (!$planId) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

$stmt = $pdo->prepare("SELECT id, titre FROM plans_formation WHERE id = ? LIMIT 1");
$stmt->execute([$planId]);
$plan = $stmt->fetch();
if (!$plan) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

$cols = $pdo->query("SHOW COLUMNS FROM actions_formation")->fetchAll(PDO::FETCH_COLUMN);

$linkCol = null;
foreach (['plan_formation_id', 'plan_id', 'id_plan_formation', 'formation_id', 'plan_formation'] as $c) {
    if (in_array($c, $cols)) {
        $linkCol = $c;
        break;
    }
}

$collaborateurs = [];
try {
    $cc = $pdo->query("SHOW COLUMNS FROM collaborateurs")->fetchAll(PDO::FETCH_COLUMN);
    $sel = in_array('prenom', $cc) ? 'prenom, nom' : 'nom';
    $collaborateurs = $pdo->query("SELECT id, {$sel} FROM collaborateurs ORDER BY nom")->fetchAll();
} catch (PDOException $e) {}

$success = '';
$error   = '';
$post    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (function_exists('verifyCsrfToken') && !verifyCsrfToken($csrf)) {
        $error = "Requête invalide (token de sécurité).";
        $post = $_POST;
    } else {
        $post = $_POST;
        $titreSaisi = trim($_POST['intitule'] ?? '');

        $fields = [];
        $values = [];
        $params = [];

        if ($linkCol) {
            $fields[] = $linkCol; $values[] = '?'; $params[] = $planId;
        }

        if (in_array('intitule', $cols)) {
            $fields[] = 'intitule'; $values[] = '?'; $params[] = $titreSaisi;
        } elseif (in_array('titre', $cols)) {
            $fields[] = 'titre'; $values[] = '?'; $params[] = $titreSaisi;
        }

        if (in_array('description', $cols)) {
            $fields[] = 'description'; $values[] = '?'; $params[] = $_POST['description'] ?? null;
        }

        if (in_array('collaborateur_id', $cols)) {
    $collabId = !empty($_POST['collaborateur_id']) ? (int)$_POST['collaborateur_id'] : 0;
    if ($collabId <= 0) {
        $error = "Le collaborateur est obligatoire.";
    } else {
        // Vérifier que le collaborateur existe vraiment
        $checkCollab = $pdo->prepare("SELECT id FROM collaborateurs WHERE id = ? LIMIT 1");
        $checkCollab->execute([$collabId]);
        if (!$checkCollab->fetch()) {
            $error = "Le collaborateur sélectionné n'existe pas.";
        } else {
            $fields[] = 'collaborateur_id'; $values[] = '?';
            $params[] = $collabId;
        }
    }
}

        if (in_array('date_debut', $cols)) {
            $fields[] = 'date_debut'; $values[] = '?'; $params[] = $_POST['date_debut'] ?: null;
        }
        if (in_array('date_fin', $cols)) {
            $fields[] = 'date_fin'; $values[] = '?'; $params[] = $_POST['date_fin'] ?: null;
        }

        if (in_array('duree_heures', $cols)) {
            $fields[] = 'duree_heures'; $values[] = '?';
            $params[] = !empty($_POST['duree_heures']) ? (int)$_POST['duree_heures'] : null;
        }

        if (in_array('cout', $cols)) {
            $fields[] = 'cout'; $values[] = '?';
            $params[] = !empty($_POST['cout']) ? (float)str_replace(',', '.', $_POST['cout']) : null;
        }

        if (in_array('roi_estime', $cols)) {
            $fields[] = 'roi_estime'; $values[] = '?';
            $params[] = !empty($_POST['roi_estime']) ? (float)str_replace(',', '.', $_POST['roi_estime']) : null;
        }

        if (in_array('statut', $cols)) {
            $fields[] = 'statut'; $values[] = '?'; $params[] = $_POST['statut'] ?? 'prévu';
        }

        if (!empty($error)) {
            // Ne rien faire, l'erreur est déjà définie
        } elseif (count($fields) === 0) {
            $error = "Aucune colonne insérable trouvée dans actions_formation.";
        } elseif ((in_array('intitule', $cols) || in_array('titre', $cols)) && $titreSaisi === '') {
            $error = "L'intitulé est obligatoire.";
        } else {
            try {
                $sql = "INSERT INTO actions_formation (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $newId = (int)$pdo->lastInsertId();

                if (function_exists('auditLog')) {
                    auditLog($pdo, $_SESSION['user_id'], 'CREATE', 'actions_formation', $newId, ['intitule' => $titreSaisi]);
                }
                $success = "Action de formation ajoutée avec succès !";
                $post = [];
            } catch (PDOException $e) {
                $error = "Erreur base de données : " . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Ajouter une action — " . $plan['titre'];
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/formations/index.php">Formations</a></li>
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/formations/show.php?id=<?= $planId ?>"><?= e($plan['titre']) ?></a></li>
            <li class="breadcrumb-item active">Nouvelle action</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">➕ Ajouter une action de formation</h4>
                    <small>Plan : <?= e($plan['titre']) ?></small>
                </div>
                <div class="card-body">

                    <?php if ($success): ?>
                        <div class="alert alert-success d-flex align-items-center">
                            <span class="me-2">✅</span> <?= e($success) ?>
                        </div>
                        <a href="<?= $baseUrl ?>views/formations/show.php?id=<?= $planId ?>" class="btn btn-primary">← Retour au plan</a>
                    <?php else: ?>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= e($error) ?></div>
                        <?php endif; ?>

                        <?php if (!$linkCol): ?>
                            <div class="alert alert-warning">
                                ⚠️ Aucune colonne de liaison trouvée.<br>
                                Colonnes détectées : <code><?= implode(', ', $cols) ?></code>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" novalidate>
                            <?php if (function_exists('generateCsrfToken')): ?>
                            <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                            <?php endif; ?>

                            <?php if (in_array('intitule', $cols) || in_array('titre', $cols)): ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Intitulé <span class="text-danger">*</span></label>
                                <input type="text" name="intitule" class="form-control" required
                                       placeholder="ex: Formation Excel avancé 2026"
                                       value="<?= e($post['intitule'] ?? '') ?>">
                            </div>
                            <?php endif; ?>

                            <?php if (in_array('description', $cols)): ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" class="form-control" rows="3"><?= e($post['description'] ?? '') ?></textarea>
                            </div>
                            <?php endif; ?>

                            <div class="row">
                                <?php if (in_array('collaborateur_id', $cols) && count($collaborateurs) > 0): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Collaborateur</label>
                                    <select name="collaborateur_id" class="form-select" required>
                                        <option value="">-- Choisir --</option>
                                        <?php foreach ($collaborateurs as $c):
                                            $nom = isset($c['prenom']) ? e($c['prenom'] . ' ' . $c['nom']) : e($c['nom']);
                                            $sel = ($post['collaborateur_id'] ?? '') == $c['id'] ? 'selected' : '';
                                        ?>
                                        <option value="<?= $c['id'] ?>" <?= $sel ?>><?= $nom ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>

                                <?php if (in_array('statut', $cols)): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Statut</label>
                                    <select name="statut" class="form-select">
                                        <?php foreach (['prévu'=>'Prévu','en_cours'=>'En cours','terminé'=>'Terminé','annulé'=>'Annulé'] as $v=>$l):
                                            $sel = ($post['statut'] ?? 'prévu') === $v ? 'selected' : '';
                                        ?>
                                        <option value="<?= $v ?>" <?= $sel ?>><?= $l ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <?php if (in_array('date_debut', $cols)): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Date de début</label>
                                    <input type="date" name="date_debut" class="form-control" value="<?= e($post['date_debut'] ?? '') ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('date_fin', $cols)): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Date de fin</label>
                                    <input type="date" name="date_fin" class="form-control" value="<?= e($post['date_fin'] ?? '') ?>">
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <?php if (in_array('duree_heures', $cols)): ?>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Durée (h)</label>
                                    <input type="number" name="duree_heures" class="form-control" min="0"
                                           placeholder="16" value="<?= e($post['duree_heures'] ?? '') ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('cout', $cols)): ?>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Coût (€)</label>
                                    <input type="text" name="cout" class="form-control"
                                           placeholder="1200,50" value="<?= e($post['cout'] ?? '') ?>">
                                </div>
                                <?php endif; ?>
                                <?php if (in_array('roi_estime', $cols)): ?>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">ROI estimé (%)</label>
                                    <input type="text" name="roi_estime" class="form-control"
                                           placeholder="15,5" value="<?= e($post['roi_estime'] ?? '') ?>">
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <a href="<?= $baseUrl ?>views/formations/show.php?id=<?= $planId ?>" class="btn btn-outline-secondary">Annuler</a>
                                <button type="submit" class="btn btn-primary">💾 Enregistrer l'action</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>