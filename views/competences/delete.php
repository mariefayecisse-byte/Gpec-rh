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

$stmt = $pdo->prepare("SELECT * FROM competences WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$comp = $stmt->fetch();
if (!$comp) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("DELETE FROM competences WHERE id = ?")->execute([$id]);
    header('Location: index.php'); exit;
}

$pageTitle = "Supprimer compétence";
require_once '../../includes/header.php';
?>
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold text-danger">Confirmation</div>
                <div class="card-body text-center">
                    <p class="mb-4">Supprimer cette compétence ?</p>
                    <h5 class="text-primary mb-4"><?= e((string)($comp['nom']??($comp['titre']??''))) ?></h5>
                    <form method="POST">
                        <div class="d-flex justify-content-center gap-3">
                            <a href="index.php" class="btn btn-outline-secondary">Annuler</a>
                            <button type="submit" class="btn btn-danger">Confirmer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>