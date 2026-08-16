<?php
declare(strict_types=1);
require_once '../../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) exit('ID manquant');

$stmt = $pdo->prepare("SELECT pf.*, u.prenom, u.nom FROM plans_formation pf LEFT JOIN utilisateurs u ON pf.created_by = u.id WHERE pf.id = ? LIMIT 1");
$stmt->execute([$id]);
$plan = $stmt->fetch();
if (!$plan) exit('Plan introuvable');

// Actions
$cols = $pdo->query("SHOW COLUMNS FROM actions_formation")->fetchAll(PDO::FETCH_COLUMN);
$linkCol = null;
foreach (['plan_formation_id','plan_id','id_plan_formation','formation_id'] as $c) {
    if (in_array($c, $cols)) { $linkCol = $c; break; }
}
$actions = [];
if ($linkCol) {
    $st = $pdo->prepare("SELECT * FROM actions_formation WHERE {$linkCol} = ? ORDER BY date_debut DESC");
    $st->execute([$id]);
    $actions = $st->fetchAll();
}
$totalCout = array_sum(array_map(fn($a)=>(float)($a['cout']??0), $actions));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Plan de formation - <?= htmlspecialchars((string)($plan['titre']??'')) ?></title>
<style>
body{font-family:Arial,sans-serif;margin:40px;color:#333}
.header{text-align:center;border-bottom:3px solid #667eea;padding-bottom:20px;margin-bottom:30px}
.header h1{color:#667eea;margin:0}
.header p{color:#666;margin:5px 0 0}
.section{margin-bottom:25px}
.section h2{color:#764ba2;border-bottom:1px solid #ddd;padding-bottom:8px;font-size:16px;text-transform:uppercase}
.row{display:flex;justify-content:space-between;margin-bottom:8px}
.label{color:#666;font-size:13px}
.value{font-weight:bold;font-size:14px}
table{width:100%;border-collapse:collapse;margin-top:10px;font-size:13px}
th{background:#667eea;color:#fff;padding:10px;text-align:left}
td{padding:8px 10px;border-bottom:1px solid #eee}
tr:nth-child(even){background:#f8f9fa}
.total{text-align:right;font-size:16px;font-weight:bold;color:#667eea;margin-top:15px}
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:12px;color:#fff;background:#666}
.badge.valide{background:#28a745}.badge.en_cours{background:#ffc107;color:#000}.badge.termine{background:#343a40}
.footer{margin-top:40px;text-align:center;font-size:11px;color:#999;border-top:1px solid #ddd;padding-top:15px}
@media print{
    body{margin:20px}
    .no-print{display:none}
    .header{border-bottom-color:#333!important}
}
</style>
</head>
<body>

<div class="header">
    <h1>GPEC-RH</h1>
    <p>Plan de formation — <?= date('d/m/Y') ?></p>
</div>

<div class="section">
    <h2>📋 Informations générales</h2>
    <div class="row"><span class="label">Titre</span><span class="value"><?= htmlspecialchars((string)($plan['titre']??'')) ?></span></div>
    <div class="row"><span class="label">Statut</span><span class="badge <?= htmlspecialchars((string)($plan['statut']??'')) ?>"><?= htmlspecialchars((string)($plan['statut']??'')) ?></span></div>
    <div class="row"><span class="label">Période</span><span class="value"><?= !empty($plan['date_debut'])?date('d/m/Y',strtotime($plan['date_debut'])):'?' ?> → <?= !empty($plan['date_fin'])?date('d/m/Y',strtotime($plan['date_fin'])):'?' ?></span></div>
    <div class="row"><span class="label">Budget total</span><span class="value"><?= number_format((float)($plan['budget_total']??0),0,',',' ') ?> €</span></div>
    <div class="row"><span class="label">Créé par</span><span class="value"><?= htmlspecialchars((string)(($plan['prenom']??'').' '.($plan['nom']??''))) ?></span></div>
    <?php if(!empty($plan['description'])): ?>
    <div style="margin-top:10px;font-size:13px"><strong>Description :</strong><br><?= nl2br(htmlspecialchars((string)$plan['description'])) ?></div>
    <?php endif; ?>
</div>

<div class="section">
    <h2>🎓 Actions de formation</h2>
    <table>
        <thead>
            <tr>
                <th>Intitulé</th>
                <th>Dates</th>
                <th>Coût</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($actions as $a): ?>
            <tr>
                <td><?= htmlspecialchars((string)($a['intitule']??($a['titre']??'N/A'))) ?></td>
                <td><?= !empty($a['date_debut'])?date('d/m/Y',strtotime($a['date_debut'])):'-' ?><br><?= !empty($a['date_fin'])?date('d/m/Y',strtotime($a['date_fin'])):'-' ?></td>
                <td><?= number_format((float)($a['cout']??0),0,',',' ') ?> €</td>
                <td><?= htmlspecialchars((string)($a['statut']??'-')) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if(empty($actions)): ?>
            <tr><td colspan="4" style="text-align:center;color:#999">Aucune action enregistrée</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    <div class="total">Coût total des actions : <?= number_format($totalCout,0,',',' ') ?> €</div>
</div>

<div class="footer no-print">
    <button onclick="window.print()" style="padding:10px 25px;font-size:14px;cursor:pointer;background:#667eea;color:#fff;border:none;border-radius:5px">🖨️ Imprimer / Enregistrer en PDF</button>
    <p style="margin-top:10px">Astuce : Cliquez sur le bouton puis sélectionnez "Enregistrer au format PDF"</p>
</div>

<div class="footer print-only">
    Document généré par GPEC-RH — <?= date('d/m/Y H:i') ?>
</div>

</body>
</html>