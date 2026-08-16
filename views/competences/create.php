<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';
require_once '../../includes/auth.php';
$baseUrl = defined('BASE_URL') ? BASE_URL : '/gpec-rh/';
if (empty($_SESSION['user_id'])) { header('Location: '.$baseUrl.'login.php'); exit; }

$cols = $pdo->query("SHOW COLUMNS FROM competences")->fetchAll(PDO::FETCH_COLUMN);
$hasNom = in_array('nom', $cols);
$hasTitre = in_array('titre', $cols);
$hasDesc = in_array('description', $cols);
$hasCat = in_array('categorie_id', $cols);
$hasNiveau = in_array('niveau_requis', $cols);
$hasActif = in_array('actif', $cols);

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = []; $vals = []; $params = [];
    if ($hasNom) { $fields[]='nom'; $vals[]='?'; $params[]=$_POST['nom']??''; }
    elseif ($hasTitre) { $fields[]='titre'; $vals[]='?'; $params[]=$_POST['nom']??''; }
    if ($hasDesc) { $fields[]='description'; $vals[]='?'; $params[]=$_POST['description']??''; }
    if ($hasCat) { $fields[]='categorie_id'; $vals[]='?'; $params[]=$_POST['categorie_id']??null; }
    if ($hasNiveau) { $fields[]='niveau_requis'; $vals[]='?'; $params[]=$_POST['niveau_requis']??1; }
    if ($hasActif) { $fields[]='actif'; $vals[]='?'; $params[]=1; }
    if (count($fields)) {
        $sql = "INSERT INTO competences (".implode(',',$fields).") VALUES (".implode(',',$vals).")";
        $pdo->prepare($sql)->execute($params);
        header('Location: index.php'); exit;
    }
}
$cats = $pdo->query("SELECT id, nom FROM categories_competences ORDER BY nom")->fetchAll();
$pageTitle = "Nouvelle compétence";
require_once '../../includes/header.php';
?>
<div class="container py-4">
    <h2 class="fw-bold mb-4">➕ Nouvelle compétence</h2>
    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST">
                <?php if ($hasNom || $hasTitre): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nom *</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <?php endif; ?>
                <?php if ($hasDesc): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <?php endif; ?>
                <?php if ($hasCat): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Catégorie</label>
                    <select name="categorie_id" class="form-select">
                        <option value="">-- Choisir --</option>
                        <?php foreach ($cats as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <?php if ($hasNiveau): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Niveau requis (1-5)</label>
                    <input type="number" name="niveau_requis" class="form-control" min="1" max="5" value="1">
                </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between">
                    <a href="index.php" class="btn btn-outline-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once '../../includes/footer.php'; ?>