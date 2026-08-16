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

/* ─── KPIs ─── */
$nbUsers   = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$nbComp    = (int)$pdo->query("SELECT COUNT(*) FROM competences")->fetchColumn();
$nbCollab  = (int)$pdo->query("SELECT COUNT(*) FROM collaborateurs")->fetchColumn();
$nbPlans   = (int)$pdo->query("SELECT COUNT(*) FROM plans_formation")->fetchColumn();
$nbActions = (int)$pdo->query("SELECT COUNT(*) FROM actions_formation")->fetchColumn();
$nbEvals   = (int)$pdo->query("SELECT COUNT(*) FROM evaluations")->fetchColumn();

// Budget total vs Coût réel
$budgetTotal = (float)$pdo->query("SELECT COALESCE(SUM(budget_total),0) FROM plans_formation")->fetchColumn();
$coutTotal   = (float)$pdo->query("SELECT COALESCE(SUM(cout),0) FROM actions_formation")->fetchColumn();

// Plans par statut
$plansStatut = $pdo->query("SELECT statut, COUNT(*) as nb FROM plans_formation GROUP BY statut")->fetchAll();

// Compétences par catégorie
$compCat = $pdo->query("
    SELECT cat.nom, COUNT(c.id) as nb 
    FROM categories_competences cat 
    LEFT JOIN competences c ON cat.id = c.categorie_id 
    GROUP BY cat.id, cat.nom
")->fetchAll();

/* ─── DÉTECTION COLONNES evaluations ─── */
$evalCols = $pdo->query("SHOW COLUMNS FROM evaluations")->fetchAll(PDO::FETCH_COLUMN);
$hasNote = in_array('note', $evalCols);
$hasScore = in_array('score', $evalCols);
$hasNiveau = in_array('niveau', $evalCols);
$hasNiveauObtenu = in_array('niveau_obtenu', $evalCols); // ← AJOUTE CECI
$hasCompetenceId = in_array('competence_id', $evalCols);
$hasCollaborateurId = in_array('collaborateur_id', $evalCols);

// Évaluations : moyenne par compétence
$evalMoy = [];
$evalError = '';

if (($hasNote || $hasScore || $hasNiveau || $hasNiveauObtenu) && $hasCompetenceId) {
    $noteCol = $hasNote ? 'e.note' : ($hasScore ? 'e.score' : ($hasNiveau ? 'e.niveau' : 'e.niveau_obtenu'));
    try {
        $evalMoy = $pdo->query("
            SELECT comp.nom, AVG({$noteCol}) as moyenne, COUNT(*) as nb
            FROM evaluations e
            JOIN competences comp ON e.competence_id = comp.id
            GROUP BY e.competence_id, comp.nom
            HAVING moyenne IS NOT NULL
        ")->fetchAll();
    } catch (PDOException $e) {
        $evalError = $e->getMessage();
        $evalMoy = [];
    }
}

// Plan B : si vide, graphique par type d'évaluation
$evalByType = [];
if (count($evalMoy) === 0) {
    try {
        $evalByType = $pdo->query("
            SELECT type_evaluation as nom, COUNT(*) as nb 
            FROM evaluations 
            GROUP BY type_evaluation
        ")->fetchAll();
    } catch (PDOException $e) {}
}

// Taux de couverture
$couverture = ['nb_evalues' => 0, 'nb_total' => max($nbCollab, 1)];
if ($hasCollaborateurId) {
    try {
        $couverture = $pdo->query("
            SELECT 
                COUNT(DISTINCT collaborateur_id) as nb_evalues,
                (SELECT COUNT(*) FROM collaborateurs) as nb_total
            FROM evaluations
        ")->fetch();
    } catch (PDOException $e) {}
}
$tauxCouverture = $couverture['nb_total'] > 0 
    ? round(($couverture['nb_evalues'] / $couverture['nb_total']) * 100, 1) 
    : 0;

$pageTitle = "Tableau de bord";
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">📊 Tableau de bord GPEC-RH</h2>
        <span class="text-muted">Bienvenue, <?= e((string)($_SESSION['nom'] ?? 'Utilisateur')) ?></span>
    </div>

    <!-- KPIs -->
    <div class="row g-4 mb-4">
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-primary mb-1"><?= $nbCollab ?></h3>
                    <small class="text-muted text-uppercase">Collaborateurs</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-success mb-1"><?= $nbComp ?></h3>
                    <small class="text-muted text-uppercase">Compétences</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-info mb-1"><?= $nbPlans ?></h3>
                    <small class="text-muted text-uppercase">Plans formation</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-warning mb-1"><?= $nbActions ?></h3>
                    <small class="text-muted text-uppercase">Actions</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-danger mb-1"><?= $nbEvals ?></h3>
                    <small class="text-muted text-uppercase">Évaluations</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card border-0 shadow-sm text-center h-100">
                <div class="card-body">
                    <h3 class="text-secondary mb-1"><?= $tauxCouverture ?>%</h3>
                    <small class="text-muted text-uppercase">Couverture</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Budget vs Réel -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">💰 Budget prévu vs Coût réel</div>
                <div class="card-body">
                    <div class="d-flex justify-content-around text-center">
                        <div>
                            <h4 class="text-primary"><?= number_format($budgetTotal, 0, ',', ' ') ?> €</h4>
                            <small class="text-muted">Budget total prévu</small>
                        </div>
                        <div>
                            <h4 class="text-danger"><?= number_format($coutTotal, 0, ',', ' ') ?> €</h4>
                            <small class="text-muted">Coût réel des actions</small>
                        </div>
                        <div>
                            <h4 class="<?= $coutTotal > $budgetTotal ? 'text-danger' : 'text-success' ?>">
                                <?= number_format($budgetTotal - $coutTotal, 0, ',', ' ') ?> €
                            </h4>
                            <small class="text-muted">Écart</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">📈 Taux de couverture des évaluations</div>
                <div class="card-body">
                    <div class="progress" style="height: 30px;">
                        <div class="progress-bar bg-success" style="width: <?= $tauxCouverture ?>%">
                            <?= $tauxCouverture ?>%
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">
                        <?= $couverture['nb_evalues'] ?> collaborateurs évalués sur <?= $couverture['nb_total'] ?> au total
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphiques -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">🎯 Plans de formation par statut</div>
                <div class="card-body">
                    <canvas id="chartPlans"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">📚 Compétences par catégorie</div>
                <div class="card-body">
                    <canvas id="chartComp"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-4">
    <div class="card shadow-sm h-100">
        <div class="card-header bg-white fw-bold">⭐ Évaluations</div>
        <div class="card-body">
            <?php if (count($evalMoy) > 0): ?>
                <canvas id="chartEval"></canvas>
            <?php elseif (count($evalByType) > 0): ?>
                <canvas id="chartEvalType"></canvas>
                <small class="text-muted d-block text-center mt-2">Nombre d'évaluations par type</small>
            <?php else: ?>
                <div class="text-center text-muted py-4">
                    <p>Aucune donnée d'évaluation disponible.</p>
                    <?php if ($evalError): ?>
                        <small class="text-danger"><?= e($evalError) ?></small>
                    <?php else: ?>
                        <small>Colonnes : <code><?= implode(', ', $evalCols) ?></code></small>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
    </div>

    <!-- Accès rapide -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">🚀 Accès rapide</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <a href="<?= $baseUrl ?>views/formations/" class="btn btn-outline-primary w-100">📋 Formations</a>
                </div>
                <div class="col-md-3">
                    <a href="<?= $baseUrl ?>views/competences/" class="btn btn-outline-success w-100">📚 Compétences</a>
                </div>
                <div class="col-md-3">
                    <a href="<?= $baseUrl ?>views/collaborateurs/" class="btn btn-outline-info w-100">👥 Collaborateurs</a>
                </div>
                <div class="col-md-3">
                    <a href="<?= $baseUrl ?>views/evaluations/" class="btn btn-outline-warning w-100">📝 Évaluations</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const plansStatut = <?= json_encode($plansStatut) ?>;
const compCat = <?= json_encode($compCat) ?>;
const evalMoy = <?= json_encode($evalMoy) ?>;

// 1. Plans par statut (Doughnut)
new Chart(document.getElementById('chartPlans'), {
    type: 'doughnut',
    data: {
        labels: plansStatut.map(p => p.statut),
        datasets: [{
            data: plansStatut.map(p => p.nb),
            backgroundColor: ['#ffc107', '#28a745', '#0d6efd', '#6c757d']
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

// 2. Compétences par catégorie (Bar)
new Chart(document.getElementById('chartComp'), {
    type: 'bar',
    data: {
        labels: compCat.map(c => c.nom),
        datasets: [{
            label: 'Nombre de compétences',
            data: compCat.map(c => c.nb),
            backgroundColor: '#667eea'
        }]
    },
    options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});

// 3. Évaluations (Bar)
if (evalMoy.length > 0) {
    new Chart(document.getElementById('chartEval'), {
        type: 'bar',
        data: {
            labels: evalMoy.map(e => e.nom),
            datasets: [{
                label: 'Note moyenne',
                data: evalMoy.map(e => parseFloat(e.moyenne).toFixed(2)),
                backgroundColor: '#764ba2'
            }]
        },
        options: { 
            responsive: true, 
            scales: { y: { beginAtZero: true, max: 5 } },
            plugins: { legend: { display: false } }
        }
    });
}

// 3b. Évaluations par type (Plan B)
const evalByType = <?= json_encode($evalByType) ?>;
if (evalByType.length > 0 && document.getElementById('chartEvalType')) {
    new Chart(document.getElementById('chartEvalType'), {
        type: 'doughnut',
        data: {
            labels: evalByType.map(e => e.nom),
            datasets: [{
                data: evalByType.map(e => e.nb),
                backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe']
            }]
        },
        options: { 
            responsive: true, 
            plugins: { legend: { position: 'bottom' } } 
        }
    });
}
</script>

<?php require_once '../../includes/footer.php'; ?>