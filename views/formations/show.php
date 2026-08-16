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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

/* ─── PLAN ─── */
$stmt = $pdo->prepare("
    SELECT pf.*, u.prenom AS prenom_createur, u.nom AS nom_createur
    FROM plans_formation pf
    LEFT JOIN utilisateurs u ON pf.created_by = u.id
    WHERE pf.id = ? LIMIT 1
");
$stmt->execute([$id]);
$plan = $stmt->fetch();
if (!$plan) {
    header('Location: ' . $baseUrl . 'views/formations/');
    exit;
}

/* ─── ACTIONS ─── */
$cols = $pdo->query("SHOW COLUMNS FROM actions_formation")->fetchAll(PDO::FETCH_COLUMN);
$linkCol = null;
foreach (['plan_formation_id','plan_id','id_plan_formation','formation_id','plan_formation'] as $c) {
    if (in_array($c, $cols)) { $linkCol = $c; break; }
}

$actions = [];
if ($linkCol) {
    $stmtA = $pdo->prepare("SELECT * FROM actions_formation WHERE {$linkCol} = ? ORDER BY date_debut DESC");
    $stmtA->execute([$id]);
    $actions = $stmtA->fetchAll();
}

/* ─── CALCULS ─── */
$totalCout  = 0;
$totalDuree = 0;
$roiSum = 0; $roiCount = 0;
foreach ($actions as $a) {
    if (in_array('cout', $cols))          $totalCout  += (float)($a['cout'] ?? 0);
    if (in_array('duree_heures', $cols))  $totalDuree += (int)($a['duree_heures'] ?? 0);
    if (in_array('roi_estime', $cols) && $a['roi_estime'] !== null) {
        $roiSum += (float)$a['roi_estime']; $roiCount++;
    }
}
$roiMoyen = $roiCount > 0 ? round($roiSum / $roiCount, 2) : null;

/* ─── NOMS COLLABORATEURS (cache) ─── */
$collabNames = [];
if (in_array('collaborateur_id', $cols)) {
    try {
        $ids = array_filter(array_unique(array_map(fn($a)=>$a['collaborateur_id']??null, $actions)));
        if ($ids) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $st = $pdo->prepare("SELECT id, prenom, nom FROM collaborateurs WHERE id IN ({$placeholders})");
            $st->execute(array_values($ids));
            foreach ($st->fetchAll() as $c) {
                $collabNames[$c['id']] = trim(($c['prenom'] ?? '') . ' ' . ($c['nom'] ?? ''));
            }
        }
    } catch (PDOException $e) {}
}

