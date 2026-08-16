<?php
declare(strict_types=1);
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../models/Evaluation.php';

if (!can('evaluations_crud')) {
    die("Acces refuse.");
}

$errors = [];
$success = false;
$collaborateurs = getCollaborateursForSelect($pdo);

// Pre-selection du collaborateur si passe en parametre
$preselectCollab = filter_input(INPUT_GET, 'collaborateur', FILTER_VALIDATE_INT) ?: null;
$competences = [];
$niveauRequis = null;

if ($preselectCollab) {
    $competences = getCompetencesRequisesByCollaborateur($pdo, $preselectCollab);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($csrf)) {
        $errors[] = "Token de securite invalide.";
    } else {
        $collabId = filter_input(INPUT_POST, 'collaborateur_id', FILTER_VALIDATE_INT);
        $compId = filter_input(INPUT_POST, 'competence_id', FILTER_VALIDATE_INT);
        $typeEval = $_POST['type_evaluation'] ?? 'manager';
        $niveau = filter_input(INPUT_POST, 'niveau_obtenu', FILTER_VALIDATE_INT);
        $dateEval = $_POST['date_evaluation'] ?? date('Y-m-d');
        $commentaire = trim($_POST['commentaire'] ?? '');

        if (!$collabId) $errors[] = "Le collaborateur est obligatoire.";
        if (!$compId) $errors[] = "La competence est obligatoire.";
        if (!$niveau || $niveau < 1 || $niveau > 5) $errors[] = "La note doit etre entre 1 et 5.";
        if (empty($dateEval)) $errors[] = "La date est obligatoire.";

        // Verifie si une evaluation identique existe deja (meme collab, meme comp, meme date)
        $check = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE collaborateur_id = ? AND competence_id = ? AND date_evaluation = ? AND evaluateur_id = ?");
        $check->execute([$collabId, $compId, $dateEval, $_SESSION['user_id']]);
        if ($check->fetchColumn() > 0) {
            $errors[] = "Une evaluation identique existe deja pour ce collaborateur, cette competence et cette date.";
        }

        if (empty($errors)) {
            $id = createEvaluation($pdo, [
                'collaborateur_id' => $collabId,
                'competence_id' => $compId,
                'evaluateur_id' => $_SESSION['user_id'],
                'type_evaluation' => $typeEval,
                'niveau_obtenu' => $niveau,
                'date_evaluation' => $dateEval,
                'commentaire' => $commentaire
            ]);
            auditLog($pdo, $_SESSION['user_id'], 'CREATE', 'evaluations', $id, ['collaborateur_id' => $collabId, 'competence_id' => $compId, 'note' => $niveau]);
            $success = true;

            // Redirection vers la fiche du collaborateur
            redirect(BASE_URL . 'views/collaborateurs/show.php?id=' . $collabId);
        }
    }
}

$pageTitle = "Nouvelle evaluation";
require_once '../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Nouvelle evaluation</div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <form method="POST" action="" id="evalForm" data-validate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Collaborateur *</label>
                            <select name="collaborateur_id" id="selectCollab" class="form-select" required onchange="loadCompetences()">
                                <option value="">-- Choisir --</option>
                                <?php foreach ($collaborateurs as $c): ?>
                                <option value="<?= $c['id'] ?>" data-poste="<?= e($c['poste_titre'] ?? 'Sans poste') ?>" <?= $preselectCollab == $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['prenom'] . ' ' . $c['nom']) ?> - <?= e($c['poste_titre'] ?? 'Sans poste') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Poste actuel</label>
                            <input type="text" id="posteDisplay" class="form-control" readonly value="<?= $preselectCollab ? e($collaborateurs[array_search($preselectCollab, array_column($collaborateurs, 'id'))]['poste_titre'] ?? 'Sans poste') : '' ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-semibold">Competence *</label>
                            <select name="competence_id" id="selectComp" class="form-select" required onchange="updateNiveauRequis()">
                                <option value="">-- Choisir d abord un collaborateur --</option>
                                <?php if ($preselectCollab && !empty($competences)): ?>
                                    <?php foreach ($competences as $comp): ?>
                                    <option value="<?= $comp['id'] ?>" data-requis="<?= $comp['niveau_requis'] ?>" data-critique="<?= $comp['critique'] ?>">
                                        <?= e($comp['nom']) ?> (<?= e($comp['code']) ?>) - Requis: <?= $comp['niveau_requis'] ?>
                                        <?php if ($comp['critique']): ?> [CRITIQUE]<?php endif; ?>
                                    </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Niveau requis</label>
                            <input type="text" id="niveauRequisDisplay" class="form-control text-center fw-bold" readonly value="-">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Type d evaluation *</label>
                            <select name="type_evaluation" class="form-select" required>
                                <option value="manager" selected>Manager</option>
                                <option value="auto">Auto-evaluation</option>
                                <option value="360">360 degres</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Note obtenue * (1-5)</label>
                            <input type="number" name="niveau_obtenu" id="inputNote" class="form-control text-center fw-bold" min="1" max="5" required oninput="calculerEcart()">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">Ecart</label>
                            <div id="ecartDisplay" class="alert alert-secondary text-center py-2 mb-0 fw-bold">
                                -
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Date d evaluation *</label>
                            <input type="date" name="date_evaluation" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Commentaire</label>
                        <textarea name="commentaire" class="form-control" rows="3" placeholder="Points forts, axes de progression..."></textarea>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>views/evaluations/" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">Enregistrer l evaluation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Donnees des competences par collaborateur (injectees par PHP)
