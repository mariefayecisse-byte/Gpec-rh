<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/**
 * Liste paginee des evaluations avec filtres
 */
function getAllEvaluations(PDO $pdo, ?int $collaborateurId = null, ?int $competenceId = null, ?string $type = null, int $page = 1, int $perPage = 20): array {
    $offset = ($page - 1) * $perPage;
    $where = [];
    $params = [];

    if ($collaborateurId) {
        $where[] = "e.collaborateur_id = :collab";
        $params[':collab'] = $collaborateurId;
    }
    if ($competenceId) {
        $where[] = "e.competence_id = :comp";
        $params[':comp'] = $competenceId;
    }
    if ($type) {
        $where[] = "e.type_evaluation = :type";
        $params[':type'] = $type;
    }

    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM evaluations e $sqlWhere");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT e.*, 
                   col.prenom as col_prenom, col.nom as col_nom,
                   comp.nom as comp_nom, comp.code as comp_code,
                   u.prenom as eval_prenom, u.nom as eval_nom
            FROM evaluations e 
            JOIN collaborateurs col ON e.collaborateur_id = col.id 
            JOIN competences comp ON e.competence_id = comp.id 
            JOIN utilisateurs u ON e.evaluateur_id = u.id 
            $sqlWhere 
            ORDER BY e.date_evaluation DESC 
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

/**
 * Recupere une evaluation par ID
 */
function getEvaluationById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT e.*, col.prenom as col_prenom, col.nom as col_nom, col.poste_id,
               comp.nom as comp_nom, comp.code as comp_code
        FROM evaluations e 
        JOIN collaborateurs col ON e.collaborateur_id = col.id 
        JOIN competences comp ON e.competence_id = comp.id 
        WHERE e.id = :id 
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Cree une evaluation
 */
function createEvaluation(PDO $pdo, array $data): int {
    $stmt = $pdo->prepare("
        INSERT INTO evaluations (collaborateur_id, competence_id, evaluateur_id, type_evaluation, niveau_obtenu, date_evaluation, commentaire)
        VALUES (:collab, :comp, :eval, :type, :niveau, :date, :comment)
    ");
    $stmt->execute([
        ':collab' => $data['collaborateur_id'],
        ':comp' => $data['competence_id'],
        ':eval' => $data['evaluateur_id'],
        ':type' => $data['type_evaluation'],
        ':niveau' => $data['niveau_obtenu'],
        ':date' => $data['date_evaluation'],
        ':comment' => $data['commentaire'] ?: null
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Met a jour une evaluation
 */
function updateEvaluation(PDO $pdo, int $id, array $data): bool {
    $stmt = $pdo->prepare("
        UPDATE evaluations 
        SET type_evaluation = :type, niveau_obtenu = :niveau, date_evaluation = :date, commentaire = :comment
        WHERE id = :id
    ");
    return $stmt->execute([
        ':id' => $id,
        ':type' => $data['type_evaluation'],
        ':niveau' => $data['niveau_obtenu'],
        ':date' => $data['date_evaluation'],
        ':comment' => $data['commentaire'] ?: null
    ]);
}

/**
 * Supprime une evaluation
 */
function deleteEvaluation(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("DELETE FROM evaluations WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}

/**
 * Liste des collaborateurs pour le select
 */
function getCollaborateursForSelect(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT col.id, col.nom, col.prenom, col.matricule, p.titre as poste_titre
        FROM collaborateurs col
        LEFT JOIN postes p ON col.poste_id = p.id
        WHERE col.actif = 1
        ORDER BY col.nom, col.prenom
    ");
    return $stmt->fetchAll();
}

/**
 * Recupere les competences requises pour le poste d un collaborateur
 */
function getCompetencesRequisesByCollaborateur(PDO $pdo, int $collabId): array {
    $stmt = $pdo->prepare("
        SELECT comp.id, comp.nom, comp.code, comp.critique, cr.niveau_requis
        FROM collaborateurs col
        JOIN postes pos ON col.poste_id = pos.id
        JOIN competences_requises cr ON pos.id = cr.poste_id
        JOIN competences comp ON cr.competence_id = comp.id
        WHERE col.id = :id
        ORDER BY comp.nom
    ");
    $stmt->execute([':id' => $collabId]);
    return $stmt->fetchAll();
}

/**
 * Recupere le niveau requis pour une competence sur un poste
 */
function getNiveauRequis(PDO $pdo, int $collabId, int $competenceId): ?int {
    $stmt = $pdo->prepare("
        SELECT cr.niveau_requis
        FROM collaborateurs col
        JOIN postes pos ON col.poste_id = pos.id
        JOIN competences_requises cr ON pos.id = cr.poste_id
        WHERE col.id = :collab AND cr.competence_id = :comp
        LIMIT 1
    ");
    $stmt->execute([':collab' => $collabId, ':comp' => $competenceId]);
    $row = $stmt->fetch();
    return $row ? (int) $row['niveau_requis'] : null;
}
