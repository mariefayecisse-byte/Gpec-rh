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

/* ─── REQUÊTES SQL DIRECTES ─── */

// 1. Taux de couverture par compétence
$couverture = [];
try {
    $couverture = $pdo->query("
        SELECT 
            c.id,
            c.code,
            c.nom,
            c.niveau_requis,
            c.critique,
            COUNT(DISTINCT e.collaborateur_id) as nb_evalues,
            (SELECT COUNT(*) FROM collaborateurs) as total_collab
        FROM competences c
        LEFT JOIN evaluations e ON c.id = e.competence_id
        GROUP BY c.id, c.code, c.nom, c.niveau_requis, c.critique
        ORDER BY c.nom
    ")->fetchAll();
} catch (PDOException $e) {
    $couverture = [];
}

// Calculer le taux pour chaque compétence
foreach ($couverture as &$c) {
    $total = (int)($c['total_collab'] ?? 1);
    if ($total == 0) $total = 1;
    $c['taux_couverture'] = round(((int)$c['nb_evalues'] / $total) * 100, 1);
    $c['indice_risque'] = $c['critique'] ? round($c['niveau_requis'] * (1 / max(1, (int)$c['nb_evalues'])), 2) : 0;
}
unset($c);

// 2. Compétences critiques en risque (critique = 1 ET taux < 80%)
$critiques = array_filter($couverture, fn($c) => $c['critique'] == 1 && $c['taux_couverture'] < 80);

// 3. Écarts individuels (top 20) — UNIQUEMENT sur les évaluations EXISTANTES
$ecarts = [];
try {
    $ecarts = $pdo->query("
        SELECT 
            col.id as collaborateur_id,
            CONCAT(col.prenom, ' ', col.nom) as collaborateur,
            p.nom as poste,
            comp.nom as competence,
            comp.code as comp_code,
            comp.niveau_requis,
            comp.critique,
            e.niveau_obtenu,
            (comp.niveau_requis - e.niveau_obtenu) as ecart
        FROM evaluations e
        JOIN competences comp ON e.competence_id = comp.id
        JOIN collaborateurs col ON e.collaborateur_id = col.id
        LEFT JOIN postes p ON col.poste_id = p.id
        WHERE e.niveau_obtenu < comp.niveau_requis
        ORDER BY ecart DESC, comp.critique DESC
        LIMIT 20
    ")->fetchAll();
} catch (PDOException $e) {
    // Si postes n'existe pas, on tente sans
    try {
        $ecarts = $pdo->query("
            SELECT 
                col.id as collaborateur_id,
                CONCAT(col.prenom, ' ', col.nom) as collaborateur,
                'Non defini' as poste,
                comp.nom as competence,
                comp.code as comp_code,
                comp.niveau_requis,
                comp.critique,
                e.niveau_obtenu,
                (comp.niveau_requis - e.niveau_obtenu) as ecart
            FROM evaluations e
            JOIN competences comp ON e.competence_id = comp.id
            JOIN collaborateurs col ON e.collaborateur_id = col.id
            WHERE e.niveau_obtenu < comp.niveau_requis
            ORDER BY ecart DESC, comp.critique DESC
            LIMIT 20
        ")->fetchAll();
    } catch (PDOException $e2) {}
}

// KPIs
$totalComp = (int)$pdo->query("SELECT COUNT(*) FROM competences")->fetchColumn();
$totalCollab = (int)$pdo->query("SELECT COUNT(*) FROM collaborateurs")->fetchColumn();

// Couverture moyenne
$couvMoy = 0;
if (count($couverture) > 0) {
    $couvMoy = round(array_sum(array_map(fn($c) => $c['taux_couverture'], $couverture)) / count($couverture), 1);
}

// Nb compétences critiques en risque
$nbCritiquesRisque = count($critiques);

// Nb collaborateurs en écart (distincts)
$collabEcart = [];
foreach ($ecarts as $e) {
    $collabEcart[$e['collaborateur_id']] = true;
}
$nbCollabRisque = count($collabEcart);

$pageTitle = "Indicateurs strategiques";
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Tableau de bord des risques</h2>
        <a href="<?= $baseUrl ?>views/dashboard/" class="btn btn-outline-secondary">← Retour au tableau de bord</a>
    </div>

    <!-- KPIs -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 text-center">
                <div class="card-body">
                    <h3 class="display-5 fw-bold text-primary"><?= $couvMoy ?>%</h3>
                    <p class="text-muted mb-0 text-uppercase small fw-semibold">Couverture moyenne</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 text-center">
                <div class="card-body">
                    <h3 class="display-5 fw-bold text-danger"><?= $nbCritiquesRisque ?></h3>
                    <p class="text-muted mb-0 text-uppercase small fw-semibold">Competences critiques en risque</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100 text-center">
                <div class="card-body">
                    <h3 class="display-5 fw-bold text-warning"><?= $nbCollabRisque ?></h3>
                    <p class="text-muted mb-0 text-uppercase small fw-semibold">Collaborateurs en ecart</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Graphique taux de couverture -->
        <div class="col-md-7">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold">Taux de couverture par competence</div>
                <div class="card-body">
                    <?php if (count($couverture) > 0): ?>
                        <canvas id="chartCouverture" height="120"></canvas>
                    <?php else: ?>
                        <div class="text-muted text-center py-4">Aucune donnee disponible.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Competences critiques en risque -->
        <div class="col-md-5">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white fw-bold text-danger">Competences critiques a surveiller</div>
                <div class="card-body p-0">
                    <?php if (empty($critiques)): ?>
                    <div class="p-3 text-muted">Aucune competence critique en risque. Tout va bien !</div>
                    <?php else: ?>
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th>Competence</th><th>Couv.</th><th>Indice risque</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($critiques as $c): ?>
                            <tr class="<?= $c['taux_couverture'] < 50 ? 'table-danger' : 'table-warning' ?>">
                                <td>
                                    <?= e($c['nom']) ?> (<?= e($c['code']) ?>)
                                    <br><small class="text-muted"><?= (int)$c['nb_evalues'] ?>/<?= (int)$c['total_collab'] ?> detenteurs</small>
                                </td>
                                <td class="fw-bold"><?= $c['taux_couverture'] ?>%</td>
                                <td class="fw-bold text-danger"><?= $c['indice_risque'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Ecarts individuels -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold">Top 20 des ecarts individuels les plus importants</div>
                <div class="card-body p-0">
                    <?php if (empty($ecarts)): ?>
                    <div class="p-3 text-muted">Aucun ecart significatif detecte sur les evaluations existantes.</div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Collaborateur</th>
                                    <th>Poste</th>
                                    <th>Competence</th>
                                    <th class="text-center">Requis</th>
                                    <th class="text-center">Obtenu</th>
                                    <th class="text-center">Ecart</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ecarts as $e): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($e['collaborateur']) ?></td>
                                    <td><?= e($e['poste'] ?? 'Non defini') ?></td>
                                    <td>
                                        <?= e($e['competence']) ?>
                                        <?php if ($e['critique']): ?><span class="badge bg-danger ms-1">Critique</span><?php endif; ?>
                                    </td>
                                    <td class="text-center fw-bold"><?= (int)$e['niveau_requis'] ?></td>
                                    <td class="text-center"><?= round((float)$e['niveau_obtenu'], 1) ?></td>
                                    <td class="text-center fw-bold text-danger">+<?= (float)$e['ecart'] ?></td>
                                    <td>
                                        <a href="<?= $baseUrl ?>views/evaluations/create.php?collaborateur=<?= $e['collaborateur_id'] ?>" class="btn btn-sm btn-primary">Evaluer</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
<?php if (count($couverture) > 0): ?>
const ctx = document.getElementById('chartCouverture').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($c) => $c['code'], $couverture)) ?>,
        datasets: [{
            label: 'Taux de couverture (%)',
            data: <?= json_encode(array_map(fn($c) => (float)$c['taux_couverture'], $couverture)) ?>,
            backgroundColor: <?= json_encode(array_map(fn($c) => $c['critique'] ? ($c['taux_couverture'] < 80 ? '#dc3545' : '#28a745') : '#6c757d', $couverture)) ?>
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true, max: 100, title: { display: true, text: 'Pourcentage' } }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const idx = context.dataIndex;
                        const nom = <?= json_encode(array_map(fn($c) => $c['nom'], $couverture)) ?>[idx];
                        return nom + ': ' + context.parsed.y + '%';
                    }
                }
            }
        }
    }
});
<?php endif; ?>
</script>

<?php require_once '../../includes/footer.php'; ?>
