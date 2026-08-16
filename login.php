<?php
declare(strict_types=1);
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!$email || !verifyCsrfToken($csrf)) {
        $error = "Requete invalide.";
    } else {
        $stmt = $pdo->prepare("
            SELECT u.*, r.nom as role_nom, r.permissions_json 
            FROM utilisateurs u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.email = ? AND u.actif = 1
            LIMIT 1
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['nom']      = $user['prenom'] . ' ' . $user['nom'];
            $_SESSION['role']     = $user['role_nom'];
            $_SESSION['perms']    = json_decode($user['permissions_json'] ?? '[]', true);
            $_SESSION['last_activity'] = time();
            auditLog($pdo, $user['id'], 'LOGIN', 'utilisateurs', $user['id']);
            redirect(BASE_URL . 'views/dashboard/index.php');
        } else {
            $error = "Identifiants incorrects.";
            sleep(2);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>GPEC - Connexion</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;}.login-card{width:100%;max-width:420px;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,0.3);border:none;}</style>
</head>
<body>
<div class="card login-card">
  <div class="card-body p-5">
    <div class="text-center mb-4">
      <h2 class="fw-bold text-primary">GPEC-RH</h2>
      <p class="text-muted">Gestion des Competences</p>
    </div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="">
      <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
      <div class="mb-3">
        <label class="form-label fw-semibold">Adresse email</label>
        <input type="email" name="email" class="form-control form-control-lg" placeholder="ex: admin@rh.com" required>
      </div>
      <div class="mb-4">
        <label class="form-label fw-semibold">Mot de passe</label>
        <input type="password" name="password" class="form-control form-control-lg" placeholder="Votre mot de passe" required>
      </div>
      <button type="submit" class="btn btn-primary w-100 btn-lg">Se connecter</button>
    </form>
    <hr class="my-4">
    <div class="alert alert-info">
      <strong>Comptes de demonstration :</strong><br>
      <small>admin@rh.com / password (Administrateur)</small><br>
      <small>manager@rh.com / password (Manager)</small><br>
      <small>user@rh.com / password (Utilisateur)</small>
    </div>
  </div>
</div>
</body>
</html>