const competencesData = <?= json_encode(array_reduce($collaborateurs, function($carry, $c) use ($pdo) {
    $carry[$c['id']] = getCompetencesRequisesByCollaborateur($pdo, $c['id']);
    return $carry;
}, [])) ?>;

function loadCompetences() {
    const collabId = document.getElementById('selectCollab').value;
    const compSelect = document.getElementById('selectComp');
    const posteDisplay = document.getElementById('posteDisplay');
    const niveauRequisDisplay = document.getElementById('niveauRequisDisplay');

    // Met a jour le poste
    const selectedOption = document.querySelector('#selectCollab option[value="' + collabId + '"]');
    posteDisplay.value = selectedOption ? selectedOption.dataset.poste : '';

    // Vide et recharge les competences
    compSelect.innerHTML = '<option value="">-- Choisir --</option>';
    niveauRequisDisplay.value = '-';
    document.getElementById('ecartDisplay').className = 'alert alert-secondary text-center py-2 mb-0 fw-bold';
    document.getElementById('ecartDisplay').textContent = '-';

    if (collabId && competencesData[collabId]) {
        competencesData[collabId].forEach(comp => {
            const opt = document.createElement('option');
            opt.value = comp.id;
            opt.textContent = comp.nom + ' (' + comp.code + ') - Requis: ' + comp.niveau_requis + (comp.critique ? ' [CRITIQUE]' : '');
            opt.dataset.requis = comp.niveau_requis;
            opt.dataset.critique = comp.critique;
            compSelect.appendChild(opt);
        });
    }
}

function updateNiveauRequis() {
    const compSelect = document.getElementById('selectComp');
    const selected = compSelect.options[compSelect.selectedIndex];
    const display = document.getElementById('niveauRequisDisplay');

    if (selected && selected.dataset.requis) {
        display.value = selected.dataset.requis + '/5';
        if (selected.dataset.critique === '1') {
            display.classList.add('text-danger');
        } else {
            display.classList.remove('text-danger');
        }
    } else {
        display.value = '-';
    }
    calculerEcart();
}

function calculerEcart() {
    const requisStr = document.getElementById('niveauRequisDisplay').value;
    const note = parseInt(document.getElementById('inputNote').value) || 0;
    const display = document.getElementById('ecartDisplay');

    if (requisStr === '-' || !note) {
        display.textContent = '-';
        display.className = 'alert alert-secondary text-center py-2 mb-0 fw-bold';
        return;
    }

    const requis = parseInt(requisStr.split('/')[0]);
    const ecart = note - requis;

    if (ecart >= 0) {
        display.textContent = '+' + ecart + ' (Maitrise)';
        display.className = 'alert alert-success text-center py-2 mb-0 fw-bold';
    } else if (ecart >= -1) {
        display.textContent = ecart + ' (En cours)';
        display.className = 'alert alert-warning text-center py-2 mb-0 fw-bold';
    } else {
        display.textContent = ecart + ' (Critique)';
        display.className = 'alert alert-danger text-center py-2 mb-0 fw-bold';
    }
}

// Initialisation si pre-selectionne
<?php if ($preselectCollab): ?>loadCompetences();<?php endif; ?>
</script>

<?php require_once '../../includes/footer.php'; ?>
