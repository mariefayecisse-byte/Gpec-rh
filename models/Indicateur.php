<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

/**
 * Taux de couverture par competence
 * Pour chaque competence : combien de collaborateurs la maitrisent au niveau requis
 */
function getTauxCouverture(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT 
            comp.id,
            comp.code,
            comp.nom,
            comp.critique,
            COUNT(DISTINCT col.id) as total_concernes,
            COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) as detenteurs,
            ROUND(
                COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) 
                / COUNT(DISTINCT col.id) * 100, 
                1
            ) as taux_couverture
        FROM competences comp
        JOIN competences_requises cr ON comp.id = cr.competence_id
        JOIN postes pos ON cr.poste_id = pos.id
        JOIN collaborateurs col ON pos.id = col.poste_id AND col.actif = 1
        LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
        GROUP BY comp.id, comp.nom, comp.code, comp.critique
        ORDER BY taux_couverture ASC, comp.critique DESC
    ");
    return $stmt->fetchAll();
}

/**
 * Competences critiques sous-dimensionnees (taux < 80% ou 0 detenteur)
 */
function getCompetencesCritiques(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT 
            comp.id,
            comp.code,
            comp.nom,
            comp.critique,
            COUNT(DISTINCT col.id) as total_concernes,
            COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) as detenteurs,
            ROUND(
                COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) 
                / COUNT(DISTINCT col.id) * 100, 
                1
            ) as taux_couverture,
            MAX(pos.niveau_critique) as niveau_critique_poste,
            ROUND(
                MAX(pos.niveau_critique) * (1 / GREATEST(COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END), 1)), 
                2
            ) as indice_risque
        FROM competences comp
        JOIN competences_requises cr ON comp.id = cr.competence_id
        JOIN postes pos ON cr.poste_id = pos.id
        JOIN collaborateurs col ON pos.id = col.poste_id AND col.actif = 1
        LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
        WHERE comp.critique = 1
        GROUP BY comp.id, comp.nom, comp.code, comp.critique
        HAVING taux_couverture < 80 OR detenteurs = 0
        ORDER BY indice_risque DESC
    ");
    return $stmt->fetchAll();
}

/**
 * Top 10 des ecarts individuels les plus importants
 */
function getEcartsIndividuels(PDO $pdo): array {
    $stmt = $pdo->query("
        SELECT 
            col.id as collaborateur_id,
            CONCAT(col.prenom, ' ', col.nom) as collaborateur,
            pos.titre as poste,
            comp.nom as competence,
            comp.critique,
            cr.niveau_requis,
            COALESCE(AVG(e.niveau_obtenu), 0) as niveau_obtenu,
            ROUND(cr.niveau_requis - COALESCE(AVG(e.niveau_obtenu), 0), 1) as ecart
        FROM collaborateurs col
        JOIN postes pos ON col.poste_id = pos.id
        JOIN competences_requises cr ON pos.id = cr.poste_id
        JOIN competences comp ON cr.competence_id = comp.id
        LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
        WHERE col.actif = 1
        GROUP BY col.id, comp.id, cr.niveau_requis
        HAVING ecart > 0
        ORDER BY ecart DESC, comp.critique DESC
        LIMIT 20
    ");
    return $stmt->fetchAll();
}

/**
 * KPIs globaux pour le tableau de bord
 */
function getKPIs(PDO $pdo): array {
    // Taux de couverture global (moyenne des taux par competence)
    $stmt = $pdo->query("
        SELECT AVG(taux) as couverture_moyenne FROM (
            SELECT 
                ROUND(
                    COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) 
                    / COUNT(DISTINCT col.id) * 100, 
                    1
                ) as taux
            FROM competences comp
            JOIN competences_requises cr ON comp.id = cr.competence_id
            JOIN postes pos ON cr.poste_id = pos.id
            JOIN collaborateurs col ON pos.id = col.poste_id AND col.actif = 1
            LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
            GROUP BY comp.id
        ) as taux_par_comp
    ");
    $couvertureMoyenne = round((float)($stmt->fetchColumn() ?? 0), 1);

    // Nombre de competences critiques en risque
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM (
            SELECT comp.id
            FROM competences comp
            JOIN competences_requises cr ON comp.id = cr.competence_id
            JOIN postes pos ON cr.poste_id = pos.id
            JOIN collaborateurs col ON pos.id = col.poste_id AND col.actif = 1
            LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
            WHERE comp.critique = 1
            GROUP BY comp.id
            HAVING ROUND(COUNT(DISTINCT CASE WHEN e.niveau_obtenu >= cr.niveau_requis THEN col.id END) / COUNT(DISTINCT col.id) * 100, 1) < 80
        ) as risques
    ");
    $nbCompCritiquesRisque = (int) $stmt->fetchColumn();

    // Nombre de collaborateurs avec au moins un ecart
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT col.id)
        FROM collaborateurs col
        JOIN postes pos ON col.poste_id = pos.id
        JOIN competences_requises cr ON pos.id = cr.poste_id
        JOIN competences comp ON cr.competence_id = comp.id
        LEFT JOIN evaluations e ON col.id = e.collaborateur_id AND comp.id = e.competence_id
        WHERE col.actif = 1
        GROUP BY col.id
        HAVING SUM(CASE WHEN COALESCE(e.niveau_obtenu,0) < cr.niveau_requis THEN 1 ELSE 0 END) > 0
    ");
    $nbCollabEnRisque = (int) $stmt->fetchColumn();

    return [
        'couverture_moyenne' => $couvertureMoyenne,
        'nb_comp_critiques_risque' => $nbCompCritiquesRisque,
        'nb_collab_risque' => $nbCollabEnRisque
    ];
}
