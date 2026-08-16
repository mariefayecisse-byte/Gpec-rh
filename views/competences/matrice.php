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

/* ─── DONNÉES ─── */
$competences = $pdo->query("SELECT id, nom, niveau_requis FROM competences ORDER BY id")->fetchAll();
$collaborateurs = $pdo->query("SELECT id, prenom, nom FROM collaborateurs ORDER BY nom, prenom")->fetchAll();

// Récupérer les évaluations
$evals = [];
try {
    $evals = $pdo->query("
        SELECT e.collaborateur_id, e.competence_id, e.niveau_obtenu
        FROM evaluations e
        JOIN competences c ON e.competence_id = c.id
    ")->fetchAll();
} catch (PDOException $e) {}

// Indexer par [collab_id][comp_id] = niveau_obtenu
$matrix = [];
foreach ($evals as $e) {
    $matrix[$e['collaborateur_id']][$e['competence_id']] = (int)$e['niveau_obtenu'];
}

$pageTitle = "Matrice de polyvalence";
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item"><a href="index.php">Competences</a></li>
            <li class="breadcrumb-item active">Matrice</li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Matrice de polyvalence</h2>
        <a href="index.php" class="btn btn-outline-secondary">← Retour</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 text-center align-middle" style="min-width: 800px;">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-start" style="min-width: 180px;">Collaborateur</th>
                            <?php foreach ($competences as $comp): ?>
                            <th style="min-width: 120px;">
                                <?= e($comp['nom']) ?>
                                <br><small class="fw-normal">(<?= (int)$comp['niveau_requis'] ?>)</small>
                            </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($collaborateurs) > 0): ?>
                            <?php foreach ($collaborateurs as $col): ?>
                            <tr>
                                <td class="text-start fw-semibold">
                                    <?= e($col['prenom'] . ' ' . $col['nom']) ?>
                                </td>
                                <?php foreach ($competences as $comp): 
                                    $obtenu = $matrix[$col['id']][$comp['id']] ?? null;
                                    $requis = (int)$comp['niveau_requis'];
                                    $seuil60 = ceil($requis * 0.6);

                                    if ($obtenu === null) {
                                        $classe = 'table-secondary';
                                        $texte = '—';
                                        $titre = 'Non evalue';
                                    } elseif ($obtenu >= $requis) {
                                        $classe = 'table-success';
                                        $texte = $obtenu;
                                        $titre = 'Maitrise (≥ requis)';
                                    } elseif ($obtenu >= $seuil60) {
                                        $classe = 'table-warning';
                                        $texte = $obtenu;
                                        $titre = 'En cours (≥ 60% du requis)';
                                    } else {
                                        $classe = 'table-danger';
                                        $texte = $obtenu;
                                        $titre = 'Critique (< 60% du requis)';
                                    }
                                ?>
                                <td class="<?= $classe ?>" title="<?= $titre ?> — Requis: <?= $requis ?>, Obtenu: <?= $obtenu ?? 0 ?>">
                                    <span class="fw-bold"><?= $texte ?></span>
                                </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?= count($competences) + 1 ?>" class="text-muted py-5">
                                    Aucun collaborateur trouve.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Legende -->
    <div class="mt-4 d-flex flex-wrap gap-3 justify-content-center">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success">&nbsp;</span>
            <span class="small text-muted">Maitrise (≥ requis)</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning text-dark">&nbsp;</span>
            <span class="small text-muted">En cours (≥ 60% du requis)</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-danger">&nbsp;</span>
            <span class="small text-muted">Critique (< 60% du requis)</span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-secondary">&nbsp;</span>
            <span class="small text-muted">Non evalue</span>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
