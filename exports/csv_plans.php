<?php
declare(strict_types=1);
require_once '../config/database.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="plans_formation_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// BOM UTF-8 pour Excel + instruction séparateur
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
fputcsv($output, ['sep=;'], ';');

// En-têtes
fputcsv($output, ['ID', 'Titre', 'Description', 'Date debut', 'Date fin', 'Budget total (EUR)', 'Statut', 'Cree le'], ';');

// Données
$plans = $pdo->query("SELECT * FROM plans_formation ORDER BY id DESC")->fetchAll();

if (count($plans) === 0) {
    fputcsv($output, ['Aucun plan trouve dans la base de donnees'], ';');
} else {
    foreach ($plans as $p) {
        fputcsv($output, [
            (string)($p['id'] ?? ''),
            (string)($p['titre'] ?? ''),
            (string)($p['description'] ?? ''),
            (string)($p['date_debut'] ?? ''),
            (string)($p['date_fin'] ?? ''),
            (string)($p['budget_total'] ?? '0'),
            (string)($p['statut'] ?? ''),
            (string)($p['created_at'] ?? '')
        ], ';');
    }
}

fclose($output);
exit;