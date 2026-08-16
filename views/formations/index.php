<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Formation.php';

if (!can('formations_voir')) {
    die("Acces refuse.");
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$statutFilter = filter_input(INPUT_GET, 'statut', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';

$result = getAllPlans($pdo, $statutFilter ?: null, $page);
$plans = $result['data'];
$totalPages = $result['pages'];
$currentPage = $result['page'];

$pageTitle = "Plans de formation";
require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">Plans de Formation</h2>
    <?php if (can('formations_crud')): ?>
    <a href="<?= BASE_URL ?>views/formations/create.php" class="btn btn-primary">+ Nouveau plan</a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <select name="statut" class="form-select" onchange="this.form.submit()">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon" <?= $statutFilter === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="valide" <?= $statutFilter === 'valide' ? 'selected' : '' ?>>Valide</option>
                    <option value="en_cours" <?= $statutFilter === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                    <option value="termine" <?= $statutFilter === 'termine' ? 'selected' : '' ?>>Termine</option>
                </select>
            </div>
            <div class="col-md-4">
                <a href="<?= BASE_URL ?>views/formations/" class="btn btn-outline-secondary">Reinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-4">
    <?php if (empty($plans)): ?>
    <div class="col-12">
        <div class="alert alert-info">Aucun plan de formation trouve.</div>
    </div>
    <?php endif; ?>
    <?php foreach ($plans as $plan): 
        $badgeClass = match($plan['statut']) {
            'valide' => 'bg-success',
            'en_cours' => 'bg-primary',
            'termine' => 'bg-dark',
            'annule' => 'bg-secondary',
            default => 'bg-warning text-dark'
        };
        $actions = getActionsByPlan($pdo, $plan['id']);
        $totalCout = array_sum(array_map(fn($a) => (float)$a['cout'], $actions));
        $nbActions = count($actions);
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100 border-start border-4 border-<?= match($plan['statut']){'valide'=>'success','en_cours'=>'primary','termine'=>'dark',default=>'warning'} ?>">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="badge <?= $badgeClass ?>"><?= e($plan['statut']) ?></span>
                <small class="text-muted"><?= e($plan['date_debut'] ?? '-') ?> - <?= e($plan['date_fin'] ?? '-') ?></small>
            </div>
            <div class="card-body">
                <h5 class="card-title fw-bold"><?= e($plan['titre']) ?></h5>
                <p class="text-muted small"><?= e($plan['description'] ?? 'Pas de description') ?></p>
                <div class="row text-center mt-3">
                    <div class="col-4">
                        <div class="fw-bold text-primary"><?= $nbActions ?></div>
                        <small class="text-muted">Actions</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-success"><?= number_format((float)$totalCout, 0, ',', ' ') ?> EUR</div>
                        <small class="text-muted">Cout reel</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-info"><?= number_format((float)$plan['budget_total'], 0, ',', ' ') ?> EUR</div>
                        <small class="text-muted">Budget</small>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
                <a href="<?= BASE_URL ?>views/formations/show.php?id=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-primary">Details</a>
                <?php if (can('formations_crud')): ?>
                <div>
                    <a href="<?= BASE_URL ?>views/formations/edit.php?id=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
                    <a href="<?= BASE_URL ?>views/formations/delete.php?id=<?= $plan['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce plan ?')">Supprimer</a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?>
<div class="d-flex justify-content-center mt-4">
    <nav>
        <ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>&statut=<?= e($statutFilter) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
</div>
<?php endif; ?>

<?php require_once '../../includes/footer.php'; ?>