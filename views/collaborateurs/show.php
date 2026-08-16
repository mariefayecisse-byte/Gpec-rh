<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Collaborateur.php';

if (!can('collaborateurs_voir')) {
    die("Acces refuse.");
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect(BASE_URL . 'views/collaborateurs/');

$collab = getCollaborateurById($pdo, $id);
if (!$collab) redirect(BASE_URL . 'views/collaborateurs/');

$evaluations = getEvaluationsCollaborateur($pdo, $id);
$competences = getCompetencesCollaborateur($pdo, $id);

// Preparation des donnees pour le radar Chart.js
$labelsRadar = [];
$dataRequis = [];
$dataObtenu = [];
foreach ($competences as $c) {
    $labelsRadar[] = $c['code'];
    $dataRequis[] = (int)$c['niveau_requis'];
    $dataObtenu[] = round((float)$c['niveau_obtenu'], 1);
}

$pageTitle = "Fiche : " . $collab['prenom'] . ' ' . $collab['nom'];
require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">Fiche Collaborateur</h2>
    <div>
        <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary">Retour a la liste</a>
        <?php if (can('collaborateurs_crud')): ?>
        <a href="<?= BASE_URL ?>views/collaborateurs/edit.php?id=<?= $id ?>" class="btn btn-outline-primary">Modifier</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Infos personnelles -->
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Informations</div>
            <div class="card-body">
                <h4 class="text-primary"><?= e($collab['prenom'] . ' ' . $collab['nom']) ?></h4>
                <p class="text-muted mb-3"><?= e($collab['matricule'] ?? 'Sans matricule') ?></p>

                <table class="table table-sm table-borderless">
                    <tr><td class="text-muted">Statut</td><td>
                        <?php $badgeClass = match($collab['statut']) { 'actif' => 'bg-success', 'conge' => 'bg-warning text-dark', 'formation' => 'bg-info', 'depart' => 'bg-secondary', default => 'bg-secondary' }; ?>
                        <span class="badge <?= $badgeClass ?>"><?= e($collab['statut']) ?></span>
                    </td></tr>
                    <tr><td class="text-muted">Poste</td><td class="fw-semibold"><?= e($collab['poste_titre'] ?? 'Non affecte') ?></td></tr>
                    <tr><td class="text-muted">Departement</td><td><?= e($collab['departement'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Email</td><td><?= e($collab['email'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Telephone</td><td><?= e($collab['telephone'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Date embauche</td><td><?= e($collab['date_embauche'] ?? '-') ?></td></tr>
                    <tr><td class="text-muted">Date naissance</td><td><?= e($collab['date_naissance'] ?? '-') ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Radar des competences -->
    <div class="col-md-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Profil de competences vs cible du poste</div>
            <div class="card-body">
                <?php if (empty($competences)): ?>
                <div class="alert alert-info">Ce collaborateur n est affecte a aucun poste avec des competences requises.</div>
                <?php else: ?>
                <canvas id="radarComp" height="100"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des competences requises -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Ecart par competence</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead class="table-dark">
                        <tr><th>Competence</th><th>Niveau requis</th><th>Niveau obtenu</th><th>Ecart</th><th>Statut</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($competences as $comp): 
                            $ecart = (float)$comp['niveau_requis'] - (float)$comp['niveau_obtenu'];
                            $statut = $ecart <= 0 ? 'maitrise' : ($ecart <= 1 ? 'encours' : 'critique');
                            $badgeClass = match($statut) { 'maitrise' => 'bg-success', 'encours' => 'bg-warning text-dark', 'critique' => 'bg-danger', default => 'bg-secondary' };
                        ?>
                        <tr>
                            <td>
                                <?= e($comp['nom']) ?> (<?= e($comp['code']) ?>)
                                <?php if ($comp['critique']): ?><span class="badge bg-danger ms-1">!</span><?php endif; ?>
                            </td>
                            <td><?= $comp['niveau_requis'] ?></td>
                            <td><?= round((float)$comp['niveau_obtenu'], 1) ?></td>
                            <td class="fw-bold <?= $ecart > 0 ? 'text-danger' : 'text-success' ?>"><?= $ecart > 0 ? '+' . round($ecart, 1) : 'OK' ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= e($statut) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Historique des evaluations -->
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold d-flex justify-content-between">
                <span>Historique des evaluations</span>
                <a href="<?= BASE_URL ?>views/evaluations/create.php?collaborateur=<?= $id ?>" class="btn btn-sm btn-primary">+ Nouvelle evaluation</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($evaluations)): ?>
                <div class="p-3 text-muted">Aucune evaluation enregistree pour ce collaborateur.</div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Competence</th><th>Type</th><th>Note</th><th>Evaluateur</th><th>Commentaire</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($evaluations as $ev): ?>
                        <tr>
                            <td><?= e($ev['date_evaluation']) ?></td>
                            <td><?= e($ev['competence_nom']) ?></td>
                            <td><span class="badge bg-info"><?= e($ev['type_evaluation']) ?></span></td>
                            <td>
                                <div class="progress" style="height: 20px; width: 80px;">
                                    <div class="progress-bar bg-<?= $ev['niveau_obtenu'] >= 4 ? 'success' : ($ev['niveau_obtenu'] >= 3 ? 'warning' : 'danger') ?>" style="width: <?= $ev['niveau_obtenu'] * 20 ?>%">
                                        <?= $ev['niveau_obtenu'] ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($ev['eval_prenom'] . ' ' . $ev['eval_nom']) ?></td>
                            <td><small class="text-muted"><?= e($ev['commentaire'] ?? '-') ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($competences)): ?>
<script>
new Chart(document.getElementById('radarComp'), {
    type: 'radar',
    data: {
        labels: <?= json_encode($labelsRadar) ?>,
        datasets: [{
            label: 'Niveau actuel',
            data: <?= json_encode($dataObtenu) ?>,
            borderColor: 'rgba(54, 162, 235, 1)',
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            pointBackgroundColor: 'rgba(54, 162, 235, 1)'
        }, {
            label: 'Niveau requis',
            data: <?= json_encode($dataRequis) ?>,
            borderColor: 'rgba(255, 99, 132, 1)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            pointBackgroundColor: 'rgba(255, 99, 132, 1)'
        }]
    },
    options: {
        responsive: true,
        scales: {
            r: {
                beginAtZero: true,
                max: 5,
                ticks: { stepSize: 1 }
            }
        }
    }
});
</script>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>
