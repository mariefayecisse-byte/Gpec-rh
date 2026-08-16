<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/* ============================================================
   PLANS DE FORMATION
   ============================================================ */

function getAllPlans(PDO $pdo, ?string $statut = null, int $page = 1, int $perPage = 20): array {
    $offset = ($page - 1) * $perPage;
    $where = [];
    $params = [];

    if ($statut) {
        $where[] = "statut = :statut";
        $params[':statut'] = $statut;
    }

    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM plans_formation $sqlWhere");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT pf.*, u.prenom as creator_prenom, u.nom as creator_nom
            FROM plans_formation pf
            LEFT JOIN utilisateurs u ON pf.created_by = u.id
            $sqlWhere
            ORDER BY pf.date_debut DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'data' => $stmt->fetchAll(),
        'total' => $total,
        'pages' => (int) ceil($total / $perPage),
        'page' => $page
    ];
}

function getPlanById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT pf.*, u.prenom as creator_prenom, u.nom as creator_nom
        FROM plans_formation pf
        LEFT JOIN utilisateurs u ON pf.created_by = u.id
        WHERE pf.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createPlan(PDO $pdo, array $data): int {
    $stmt = $pdo->prepare("
        INSERT INTO plans_formation (titre, description, date_debut, date_fin, budget_total, statut, created_by)
        VALUES (:titre, :desc, :debut, :fin, :budget, :statut, :creator)
    ");
    $stmt->execute([
        ':titre' => $data['titre'],
        ':desc' => $data['description'] ?: null,
        ':debut' => $data['date_debut'] ?: null,
        ':fin' => $data['date_fin'] ?: null,
        ':budget' => $data['budget_total'] ?: 0,
        ':statut' => $data['statut'] ?? 'brouillon',
        ':creator' => $data['created_by']
    ]);
    return (int) $pdo->lastInsertId();
}

function updatePlan(PDO $pdo, int $id, array $data): bool {
    $stmt = $pdo->prepare("
        UPDATE plans_formation
        SET titre = :titre, description = :desc, date_debut = :debut, date_fin = :fin,
            budget_total = :budget, statut = :statut
        WHERE id = :id
    ");
    return $stmt->execute([
        ':id' => $id,
        ':titre' => $data['titre'],
        ':desc' => $data['description'] ?: null,
        ':debut' => $data['date_debut'] ?: null,
        ':fin' => $data['date_fin'] ?: null,
        ':budget' => $data['budget_total'] ?: 0,
        ':statut' => $data['statut'] ?? 'brouillon'
    ]);
}

function deletePlan(PDO $pdo, int $id): bool {
    // Supprime d abord les actions liees
    $stmt = $pdo->prepare("DELETE FROM actions_formation WHERE plan_id = :id");
    $stmt->execute([':id' => $id]);

    $stmt = $pdo->prepare("DELETE FROM plans_formation WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}

/* ============================================================
   ACTIONS DE FORMATION
   ============================================================ */

function getActionsByPlan(PDO $pdo, int $planId): array {
    $stmt = $pdo->prepare("
        SELECT af.*, col.prenom as col_prenom, col.nom as col_nom,
               comp.nom as comp_nom, comp.code as comp_code
        FROM actions_formation af
        JOIN collaborateurs col ON af.collaborateur_id = col.id
        LEFT JOIN competences comp ON af.competence_cible_id = comp.id
        WHERE af.plan_id = :plan
        ORDER BY af.date_debut
    ");
    $stmt->execute([':plan' => $planId]);
    return $stmt->fetchAll();
}

function getActionById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT af.*, col.prenom as col_prenom, col.nom as col_nom,
               comp.nom as comp_nom
        FROM actions_formation af
        JOIN collaborateurs col ON af.collaborateur_id = col.id
        LEFT JOIN competences comp ON af.competence_cible_id = comp.id
        WHERE af.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function createAction(PDO $pdo, array $data): int {
    $stmt = $pdo->prepare("
        INSERT INTO actions_formation (plan_id, collaborateur_id, competence_cible_id, intitule, type_action, cout, duree_heures, statut, date_debut, date_fin, niveau_avant)
        VALUES (:plan, :collab, :comp, :intitule, :type, :cout, :duree, :statut, :debut, :fin, :avant)
    ");
    $stmt->execute([
        ':plan' => $data['plan_id'],
        ':collab' => $data['collaborateur_id'],
        ':comp' => $data['competence_cible_id'] ?: null,
        ':intitule' => $data['intitule'],
        ':type' => $data['type_action'] ?? 'presentiel',
        ':cout' => $data['cout'] ?: 0,
        ':duree' => $data['duree_heures'] ?: 0,
        ':statut' => $data['statut'] ?? 'planifie',
        ':debut' => $data['date_debut'] ?: null,
        ':fin' => $data['date_fin'] ?: null,
        ':avant' => $data['niveau_avant'] ?: null
    ]);
    return (int) $pdo->lastInsertId();
}

function updateAction(PDO $pdo, int $id, array $data): bool {
    $stmt = $pdo->prepare("
        UPDATE actions_formation
        SET intitule = :intitule, type_action = :type, cout = :cout, duree_heures = :duree,
            statut = :statut, date_debut = :debut, date_fin = :fin,
            niveau_avant = :avant, niveau_apres = :apres, roi_estime = :roi
        WHERE id = :id
    ");
    return $stmt->execute([
        ':id' => $id,
        ':intitule' => $data['intitule'],
        ':type' => $data['type_action'] ?? 'presentiel',
        ':cout' => $data['cout'] ?: 0,
        ':duree' => $data['duree_heures'] ?: 0,
        ':statut' => $data['statut'] ?? 'planifie',
        ':debut' => $data['date_debut'] ?: null,
        ':fin' => $data['date_fin'] ?: null,
        ':avant' => $data['niveau_avant'] ?: null,
        ':apres' => $data['niveau_apres'] ?: null,
        ':roi' => $data['roi_estime'] ?: null
    ]);
}

function deleteAction(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("DELETE FROM actions_formation WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}

/* ============================================================
   CALCUL ROI
   ============================================================ */

function calculerROI(?int $niveauAvant, ?int $niveauApres, float $cout): ?float {
    if ($niveauAvant === null || $niveauApres === null || $cout <= 0) {
        return null;
    }
    $gain = ($niveauApres - $niveauAvant) / 5 * 100; // Gain en % sur l echelle 1-5
    $roi = ($gain / $cout) * 1000; // Simplifie : gain pour 1000 EUR investis
    return round($roi, 2);
}

/* ============================================================
   DONNEES POUR LES SELECT
   ============================================================ */

function getCollaborateursForSelect(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT id, nom, prenom, matricule FROM collaborateurs WHERE actif = 1 ORDER BY nom, prenom
    ");
    return $stmt->fetchAll();
}

function getCompetencesForSelect(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT id, nom, code FROM competences ORDER BY nom
    ");
    return $stmt->fetchAll();
}
