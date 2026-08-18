<?php
require_once __DIR__ . '/header.php';

// Protection Stricte Administrateur : Authentification Obligatoire avec Mot de Passe suivi2DEV@
if (!is_super_admin()) {
    $_SESSION['flash_error'] = "🔒 Authentification obligatoire. Veuillez vous identifier avec le mot de passe Super Administrateur pour accéder à l'Intégration des Mairies.";
    header("Location: login.php?redirect=gestion_mairies.php");
    exit;
}

// Action : Ajouter une Mairie du Référentiel National à Suivi Civil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'integrer_mairie') {
        $ref_id = $_POST['referentiel_id'] ?? 0;
        $stmtRef = $pdo->prepare("SELECT * FROM referentiel_mairies WHERE id = ?");
        $stmtRef->execute([$ref_id]);
        $mairieRef = $stmtRef->fetch();

        if ($mairieRef) {
            $stmtCheck = $pdo->prepare("SELECT id FROM centres WHERE nom = ? OR (commune = ? AND region = ?)");
            $stmtCheck->execute([$mairieRef['nom'], $mairieRef['commune'], $mairieRef['region']]);
            if ($stmtCheck->fetch()) {
                $_SESSION['flash_error'] = "⚠️ La mairie '{$mairieRef['nom']}' est déjà intégrée sur Suivi Civil.";
            } else {
                $code_gen = 'M-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $mairieRef['commune']), 0, 4)) . rand(10, 99);
                $stmtIns = $pdo->prepare("INSERT INTO centres (code, nom, region, departement, arrondissement, commune, type_centre, actif, date_integration, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 'COMMUNAL', 1, datetime('now'), datetime('now'), datetime('now'))");
                $stmtIns->execute([$code_gen, $mairieRef['nom'], $mairieRef['region'], $mairieRef['departement'], $mairieRef['arrondissement'], $mairieRef['commune']]);

                $pdo->prepare("UPDATE referentiel_mairies SET est_integree = 1, code_centre = ? WHERE id = ?")->execute([$code_gen, $ref_id]);

                log_audit($pdo, $_SESSION['user_id'], 'INTEGRATION_MAIRIE', "Mairie '{$mairieRef['nom']}' intégrée à Suivi Civil avec le code {$code_gen}");
                $_SESSION['flash_success'] = "🎉 La mairie '{$mairieRef['nom']}' a été intégrée avec succès ! Son espace de gestion dédié est maintenant actif.";
            }
        }
        header("Location: gestion_mairies.php");
        exit;
    } elseif ($action === 'toggle_mairie') {
        $mairie_id = $_POST['mairie_id'] ?? 0;
        $actif = $_POST['actif'] ?? 1;
        $pdo->prepare("UPDATE centres SET actif = ? WHERE id = ?")->execute([$actif, $mairie_id]);
        log_audit($pdo, $_SESSION['user_id'], 'MODIFICATION_MAIRIE', "Statut actif de la mairie #{$mairie_id} changé à {$actif}");
        $_SESSION['flash_success'] = "Statut de la mairie mis à jour.";
        header("Location: gestion_mairies.php");
        exit;
    }
}

// Filtres de recherche dans le référentiel national
$search_region = $_GET['region'] ?? '';
$search_departement = $_GET['departement'] ?? '';
$search_commune = $_GET['commune'] ?? '';

$sqlRef = "SELECT * FROM referentiel_mairies WHERE 1=1";
$paramsRef = [];

if (!empty($search_region)) {
    $sqlRef .= " AND region = ?";
    $paramsRef[] = $search_region;
}
if (!empty($search_departement)) {
    $sqlRef .= " AND departement LIKE ?";
    $paramsRef[] = "%{$search_departement}%";
}
if (!empty($search_commune)) {
    $sqlRef .= " AND (commune LIKE ? OR nom LIKE ?)";
    $paramsRef[] = "%{$search_commune}%";
    $paramsRef[] = "%{$search_commune}%";
}
$sqlRef .= " ORDER BY region, departement, commune ASC";

$stmtRef = $pdo->prepare($sqlRef);
$stmtRef->execute($paramsRef);
$referentiel_mairies = $stmtRef->fetchAll();

$mairies_integrees = $pdo->query("SELECT c.*, u.nom as resp_nom, u.prenom as resp_prenom, (SELECT COUNT(*) FROM demandes WHERE centre_id = c.id) as total_demandes, (SELECT COUNT(*) FROM utilisateurs WHERE centre_id = c.id AND role = 'agent') as total_agents FROM centres c LEFT JOIN utilisateurs u ON c.responsable_id = u.id ORDER BY c.date_integration DESC")->fetchAll();

