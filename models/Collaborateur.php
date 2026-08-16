<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/**
 * Liste paginee des collaborateurs avec recherche
 */
function getAllCollaborateurs(PDO $pdo, ?string $search = null, ?string $statut = null, ?int $posteId = null, int $page = 1, int $perPage = 20): array {
    $offset = ($page - 1) * $perPage;
    $where = ["col.actif = 1"];
    $params = [];

    if ($search) {
        $where[] = "(col.nom LIKE :search OR col.prenom LIKE :search OR col.matricule LIKE :search OR col.email LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    if ($statut) {
        $where[] = "col.statut = :statut";
        $params[':statut'] = $statut;
    }
    if ($posteId) {
        $where[] = "col.poste_id = :poste";
        $params[':poste'] = $posteId;
    }

    $sqlWhere = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM collaborateurs col $sqlWhere");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $sql = "SELECT col.*, p.titre as poste_titre, p.departement 
            FROM collaborateurs col 
            LEFT JOIN postes p ON col.poste_id = p.id 
            $sqlWhere 
            ORDER BY col.nom, col.prenom 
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
 * Recupere un collaborateur par ID avec son poste
 */
function getCollaborateurById(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT col.*, p.titre as poste_titre, p.departement, p.description as poste_description, p.niveau_critique
        FROM collaborateurs col 
        LEFT JOIN postes p ON col.poste_id = p.id 
        WHERE col.id = :id 
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Cree un collaborateur
 */
function createCollaborateur(PDO $pdo, array $data): int {
    $stmt = $pdo->prepare("
        INSERT INTO collaborateurs (poste_id, matricule, nom, prenom, email, telephone, date_embauche, date_naissance, statut, utilisateur_id)
        VALUES (:poste, :matricule, :nom, :prenom, :email, :tel, :embauche, :naissance, :statut, :user)
    ");
    $stmt->execute([
        ':poste' => $data['poste_id'] ?: null,
        ':matricule' => $data['matricule'] ?: null,
        ':nom' => $data['nom'],
        ':prenom' => $data['prenom'],
        ':email' => $data['email'] ?: null,
        ':tel' => $data['telephone'] ?: null,
        ':embauche' => $data['date_embauche'] ?: null,
        ':naissance' => $data['date_naissance'] ?: null,
        ':statut' => $data['statut'] ?? 'actif',
        ':user' => $data['utilisateur_id'] ?: null
    ]);
    return (int) $pdo->lastInsertId();
}

/**
 * Met a jour un collaborateur
 */
function updateCollaborateur(PDO $pdo, int $id, array $data): bool {
    $stmt = $pdo->prepare("
        UPDATE collaborateurs 
        SET poste_id = :poste, matricule = :matricule, nom = :nom, prenom = :prenom,
            email = :email, telephone = :tel, date_embauche = :embauche, 
            date_naissance = :naissance, statut = :statut, utilisateur_id = :user
        WHERE id = :id
    ");
    return $stmt->execute([
        ':id' => $id,
        ':poste' => $data['poste_id'] ?: null,
        ':matricule' => $data['matricule'] ?: null,
        ':nom' => $data['nom'],
        ':prenom' => $data['prenom'],
        ':email' => $data['email'] ?: null,
        ':tel' => $data['telephone'] ?: null,
        ':embauche' => $data['date_embauche'] ?: null,
        ':naissance' => $data['date_naissance'] ?: null,
        ':statut' => $data['statut'] ?? 'actif',
        ':user' => $data['utilisateur_id'] ?: null
    ]);
}

/**
 * Supprime un collaborateur (soft delete si possible, sinon hard delete si pas d evaluations)
 */
function deleteCollaborateur(PDO $pdo, int $id): bool {
    // Verifie si utilise dans evaluations
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE collaborateur_id = :id");
    $stmt->execute([':id' => $id]);
    if ($stmt->fetchColumn() > 0) return false;

    // Verifie si utilise dans actions_formation
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM actions_formation WHERE collaborateur_id = :id");
    $stmt->execute([':id' => $id]);
    if ($stmt->fetchColumn() > 0) return false;

    // Verifie si utilise dans successions
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM successions WHERE collaborateur_potentiel_id = :id");
    $stmt->execute([':id' => $id]);
    if ($stmt->fetchColumn() > 0) return false;

    $stmt = $pdo->prepare("DELETE FROM collaborateurs WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}

/**
 * Liste des postes pour le select
 */
function getPostesForSelect(PDO $pdo): array {
    $stmt = $pdo->query("SELECT id, titre, departement FROM postes WHERE actif = 1 ORDER BY titre");
    return $stmt->fetchAll();
}

/**
 * Liste des utilisateurs non encore lies a un collaborateur
 */
function getUtilisateursLibres(PDO $pdo, ?int $excludeCollabId = null): array {
    $sql = "
        SELECT u.id, u.email, u.nom, u.prenom 
        FROM utilisateurs u 
        WHERE u.actif = 1 
        AND u.id NOT IN (SELECT utilisateur_id FROM collaborateurs WHERE utilisateur_id IS NOT NULL
    ";
    if ($excludeCollabId) {
        $sql .= " AND id != :exclude";
    }
    $sql .= ") ORDER BY u.nom, u.prenom";

    $stmt = $pdo->prepare($sql);
    if ($excludeCollabId) {
        $stmt->execute([':exclude' => $excludeCollabId]);
    } else {
        $stmt->execute();
    }
    return $stmt->fetchAll();
}

/**
 * Recupere les evaluations d un collaborateur
 */
function getEvaluationsCollaborateur(PDO $pdo, int $collabId): array {
    $stmt = $pdo->prepare("
        SELECT e.*, comp.nom as competence_nom, comp.code as competence_code, 
               u.prenom as eval_prenom, u.nom as eval_nom
        FROM evaluations e 
        JOIN competences comp ON e.competence_id = comp.id 
        JOIN utilisateurs u ON e.evaluateur_id = u.id 
        WHERE e.collaborateur_id = :id 
        ORDER BY e.date_evaluation DESC
    ");
    $stmt->execute([':id' => $collabId]);
    return $stmt->fetchAll();
}

/**
 * Recupere les competences requises vs obtenues pour un collaborateur (radar)
 */
function getCompetencesCollaborateur(PDO $pdo, int $collabId): array {
    $stmt = $pdo->prepare("
        SELECT 
            comp.id, comp.nom, comp.code, comp.critique,
            cr.niveau_requis,
            COALESCE(AVG(e.niveau_obtenu), 0) as niveau_obtenu
        FROM collaborateurs col
        JOIN postes pos ON col.poste_id = pos.id
        JOIN competences_requises cr ON pos.id = cr.poste_id
        JOIN competences comp ON cr.competence_id = comp.id
        LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
        WHERE col.id = :id
        GROUP BY comp.id, cr.niveau_requis
        ORDER BY comp.nom
    ");
    $stmt->execute([':id' => $collabId]);
    return $stmt->fetchAll();
}
