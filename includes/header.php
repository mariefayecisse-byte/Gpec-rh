<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>GPEC-RH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/custom.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>views/dashboard/">GPEC-RH</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/dashboard/">Tableau de bord</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/dashboard/risques.php">Risques</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/competences/">Competences</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/collaborateurs/">Collaborateurs</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/evaluations/">Evaluations</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>views/formations/">Formations</a></li>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item"><span class="navbar-text text-light me-3"><?= e($_SESSION['nom'] ?? 'Invite') ?> (<?= e($_SESSION['role'] ?? '') ?>)</span></li>
        <a href="<?= defined('BASE_URL') ? BASE_URL : '/gpec-rh/' ?>logout.php">Déconnexion</a>
      </ul>
    </div>
  </div>
</nav>
<div class="container-fluid py-4">