$regions_list = $pdo->query("SELECT DISTINCT region FROM referentiel_mairies ORDER BY region")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="container py-5">
    <div class="mb-4">
        <a href="dashboard_admin.php" class="btn btn-outline-secondary fw-semibold rounded-pill px-4 shadow-sm">
            <i class="fa-solid fa-arrow-left me-2"></i> Espace Super Admin
        </a>
    </div>

    <!-- Header Module Gestion des Mairies -->
    <div class="card card-custom p-4 mb-4 border-0 text-white rounded-4 shadow-xl" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 60%, #007a3d 100%);">
        <div class="d-flex align-items-center gap-3">
            <img src="images/bunec_logo.png" alt="Logo BUNEC" class="bg-white p-2 rounded-circle shadow-md" style="width: 70px; height: 70px; object-fit: contain;">
            <div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1"><i class="fa-solid fa-shield-halved me-1"></i> Service Réservé Super Administrateur</span>
                <h2 class="fw-bold brand-font mb-0 text-white">Module d'Intégration des Mairies du Cameroun</h2>
                <p class="mb-0 text-light opacity-90 small">Recherchez une mairie dans le Référentiel National (Régions, Départements, Arrondissements) et ajoutez-la à la plateforme Suivi Civil.</p>
            </div>
        </div>
    </div>

    <!-- Section 1 : Mairies Actuellement Intégrées -->
    <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-5">
        <h5 class="fw-bold brand-font text-primary mb-3"><i class="fa-solid fa-building-columns me-2 text-success"></i> Mairies Intégrées à Suivi Civil (<?php echo count($mairies_integrees); ?>)</h5>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Nom de la Mairie</th>
                        <th>Région / Département</th>
                        <th>Agents / Demandes</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mairies_integrees as $m): ?>
                        <tr>
                            <td><span class="fw-bold font-monospace text-primary"><?php echo $m['code']; ?></span></td>
                            <td>
                                <div class="fw-bold text-dark"><?php echo $m['nom']; ?></div>
                                <small class="text-muted">Commune de <?php echo $m['commune']; ?></small>
                            </td>
                            <td><small class="fw-semibold text-dark">Région du <?php echo $m['region']; ?> (<?php echo $m['departement']; ?>)</small></td>
                            <td>
                                <span class="badge bg-info-subtle text-info fw-bold me-1"><i class="fa-solid fa-users me-1"></i> <?php echo $m['total_agents']; ?> Agents</span>
                                <span class="badge bg-primary-subtle text-primary fw-bold"><i class="fa-solid fa-folder me-1"></i> <?php echo $m['total_demandes']; ?> Demandes</span>
                            </td>
                            <td>
                                <?php if ($m['actif']): ?>
                                    <span class="badge bg-success text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-circle-check me-1"></i> Actif</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-circle-pause me-1"></i> Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <form action="gestion_mairies.php" method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_mairie">
                                    <input type="hidden" name="mairie_id" value="<?php echo $m['id']; ?>">
                                    <input type="hidden" name="actif" value="<?php echo $m['actif'] ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-sm <?php echo $m['actif'] ? 'btn-outline-danger' : 'btn-outline-success'; ?> rounded-pill px-3 fw-bold">
                                        <?php echo $m['actif'] ? 'Désactiver' : 'Activer'; ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Section 2 : Référentiel National des Mairies du Cameroun -->
    <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
        <h5 class="fw-bold brand-font text-dark mb-3"><i class="fa-solid fa-earth-africa me-2 text-warning"></i> Référentiel National des Mairies du Cameroun</h5>
        
        <form action="gestion_mairies.php" method="GET" class="row g-3 mb-4 p-3 bg-light rounded-4 border">
            <div class="col-md-4">
                <label class="form-label fw-bold text-dark small">Filtrer par Région</label>
                <select name="region" class="form-select bg-white">
                    <option value="">-- Toutes les Régions --</option>
                    <?php foreach ($regions_list as $r): ?>
                        <option value="<?php echo $r; ?>" <?php echo $search_region === $r ? 'selected' : ''; ?>>Région du <?php echo $r; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold text-dark small">Département</label>
                <input type="text" name="departement" class="form-control bg-white" placeholder="ex: Mfoundi, Wouri..." value="<?php echo htmlspecialchars($search_departement); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold text-dark small">Commune / Nom Mairie</label>
                <div class="input-group">
                    <input type="text" name="commune" class="form-control bg-white" placeholder="ex: Yaoundé 1er..." value="<?php echo htmlspecialchars($search_commune); ?>">
                    <button type="submit" class="btn btn-primary fw-bold"><i class="fa-solid fa-filter"></i></button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mairie Référencée</th>
                        <th>Région</th>
                        <th>Département</th>
                        <th>Arrondissement / Commune</th>
                        <th class="text-end">Action d'Intégration</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($referentiel_mairies as $ref): ?>
                        <tr>
                            <td><strong class="text-dark"><?php echo $ref['nom']; ?></strong></td>
                            <td><span class="badge bg-secondary-subtle text-dark"><?php echo $ref['region']; ?></span></td>
                            <td><small class="fw-semibold text-dark"><?php echo $ref['departement']; ?></small></td>
                            <td><small class="text-muted"><?php echo $ref['arrondissement']; ?> (<?php echo $ref['commune']; ?>)</small></td>
                            <td class="text-end">
                                <?php if ($ref['est_integree']): ?>
                                    <span class="badge bg-success text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-check-double me-1"></i> Intégrée</span>
                                <?php else: ?>
                                    <form action="gestion_mairies.php" method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="integrer_mairie">
                                        <input type="hidden" name="referentiel_id" value="<?php echo $ref['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-emerald rounded-pill px-3 fw-bold shadow-sm">
                                            <i class="fa-solid fa-plus me-1"></i> Ajouter à Suivi Civil
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
