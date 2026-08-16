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

/* ─── FILTRES ─── */
$search = trim($_GET['search'] ?? '');
$catId  = filter_input(INPUT_GET, 'categorie', FILTER_VALIDATE_INT) ?: null;

/* ─── REQUÊTE SQL ─── */
$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(c.nom LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($catId !== null && $catId > 0) {
    $where[] = "c.categorie_id = ?";
    $params[] = $catId;
}

$sql = "SELECT c.*, cat.nom AS categorie_nom 
        FROM competences c 
        LEFT JOIN categories_competences cat ON c.categorie_id = cat.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}

$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$competences = $stmt->fetchAll();

/* ─── CATÉGORIES POUR LE FILTRE ─── */
$categories = $pdo->query("SELECT id, nom FROM categories_competences ORDER BY nom")->fetchAll();

$pageTitle = "Référentiel de compétences";
require_once '../../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item active">Compétences</li>
        </ol>
    </nav>

       <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">📚 Référentiel de compétences</h2>
        <div>
            <a href="matrice.php" class="btn btn-outline-info me-2">🔲 Matrice</a>
            <a href="../../exports/csv_competences.php" class="btn btn-outline-success me-2">📊 Export CSV</a>
            <a href="create.php" class="btn btn-primary">+ Nouvelle compétence</a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher une compétence..."
                           value="<?= e($search) ?>">
                </div>
                <div class="col-md-4">
                    <select name="categorie" class="form-select" onchange="this.form.submit()">
                        <option value="">Toutes les catégories</option>
                        <?php foreach ($categories as $cat):
                            $sel = ($catId == $cat['id']) ? 'selected' : '';
                        ?>
                        <option value="<?= $cat['id'] ?>" <?= $sel ?>><?= e($cat['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-outline-primary">Filtrer</button>
                    <a href="index.php" class="btn btn-outline-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau -->
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Catégorie</th>
                        <th>Niveau requis</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                              <tbody>
                    <?php if (count($competences) > 0): ?>
                        <?php foreach ($competences as $c): 
                           $niv = isset($c['niveau_requis']) && $c['niveau_requis'] !== null && (int)$c['niveau_requis'] > 0
    ? min(5, max(1, (int)$c['niveau_requis']))
    : 1;
                            $isActif = isset($c['actif']) ? (int)$c['actif'] : 1;
                        ?>
                        <tr>
                            <td><?= $c['id'] ?></td>
                            <td class="fw-semibold"><?= e((string)($c['nom'] ?? ($c['titre'] ?? ''))) ?></td>
                            <td><?= e((string)($c['description'] ?? '')) ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?= e((string)($c['categorie_nom'] ?? 'Non classé')) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
    <div class="progress flex-grow-1" style="height: 22px; min-width: 90px;">
        <div class="progress-bar bg-<?= $niv >= 4 ? 'success' : ($niv >= 3 ? 'warning text-dark' : 'danger') ?>" 
             style="width: <?= $niv * 20 ?>%">
            <?= $niv ?>/5
        </div>
    </div>
</div>
                            </td>
                            <td>
                                <?php if ($isActif): ?>
                                    <span class="badge bg-success">Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="show.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary">Voir</a>
                                <a href="edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
                                <a href="delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger" 
                                   onclick="return confirm('Supprimer cette compétence ?')">Supprimer</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                Aucune compétence trouvée.<br>
                                <a href="create.php" class="btn btn-primary mt-2">Créer la première compétence</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>