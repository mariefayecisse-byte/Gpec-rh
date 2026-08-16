<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Collaborateur.php';

if (!can('collaborateurs_crud')) {
    die("Acces refuse.");
}

$errors = [];
$success = false;
$postes = getPostesForSelect($pdo);
$utilisateurs = getUtilisateursLibres($pdo);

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
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = "L email est invalide.";

        if (empty($errors)) {
            $id = createCollaborateur($pdo, $data);
            auditLog($pdo, $_SESSION['user_id'], 'CREATE', 'collaborateurs', $id, ['nom' => $data['nom'], 'prenom' => $data['prenom']]);
            $success = true;
        }
    }
}

$pageTitle = "Ajouter un collaborateur";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Nouveau collaborateur</div>
            <div class="card-body">
                <?php if ($success): ?>
                <div class="alert alert-success">Collaborateur cree avec succes ! <a href="<?= BASE_URL ?>views/collaborateurs/">Retour a la liste</a></div>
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
                            <input type="text" name="nom" class="form-control" required maxlength="100">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Prenom *</label>
                            <input type="text" name="prenom" class="form-control" required maxlength="100">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Matricule</label>
                            <input type="text" name="matricule" class="form-control" placeholder="ex: C004" maxlength="50">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" placeholder="ex: nom@entreprise.com" maxlength="255">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Telephone</label>
                            <input type="text" name="telephone" class="form-control" maxlength="20">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Statut</label>
                            <select name="statut" class="form-select">
                                <option value="actif">Actif</option>
                                <option value="conge">En conge</option>
                                <option value="formation">En formation</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Date d embauche</label>
                            <input type="date" name="date_embauche" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Date de naissance</label>
                            <input type="date" name="date_naissance" class="form-control">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Poste</label>
                            <select name="poste_id" class="form-select">
                                <option value="">-- Non affecte --</option>
                                <?php foreach ($postes as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= e($p['titre']) ?> (<?= e($p['departement']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Compte utilisateur</label>
                            <select name="utilisateur_id" class="form-select">
                                <option value="">-- Aucun --</option>
                                <?php foreach ($utilisateurs as $u): ?>
                                <option value="<?= $u['id'] ?>"><?= e($u['prenom'] . ' ' . $u['nom']) ?> (<?= e($u['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>
