<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');

echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Diagnostic GPEC-RH</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{padding:2rem}.ok{color:green;font-weight:bold}.ko{color:red;font-weight:bold}.warn{color:orange;font-weight:bold}</style>
</head><body><div class="container"><h1>🔍 Diagnostic GPEC-RH</h1><hr>';

$errors = 0;
$warnings = 0;

// 1. PHP
echo '<h4>1. Environnement PHP</h4><ul>';
echo '<li>Version : '.phpversion().' '.(PHP_VERSION_ID>=80000?'<span class="ok">OK</span>':'<span class="ko">TROP VIEUX</span>').'</li>';
$exts = ['pdo','pdo_mysql','mbstring','gd','fileinfo'];
foreach($exts as $e){
    $ok = extension_loaded($e);
    echo '<li>Extension '.$e.' : '.($ok?'<span class="ok">OK</span>':'<span class="warn">Manquante</span>').'</li>';
    if(!$ok) $warnings++;
}
echo '</ul>';

// 2. BDD
echo '<h4>2. Base de données</h4><ul>';
try {
    require_once 'config/database.php';
    echo '<li>Connexion PDO : <span class="ok">OK</span></li>';
    
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo '<li>Tables détectées ('.count($tables).') : <code>'.implode(', ',$tables).'</code></li>';
    
    $required = ['utilisateurs','roles','competences','collaborateurs','postes','evaluations','plans_formation','actions_formation'];
    foreach($required as $t){
        $exists = in_array($t,$tables);
        echo '<li>Table <b>'.$t.'</b> : '.($exists?'<span class="ok">OK</span>':'<span class="ko">MANQUANTE</span>').'</li>';
        if(!$exists) $errors++;
    }
    
    // Compteurs
    echo '<li>Utilisateurs : '.($pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn()??0).'</li>';
    echo '<li>Compétences : '.($pdo->query("SELECT COUNT(*) FROM competences")->fetchColumn()??0).'</li>';
    echo '<li>Collaborateurs : '.($pdo->query("SELECT COUNT(*) FROM collaborateurs")->fetchColumn()??0).'</li>';
    echo '<li>Plans formation : '.($pdo->query("SELECT COUNT(*) FROM plans_formation")->fetchColumn()??0).'</li>';
    echo '<li>Actions formation : '.($pdo->query("SELECT COUNT(*) FROM actions_formation")->fetchColumn()??0).'</li>';
    echo '<li>Évaluations : '.($pdo->query("SELECT COUNT(*) FROM evaluations")->fetchColumn()??0).'</li>';
    
} catch(Throwable $e){
    echo '<li class="ko">ERREUR CONNEXION : '.$e->getMessage().'</li>';
    $errors++;
}
echo '</ul>';

// 3. Fichiers critiques
echo '<h4>3. Fichiers PHP critiques</h4><ul>';
$files = [
    'index.php','login.php','logout.php',
    'config/database.php','includes/functions.php','includes/auth.php',
    'views/dashboard/index.php',
    'views/formations/index.php','views/formations/show.php','views/formations/edit.php','views/formations/create.php',
    'views/competences/index.php',
    'views/collaborateurs/index.php',
];
foreach($files as $f){
    $exists = file_exists($f);
    echo '<li>'.$f.' : '.($exists?'<span class="ok">OK</span>':'<span class="ko">MANQUANT</span>').'</li>';
    if(!$exists) $errors++;
}
echo '</ul>';

// 4. Dossiers
echo '<h4>4. Dossiers & Permissions</h4><ul>';
$dirs = ['uploads','exports','assets/css','assets/js'];
foreach($dirs as $d){
    $exists = is_dir($d);
    $writable = $exists && is_writable($d);
    echo '<li>'.$d.' : '.($exists?'<span class="ok">OK</span>':'<span class="ko">MANQUANT</span>').' / Écriture : '.($writable?'<span class="ok">OK</span>':'<span class="warn">Non writable</span>').'</li>';
    if(!$exists) $errors++;
}
echo '</ul>';

// 5. Récap
echo '<hr><h4>📋 Récapitulatif</h4>';
if($errors==0 && $warnings==0){
    echo '<div class="alert alert-success"><h5>✅ TOUT EST OK ! Tu peux passer aux exports.</h5></div>';
}elseif($errors==0){
    echo '<div class="alert alert-warning"><h5>⚠️ '.$warnings.' avertissement(s) — fonctionnel mais à optimiser.</h5></div>';
}else{
    echo '<div class="alert alert-danger"><h5>❌ '.$errors.' erreur(s) critique(s) à corriger avant la démo.</h5></div>';
}

echo '<p><a href="views/dashboard/index.php" class="btn btn-primary">Aller au Tableau de bord</a></p>';
echo '</div></body></html>';