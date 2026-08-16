<?php
declare(strict_types=1);

function getAllCompetences(PDO $pdo, ?string $search, ?int $catId, int $page = 1): array
{
    $perPage = 20;
    $offset  = ($page - 1) * $perPage;

    $where  = [];
    $params = [];

    if ($search !== null && $search !== '') {
        $where[]  = "(c.nom LIKE :search OR c.description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    if ($catId !== null && $catId > 0) {
        $where[]  = "c.categorie_id = :catId";
        $params[':catId'] = $catId;
    }

    $sqlWhere = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // Requête principale
    $sql = "SELECT c.*, cat.nom AS categorie_nom 
            FROM competences c 
            LEFT JOIN categories_competences cat ON c.categorie_id = cat.id 
            {$sqlWhere}
            ORDER BY c.id DESC 
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);

    // Bind des filtres
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $data = $stmt->fetchAll();

    // Compte total
    $countSql = "SELECT COUNT(*) FROM competences c {$sqlWhere}";
    $countStmt = $pdo->prepare($countSql);
    foreach ($params as $key => $val) {
        $countStmt->bindValue($key, $val);
    }
    $countStmt->execute();
    $total = (int) $countStmt->fetchColumn();

    return [
        'data'  => $data,
        'page'  => $page,
        'pages' => max(1, (int) ceil($total / $perPage)),
        'total' => $total
    ];
}