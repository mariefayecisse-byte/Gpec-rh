<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Evaluation.php';

if (!can('evaluations_voir')) {
    die("Acces refuse.");
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$collabFilter = filter_input(INPUT_GET, 'collaborateur', FILTER_VALIDATE_INT) ?: null;
$compFilter = filter_input(INPUT_GET, 'competence', FILTER_VALIDATE_INT) ?: null;
$typeFilter = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';

$result = getAllEvaluations($pdo, $collabFilter, $compFilter, $typeFilter ?: null, $page);
$evaluations = $result['data'];
$totalPages = $result['pages'];
$currentPage = $result['page'];

$collaborateurs = getCollaborateursForSelect($pdo);
// Note: le filtre par competence n'est pas affiche dans cette version

$pageTitle = "Evaluations";
require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">Evaluations des Competences</h2>
    <?php if (can('evaluations_crud')): ?>
    <a href="<?= BASE_URL ?>views/evaluations/create.php" class="btn btn-primary">+ Nouvelle evaluation</a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <select name="collaborateur" class="form-select">
                    <option value="">Tous les collaborateurs</option>
                    <?php foreach ($collaborateurs as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $collabFilter == $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['prenom'] . ' ' . $c['nom']) ?> (<?= e($c['poste_titre'] ?? 'Sans poste') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">Tous les types</option>
                    <option value="auto" <?= $typeFilter === 'auto' ? 'selected' : '' ?>>Auto-evaluation</option>
                    <option value="manager" <?= $typeFilter === 'manager' ? 'selected' : '' ?>>Manager</option>
                    <option value="360" <?= $typeFilter === '360' ? 'selected' : '' ?>>360 degres</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
            </div>
            <div class="col-md-3 text-end">
                <a href="<?= BASE_URL ?>views/evaluations/" class="btn btn-outline-secondary">Reinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Date</th>
                    <th>Collaborateur</th>
                    <th>Competence</th>
                    <th>Type</th>
                    <th>Note</th>
                    <th>Evaluateur</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($evaluations)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Aucune evaluation trouvee.</td></tr>
                <?php endif; ?>
                <?php foreach ($evaluations as $row): ?>
                <tr>
                    <td><?= e($row['date_evaluation']) ?></td>
                    <td>
                        <a href="<?= BASE_URL ?>views/collaborateurs/show.php?id=<?= $row['collaborateur_id'] ?>" class="text-decoration-none fw-semibold">
                            <?= e($row['col_prenom'] . ' ' . $row['col_nom']) ?>
                        </a>
                    </td>
                    <td><?= e($row['comp_nom']) ?> (<?= e($row['comp_code']) ?>)</td>
                    <td><span class="badge bg-<?= match($row['type_evaluation']){'auto'=>'info','manager'=>'primary','360'=>'dark',default=>'secondary'} ?>"><?= e($row['type_evaluation']) ?></span></td>
                    <td>
                        <div class="progress" style="height: 22px; width: 100px;">
                            <div class="progress-bar bg-<?= $row['niveau_obtenu'] >= 4 ? 'success' : ($row['niveau_obtenu'] >= 3 ? 'warning' : 'danger') ?>" style="width: <?= $row['niveau_obtenu'] * 20 ?>%">
                                <?= $row['niveau_obtenu'] ?>/5
                            </div>
                        </div>
                    </td>
                    <td><?= e($row['eval_prenom'] . ' ' . $row['eval_nom']) ?></td>
                    <td>
                        <?php if (can('evaluations_crud')): ?>
                        <a href="<?= BASE_URL ?>views/evaluations/edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <a href="<?= BASE_URL ?>views/evaluations/delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer cette evaluation ?')">Supprimer</a>
                        <?php else: ?>
                        <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer d-flex justify-content-center">
        <nav>
            <ul class="pagination mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&collaborateur=<?= $collabFilter ?>&type=<?= e($typeFilter) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
