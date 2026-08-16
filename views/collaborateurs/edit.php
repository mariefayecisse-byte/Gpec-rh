<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Collaborateur.php';

if (!can('collaborateurs_crud')) {
    die("Acces refuse.");
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) redirect(BASE_URL . 'views/collaborateurs/');

$collab = getCollaborateurById($pdo, $id);
if (!$collab) redirect(BASE_URL . 'views/collaborateurs/');

$errors = [];
$success = false;
$postes = getPostesForSelect($pdo);
$utilisateurs = getUtilisateursLibres($pdo, $id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $errors[] = "Token de securite invalide.";
    } else {
        $data = [
            'matricule' => trim($_POST['matricule'] ?? ''),
            'nom' => trim($_POST['nom'] ?? ''),
            'prenom' => trim($_POST['prenom'] ?? ''),
            'email' => filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) ?: null,
            'telephone' => trim($_POST['telephone'] ?? ''),
            'date_embauche' => $_POST['date_embauche'] ?: null,
            'date_naissance' => $_POST['date_naissance'] ?: null,
            'poste_id' => filter_input(INPUT_POST, 'poste_id', FILTER_VALIDATE_INT) ?: null,
            'utilisateur_id' => filter_input(INPUT_POST, 'utilisateur_id', FILTER_VALIDATE_INT) ?: null,
            'statut' => $_POST['statut'] ?? 'actif'
        ];

        if (empty($data['nom'])) $errors[] = "Le nom est obligatoire.";
        if (empty($data['prenom'])) $errors[] = "Le prenom est obligatoire.";

        if (empty($errors)) {
            updateCollaborateur($pdo, $id, $data);
            auditLog($pdo, $_SESSION['user_id'], 'UPDATE', 'collaborateurs', $id, ['nom' => $data['nom'], 'prenom' => $data['prenom']]);
            $success = true;
            $collab = getCollaborateurById($pdo, $id);
        }
    }
}

$pageTitle = "Modifier le collaborateur";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Modifier : <?= e($collab['prenom'] . ' ' . $collab['nom']) ?></div>
            <div class="card-body">
                <?php if ($success): ?>
                <div class="alert alert-success">Modifications enregistrees ! <a href="<?= BASE_URL ?>views/collaborateurs/">Retour a la liste</a></div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Nom *</label>
                            <input type="text" name="nom" class="form-control" value="<?= e($collab['nom']) ?>" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Prenom *</label>
                            <input type="text" name="prenom" class="form-control" value="<?= e($collab['prenom']) ?>" required maxlength="100">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Matricule</label>
                            <input type="text" name="matricule" class="form-control" value="<?= e($collab['matricule'] ?? '') ?>" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= e($collab['email'] ?? '') ?>" maxlength="255">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Telephone</label>
                            <input type="text" name="telephone" class="form-control" value="<?= e($collab['telephone'] ?? '') ?>" maxlength="20">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Statut</label>
                            <select name="statut" class="form-select">
                                <option value="actif" <?= $collab['statut'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                                <option value="conge" <?= $collab['statut'] === 'conge' ? 'selected' : '' ?>>En conge</option>
                                <option value="formation" <?= $collab['statut'] === 'formation' ? 'selected' : '' ?>>En formation</option>
                                <option value="depart" <?= $collab['statut'] === 'depart' ? 'selected' : '' ?>>Depart</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Date d embauche</label>
                            <input type="date" name="date_embauche" class="form-control" value="<?= e($collab['date_embauche'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Date de naissance</label>
                            <input type="date" name="date_naissance" class="form-control" value="<?= e($collab['date_naissance'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Poste</label>
                            <select name="poste_id" class="form-select">
                                <option value="">-- Non affecte --</option>
                                <?php foreach ($postes as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $collab['poste_id'] == $p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['titre']) ?> (<?= e($p['departement']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Compte utilisateur</label>
                            <select name="utilisateur_id" class="form-select">
                                <option value="">-- Aucun --</option>
                                <?php foreach ($utilisateurs as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= ($collab['utilisateur_id'] ?? '') == $u['id'] ? 'selected' : '' ?>>
                                    <?= e($u['prenom'] . ' ' . $u['nom']) ?> (<?= e($u['email']) ?>)
                                </option>
                                <?php endforeach; ?>
                                <?php if ($collab['utilisateur_id']): 
                                    // Affiche aussi l utilisateur actuel meme s il est lie
                                    $stmt = $pdo->prepare("SELECT id, prenom, nom, email FROM utilisateurs WHERE id = ?");
                                    $stmt->execute([$collab['utilisateur_id']]);
                                    $currentUser = $stmt->fetch();
                                    if ($currentUser && !in_array($currentUser['id'], array_column($utilisateurs, 'id'))):
                                ?>
                                <option value="<?= $currentUser['id'] ?>" selected>
                                    <?= e($currentUser['prenom'] . ' ' . $currentUser['nom']) ?> (<?= e($currentUser['email']) ?>) [actuel]
                                </option>
                                <?php endif; endif; ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
