<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
$baseUrl = defined('BASE_URL') ? BASE_URL : '/gpec-rh/';
if (empty($_SESSION['user_id'])) { header('Location: '.$baseUrl.'login.php'); exit; }

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: index.php'); exit; }

$stmt = $pdo->prepare("SELECT c.*, cat.nom AS categorie_nom FROM competences c LEFT JOIN categories_competences cat ON c.categorie_id = cat.id WHERE c.id = ? LIMIT 1");
$stmt->execute([$id]);
$comp = $stmt->fetch();
if (!$comp) { header('Location: index.php'); exit; }

$pageTitle = "Compétence : ".($comp['nom']??($comp['titre']??''));
require_once '../../includes/header.php';
?>
<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= $baseUrl ?>views/dashboard/index.php">Tableau de bord</a></li>
            <li class="breadcrumb-item"><a href="index.php">Compétences</a></li>
            <li class="breadcrumb-item active">Détail</li>
        </ol>
    </nav>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-primary"><?= e((string)($comp['nom']??($comp['titre']??'Compétence'))) ?></h2>
        <div>
            <a href="index.php" class="btn btn-outline-secondary">← Retour</a>
            <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-primary">Modifier</a>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <?php if (!empty($comp['description'])): ?>
            <p class="mb-3"><strong>Description :</strong> <?= nl2br(e((string)$comp['description'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($comp['categorie_nom'])): ?>
            <p class="mb-3"><strong>Catégorie :</strong> <span class="badge bg-secondary"><?= e((string)$comp['categorie_nom']) ?></span></p>
            <?php endif; ?>
            <?php if (isset($comp['niveau_requis'])): ?>
            <p class="mb-3"><strong>Niveau requis :</strong> <?= (int)$comp['niveau_requis'] ?> / 5</p>
            <?php endif; ?>
            <?php if (isset($comp['actif'])): ?>
            <p class="mb-0"><strong>Statut :</strong> <?= ($comp['actif']??1) ? '<span class="badge bg-success">Actif</span>' : '<span class="badge bg-secondary">Inactif</span>' ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>