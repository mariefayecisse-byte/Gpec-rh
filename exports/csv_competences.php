<?php
declare(strict_types=1);
require_once '../config/database.php';

// Détection des colonnes de la table competences
$cols = $pdo->query("SHOW COLUMNS FROM competences")->fetchAll(PDO::FETCH_COLUMN);
$hasNom    = in_array('nom', $cols);
$hasTitre  = in_array('titre', $cols);
$hasDesc   = in_array('description', $cols);
$hasCat    = in_array('categorie_id', $cols);
$hasNiveau = in_array('niveau_requis', $cols);
$hasActif  = in_array('actif', $cols);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="competences_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// BOM UTF-8 + instruction Excel séparateur
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($output, ['sep=;'], ';');

// En-têtes dynamiques
$headers = ['ID'];
if ($hasNom || $hasTitre) $headers[] = 'Nom';
if ($hasDesc)             $headers[] = 'Description';
if ($hasCat)              $headers[] = 'Categorie';
if ($hasNiveau)           $headers[] = 'Niveau requis';
if ($hasActif)            $headers[] = 'Actif';
fputcsv($output, $headers, ';');

// Requête avec jointure catégorie si besoin
$sql = "SELECT c.*";
if ($hasCat) $sql .= ", cat.nom AS categorie_nom";
$sql .= " FROM competences c";
if ($hasCat) $sql .= " LEFT JOIN categories_competences cat ON c.categorie_id = cat.id";
$sql .= " ORDER BY c.id DESC";

$competences = $pdo->query($sql)->fetchAll();

if (count($competences) === 0) {
    fputcsv($output, ['Aucune competence trouvee dans la base de donnees'], ';');
} else {
    foreach ($competences as $c) {
        $row = [(string)($c['id'] ?? '')];
        
        if ($hasNom)       $row[] = (string)($c['nom'] ?? '');
        elseif ($hasTitre) $row[] = (string)($c['titre'] ?? '');
        
        if ($hasDesc)   $row[] = (string)($c['description'] ?? '');
        if ($hasCat)    $row[] = (string)($c['categorie_nom'] ?? '');
        if ($hasNiveau) $row[] = (string)($c['niveau_requis'] ?? '');
        if ($hasActif)  $row[] = ($c['actif'] ?? 1) ? 'Oui' : 'Non';
        
        fputcsv($output, $row, ';');
    }
}

fclose($output);
exit;