$pageTitle = "Plan : " . ($plan['titre'] ?? 'Formation');
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item"><a href="index.php">Formations</a></li>
            <li class="breadcrumb-item active">Détail</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-primary"><?= e((string)($plan['titre'] ?? 'Plan de formation')) ?></h2>
        <div>
            <a href="index.php" class="btn btn-outline-secondary">← Retour</a>
            <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary">Modifier</a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body"><h4 class="text-primary"><?= count($actions) ?></h4><small class="text-muted text-uppercase">Actions</small></div>
            </div>
        </div>
        <?php if (in_array('cout', $cols)): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body"><h4 class="text-success"><?= number_format($totalCout, 0, ',', ' ') ?> €</h4><small class="text-muted text-uppercase">Coût total</small></div>
            </div>
        </div>
        <?php endif; ?>
        <?php if (in_array('duree_heures', $cols)): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body"><h4 class="text-info"><?= $totalDuree ?> h</h4><small class="text-muted text-uppercase">Durée totale</small></div>
            </div>
        </div>
        <?php endif; ?>
        <?php if (in_array('roi_estime', $cols)): ?>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body"><h4 class="text-warning"><?= $roiMoyen !== null ? $roiMoyen . '%' : 'N/A' ?></h4><small class="text-muted text-uppercase">ROI moyen</small></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row">
        <div class="col-lg-8">

            <!-- Infos -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white"><h5 class="mb-0">📋 Informations générales</h5></div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1 text-muted">Créé par</p>
                            <h5><?= e((string)(($plan['prenom_createur'] ?? '') . ' ' . ($plan['nom_createur'] ?? ''))) ?></h5>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 text-muted">Statut</p>
                            <h5><span class="badge bg-<?= match($plan['statut'] ?? 'brouillon') {
                                'valide' => 'success', 'en_cours' => 'warning', 'termine' => 'dark', default => 'secondary'
                            } ?>"><?= e((string)($plan['statut'] ?? 'Brouillon')) ?></span></h5>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="mb-1 text-muted">Budget total</p>
                            <h5><?= number_format((float)($plan['budget_total'] ?? 0), 0, ',', ' ') ?> €</h5>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-1 text-muted">Période</p>
                            <h5><?= !empty($plan['date_debut']) ? date('d/m/Y', strtotime($plan['date_debut'])) : '?' ?> → <?= !empty($plan['date_fin']) ? date('d/m/Y', strtotime($plan['date_fin'])) : '?' ?></h5>
                        </div>
                    </div>
                    <?php if (!empty($plan['description'])): ?>
                    <hr><p class="text-muted">Description</p><p><?= nl2br(e((string)$plan['description'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Fichier Excel -->
            <?php if (!empty($plan['fichier_excel'])): ?>
            <div class="card shadow-sm mb-4" style="border-left: 5px solid #217346; background: #f0fff4;">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">📎 Plan Excel 2026</h5>
                        <p class="mb-0 text-muted small"><?= e((string)$plan['fichier_excel']) ?></p>
                    </div>
                    <a href="<?= $baseUrl ?>uploads/<?= e((string)$plan['fichier_excel']) ?>" class="btn btn-success" download>📥 Télécharger</a>
                </div>
            </div>
            <?php endif; ?>

            <!-- Actions -->
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">🎓 Actions de formation</h5>
                    <a href="create_action.php?plan_id=<?= $id ?>" class="btn btn-light btn-sm">+ Ajouter</a>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <?php if (in_array('intitule', $cols) || in_array('titre', $cols)): ?><th>Intitulé</th><?php endif; ?>
                                <?php if (in_array('collaborateur_id', $cols)): ?><th>Collaborateur</th><?php endif; ?>
                                <?php if (in_array('date_debut', $cols)): ?><th>Dates</th><?php endif; ?>
                                <?php if (in_array('cout', $cols)): ?><th>Coût</th><?php endif; ?>
                                <?php if (in_array('duree_heures', $cols)): ?><th>Durée</th><?php endif; ?>
                                <?php if (in_array('statut', $cols)): ?><th>Statut</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (count($actions) > 0): ?>
                            <?php foreach ($actions as $a): ?>
                            <tr>
                                <?php if (in_array('intitule', $cols)): ?>
                                    <td><?= e((string)($a['intitule'] ?? 'N/A')) ?></td>
                                <?php elseif (in_array('titre', $cols)): ?>
                                    <td><?= e((string)($a['titre'] ?? 'N/A')) ?></td>
                                <?php endif; ?>

                                <?php if (in_array('collaborateur_id', $cols)): ?>
                                    <td>
                                        <?php
                                        $cid = $a['collaborateur_id'] ?? null;
                                        if ($cid && isset($collabNames[$cid])) {
                                            echo e($collabNames[$cid]);
                                        } elseif ($cid) {
                                            echo 'ID ' . e((string)$cid);
                                        } else {
                                            echo '<span class="text-muted">Non assigné</span>';
                                        }
                                        ?>
                                    </td>
                                <?php endif; ?>

                                <?php if (in_array('date_debut', $cols)): ?>
                                    <td>
                                        <small>
                                            <?= !empty($a['date_debut']) ? date('d/m/Y', strtotime($a['date_debut'])) : '?' ?><br>
                                            <?= !empty($a['date_fin']) ? date('d/m/Y', strtotime($a['date_fin'])) : '?' ?>
                                        </small>
                                    </td>
                                <?php endif; ?>

                                <?php if (in_array('cout', $cols)): ?>
                                    <td><?= number_format((float)($a['cout'] ?? 0), 0, ',', ' ') ?> €</td>
                                <?php endif; ?>

                                <?php if (in_array('duree_heures', $cols)): ?>
                                    <td><?= (int)($a['duree_heures'] ?? 0) ?> h</td>
                                <?php endif; ?>

                                <?php if (in_array('statut', $cols)): ?>
                                    <td><span class="badge bg-info"><?= e((string)($a['statut'] ?? '-')) ?></span></td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Aucune action enregistrée.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase mb-3">Résumé</h6>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Budget prévu</span>
                            <strong><?= number_format((float)($plan['budget_total'] ?? 0), 0, ',', ' ') ?> €</strong>
                        </li>
                        <?php if (in_array('cout', $cols)): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Coût réel</span>
                            <strong class="<?= $totalCout > ($plan['budget_total'] ?? 0) ? 'text-danger' : 'text-success' ?>">
                                <?= number_format($totalCout, 0, ',', ' ') ?> €
                            </strong>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Écart</span>
                            <strong><?= number_format((float)($plan['budget_total'] ?? 0) - $totalCout, 0, ',', ' ') ?> €</strong>
                        </li>
                        <?php endif; ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Créé le</span>
                            <strong><?= !empty($plan['created_at']) ? date('d/m/Y H:i', strtotime($plan['created_at'])) : '-' ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<!-- Dans la sidebar col-lg-4, après le résumé, ajoute : -->
<div class="card shadow-sm mb-3">
    <div class="card-body">
        <h6 class="text-muted text-uppercase mb-3">Exports</h6>
        <a href="<?= $baseUrl ?>views/formations/print.php?id=<?= $id ?>" target="_blank" class="btn btn-outline-danger w-100 mb-2">📄 Version PDF</a>
        <a href="<?= $baseUrl ?>exports/csv_plans.php" class="btn btn-outline-success w-100">📊 Export CSV plans</a>
    </div>
</div>