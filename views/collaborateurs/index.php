<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Collaborateur.php';

if (!can('collaborateurs_voir')) {
    die("Acces refuse.");
}

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';
$statutFilter = filter_input(INPUT_GET, 'statut', FILTER_SANITIZE_SPECIAL_CHARS) ?: '';
$posteFilter = filter_input(INPUT_GET, 'poste', FILTER_VALIDATE_INT) ?: null;

$result = getAllCollaborateurs($pdo, $search ?: null, $statutFilter ?: null, $posteFilter ?: null, $page);
$collaborateurs = $result['data'];
$totalPages = $result['pages'];
$currentPage = $result['page'];
$postes = getPostesForSelect($pdo);

$pageTitle = "Collaborateurs";
require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold">Fiches Collaborateurs</h2>
    <?php if (can('collaborateurs_crud')): ?>
    <a href="<?= BASE_URL ?>views/collaborateurs/create.php" class="btn btn-primary">+ Ajouter un collaborateur</a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Nom, matricule, email..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-2">
                <select name="statut" class="form-select">
                    <option value="">Tous statuts</option>
                    <option value="actif" <?= $statutFilter === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="conge" <?= $statutFilter === 'conge' ? 'selected' : '' ?>>En conge</option>
                    <option value="formation" <?= $statutFilter === 'formation' ? 'selected' : '' ?>>En formation</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="poste" class="form-select">
                    <option value="">Tous les postes</option>
                    <?php foreach ($postes as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $posteFilter == $p['id'] ? 'selected' : '' ?>>
                        <?= e($p['titre']) ?> (<?= e($p['departement']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-outline-primary w-100">Filtrer</button>
            </div>
            <div class="col-md-2 text-end">
                <a href="<?= BASE_URL ?>views/collaborateurs/" class="btn btn-outline-secondary w-100">Reinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Matricule</th>
                    <th>Nom</th>
                    <th>Poste</th>
                    <th>Departement</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($collaborateurs)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Aucun collaborateur trouve.</td></tr>
                <?php endif; ?>
                <?php foreach ($collaborateurs as $row): ?>
                <tr>
                    <td class="fw-mono"><?= e($row['matricule'] ?? '-') ?></td>
                    <td>
                        <strong><?= e($row['prenom'] . ' ' . $row['nom']) ?></strong>
                        <?php if ($row['email']): ?>
                        <br><small class="text-muted"><?= e($row['email']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= e($row['poste_titre'] ?? 'Non affecte') ?></td>
                    <td><?= e($row['departement'] ?? '-') ?></td>
                    <td>
                        <?php 
                        $badgeClass = match($row['statut']) {
                            'actif' => 'bg-success',
                            'conge' => 'bg-warning text-dark',
                            'formation' => 'bg-info',
                            'depart' => 'bg-secondary',
                            default => 'bg-secondary'
                        };
                        ?>
                        <span class="badge <?= $badgeClass ?>"><?= e($row['statut']) ?></span>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>views/collaborateurs/show.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">Voir</a>
                        <?php if (can('collaborateurs_crud')): ?>
                        <a href="<?= BASE_URL ?>views/collaborateurs/edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
                        <a href="<?= BASE_URL ?>views/collaborateurs/delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce collaborateur ?')">Supprimer</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="card-footer d-flex justify-content-center">
        <nav>
            <ul class="pagination mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= e($search) ?>&statut=<?= e($statutFilter) ?>&poste=<?= $posteFilter ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../../includes/footer.php'; ?>
