<?php
require_once __DIR__ . '/header.php';

// Protection Stricte : Portail Réservé aux Agents Municipaux
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') === 'citoyen') {
    $_SESSION['flash_error'] = "🔒 Accès restreint : Veuillez vous connecter avec vos identifiants d'agent municipal.";
    header("Location: login.php?type=agent");
    exit;
}

// Si le Super Admin accède à cette page, lui proposer de basculer sur son espace dédié
$is_admin_browsing = is_super_admin();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_centre_id = $_SESSION['user_centre_id'] ?? 1;

// Mairie rattachée à l'agent
$stmtMairie = $pdo->prepare("SELECT * FROM centres WHERE id = ?");
$stmtMairie->execute([$user_centre_id]);
$mairie = $stmtMairie->fetch();

if (!$mairie) {
    $mairie = [
        'id' => 1,
        'nom' => 'Mairie de Yaoundé 1er',
        'commune' => 'Yaoundé 1er',
        'region' => 'Centre',
        'departement' => 'Mfoundi'
    ];
}

// Permissions de l'agent
$stmtPerms = $pdo->prepare("SELECT permission_code FROM autorisations_agents WHERE agent_id = ? AND statut = 'APPROUVE'");
$stmtPerms->execute([$user_id]);
$agent_permissions = $stmtPerms->fetchAll(PDO::FETCH_COLUMN);

if ($user_role === 'responsable' || $is_admin_browsing) {
    $agent_permissions = ['ajout_demande','consultation','modification','changement_statut','validation','rejet','documents','affectation','stats'];
}

// ACTION 1 : Saisie et Enregistrement d'un NOUVEAU Récépissé d'État Civil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_agent_creer_demande'])) {
    if (!in_array('ajout_demande', $agent_permissions) && !$is_admin_browsing) {
        $_SESSION['flash_error'] = "⛔ Action non autorisée : Vous ne possédez pas l'habilitation 'ajout_demande'.";
        header("Location: portail_agent.php");
        exit;
    }

    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $cni = trim($_POST['cni_numero'] ?? '');
    $type_acte_id = $_POST['type_acte_id'] ?? 1;
    $hopital_id = $_POST['hopital_id'] ?? null;
    $numero_declaration = strtoupper(trim($_POST['numero_declaration'] ?? ''));
    $motif_demande = trim($_POST['motif_demande'] ?? '');

    if (empty($numero_declaration)) {
        $numero_declaration = 'SC-2026-' . rand(10000, 99999);
    }

    if (!empty($nom) && !empty($prenom) && !empty($telephone)) {
        // Enregistrement du citoyen demandeur
        $stmtCit = $pdo->prepare("SELECT id FROM citoyens WHERE telephone = ? OR (cni_numero = ? AND cni_numero != '')");
        $stmtCit->execute([$telephone, $cni]);
        $citoyen = $stmtCit->fetch();

        if ($citoyen) {
            $citoyen_id = $citoyen['id'];
        } else {
            $stmtInsCit = $pdo->prepare("INSERT INTO citoyens (nom, prenom, telephone, email, cni_numero, region, departement, commune, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now'))");
            $stmtInsCit->execute([$nom, $prenom, $telephone, $email, $cni, $mairie['region'], $mairie['departement'], $mairie['commune']]);
            $citoyen_id = $pdo->lastInsertId();
        }

        // Création de la demande
        $stmtInsDem = $pdo->prepare("INSERT INTO demandes (numero_declaration, citoyen_id, centre_id, hopital_id, type_acte_id, statut_code, canal_notification_prefere, motif_demande, agent_createur_id, date_depot, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 'ENREGISTREE', 'WhatsApp', ?, ?, datetime('now'), datetime('now'), datetime('now'))");
        $stmtInsDem->execute([$numero_declaration, $citoyen_id, $user_centre_id, $hopital_id, $type_acte_id, $motif_demande, $user_id]);
        $new_demande_id = $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO historiques (demande_id, ancien_statut_code, nouveau_statut_code, agent_id, commentaire, created_at) VALUES (?, 'CREATION', 'ENREGISTREE', ?, 'Enregistrement initial dans l\'Espace Agent', datetime('now'))")->execute([$new_demande_id, $user_id]);

        log_audit($pdo, $user_id, 'CREATION_DEMANDE_PORTAIL_AGENT', "Agent a créé le récépissé N° {$numero_declaration}");
        $_SESSION['flash_success'] = "🎉 Récépissé N° <strong>{$numero_declaration}</strong> enregistré avec succès pour la <strong>{$mairie['nom']}</strong> !";
    }
    header("Location: portail_agent.php#rubrique-recettes");
    exit;
}

// ACTION 2 : Traitement et Progression du Statut d'un Dossier de la Mairie
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_agent_statut'])) {
    $demande_id = $_POST['demande_id'];
    $nouveau_statut = $_POST['nouveau_statut'];
    $remarques = trim($_POST['remarques'] ?? 'Traitement effectué dans l\'Espace Agent');

    $stmtCheck = $pdo->prepare("SELECT numero_declaration, statut_code FROM demandes WHERE id = ? AND centre_id = ?");
    $stmtCheck->execute([$demande_id, $user_centre_id]);
    $demande_actuelle = $stmtCheck->fetch();

    if ($demande_actuelle || $is_admin_browsing) {
        $ancien_statut = $demande_actuelle['statut_code'] ?? 'ENREGISTREE';

        $stmtUpd = $pdo->prepare("UPDATE demandes SET statut_code = ?, remarques = ?, updated_at = datetime('now') WHERE id = ?");
        $stmtUpd->execute([$nouveau_statut, $remarques, $demande_id]);

        $stmtHist = $pdo->prepare("INSERT INTO historiques (demande_id, ancien_statut_code, nouveau_statut_code, agent_id, commentaire, created_at) VALUES (?, ?, ?, ?, ?, datetime('now'))");
        $stmtHist->execute([$demande_id, $ancien_statut, $nouveau_statut, $user_id, $remarques]);

        log_audit($pdo, $user_id, 'AGENT_STATUT_MIS_A_JOUR', "Agent a passé la demande #{$demande_id} de {$ancien_statut} à {$nouveau_statut}");
        $_SESSION['flash_success'] = "Dossier <strong>{$demande_actuelle['numero_declaration']}</strong> mis à jour vers le statut '<strong>{$nouveau_statut}</strong>'.";
    }
    header("Location: portail_agent.php#rubrique-liste");
    exit;
}

// Données des dossiers isolées par Mairie
$search_query = trim($_GET['search'] ?? '');
$statut_filter = $_GET['statut'] ?? '';

$sql = "SELECT d.*, t.libelle as type_acte_libelle, cit.nom as cit_nom, cit.prenom as cit_prenom, cit.telephone as cit_telephone FROM demandes d LEFT JOIN types_actes t ON d.type_acte_id = t.id LEFT JOIN citoyens cit ON d.citoyen_id = cit.id WHERE d.centre_id = ?";
$params = [$user_centre_id];

if (!empty($search_query)) {
    $sql .= " AND (d.numero_declaration LIKE ? OR cit.nom LIKE ? OR cit.telephone LIKE ?)";
    $p = "%{$search_query}%";
    $params[] = $p; $params[] = $p; $params[] = $p;
}
if (!empty($statut_filter)) {
    $sql .= " AND d.statut_code = ?";
    $params[] = $statut_filter;
}
$sql .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$demandes_agent = $stmt->fetchAll();

$stats = [
    'total' => count($demandes_agent),
    'traitement' => $pdo->query("SELECT COUNT(*) FROM demandes WHERE centre_id = {$user_centre_id} AND statut_code IN ('VERIFICATION','EN_TRAITEMENT','IMPRESSION','SIGNATURE')")->fetchColumn(),
    'pret' => $pdo->query("SELECT COUNT(*) FROM demandes WHERE centre_id = {$user_centre_id} AND statut_code = 'DISPONIBLE'")->fetchColumn(),
];

$types_actes = $pdo->query("SELECT * FROM types_actes WHERE actif = 1")->fetchAll();
$hopitaux = $pdo->query("SELECT * FROM referentiel_hopitaux ORDER BY nom ASC")->fetchAll();
$statuts = $pdo->query("SELECT * FROM statuts ORDER BY ordre ASC")->fetchAll();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11 col-xl-10 rubrique-vertical-container">

            <!-- RUBRIQUE 1 : BANNIÈRE EXCLUSIVE PORTAIL AGENT MUNICIPAL -->
            <div class="rubrique-card p-4 p-md-5 text-white shadow-xl" style="background: linear-gradient(135deg, #007a3d 0%, #1e40af 100%);">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <img src="images/bunec_logo.png" alt="BUNEC Logo" class="bg-white p-2 rounded-circle shadow-md" style="width: 75px; height: 75px; object-fit: contain;">
                        <div>
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1">
                                <i class="fa-solid fa-desktop me-1"></i> PORTAIL EXCLUSIF AGENT MUNICIPAL
                            </span>
                            <h2 class="fw-bold brand-font mb-0 text-white"><?php echo $mairie['nom']; ?></h2>
                            <p class="mb-0 text-light opacity-90 small">Agent de Traitement : <strong><?php echo $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']; ?></strong> (<?php echo $_SESSION['user_email']; ?>)</p>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap align-self-start align-self-md-center">
                        <a href="demandes_autorisations.php" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm">
                            <i class="fa-solid fa-key me-1"></i> Solliciter Habilitation
                        </a>
                        <a href="logout.php" class="btn btn-outline-light rounded-pill px-3"><i class="fa-solid fa-power-off me-1"></i> Déconnexion</a>
                    </div>
                </div>
            </div>

            <!-- RUBRIQUE 2 : FORMULAIRE DÉDIÉ DE SAISIE DE RÉCÉPISSÉ CITOYEN -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-recettes">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-1">Saisie Officielle Mairie</span>
                    <h3 class="fw-bold brand-font text-dark mb-1"><i class="fa-solid fa-file-circle-plus me-2 text-success"></i> Enregistrer un Récépissé d'État Civil</h3>
                    <p class="text-muted small mb-0">Remplissez les informations du citoyen demandeur pour enregistrer un nouvel acte à la <?php echo $mairie['nom']; ?>.</p>
                </div>

                <form action="portail_agent.php" method="POST" class="row g-3">
                    <input type="hidden" name="action_agent_creer_demande" value="1">

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">N° Récépissé / Déclaration *</label>
                        <input type="text" name="numero_declaration" class="form-control form-control-lg bg-light text-uppercase font-monospace fw-bold" placeholder="ex: SC-2026-10099 (Auto-généré si vide)">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Type d'Acte d'État Civil *</label>
                        <select name="type_acte_id" class="form-select form-select-lg bg-light" required>
                            <?php foreach ($types_actes as $ta): ?>
                                <option value="<?php echo $ta['id']; ?>"><?php echo $ta['libelle']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Nom du Citoyen Demandeur *</label>
                        <input type="text" name="nom" class="form-control form-control-lg bg-light" placeholder="ex: MBIDA" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Prénom du Citoyen *</label>
                        <input type="text" name="prenom" class="form-control form-control-lg bg-light" placeholder="ex: Célestin" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Téléphone (Cameroun) *</label>
                        <input type="text" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670809101" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Numéro CNI (Optionnel)</label>
                        <input type="text" name="cni_numero" class="form-control form-control-lg bg-light" placeholder="ex: 108273941">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Formation Sanitaire / Hôpital de Constatation</label>
                        <select name="hopital_id" class="form-select form-select-lg bg-light">
                            <option value="">-- Déclaration Directe Mairie --</option>
                            <?php foreach ($hopitaux as $h): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo $h['nom']; ?> (<?php echo $h['commune']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 text-end pt-2">
                        <button type="submit" class="btn btn-emerald btn-lg px-5 rounded-pill fw-bold shadow-md">
                            <i class="fa-solid fa-check me-2"></i> Valider et Enregistrer le Récépissé
                        </button>
                    </div>
                </form>
            </div>

            <!-- RUBRIQUE 3 : TABLEAU DE TRAITEMENT ET SUIVI DES DOSSIERS DE LA MAIRIE -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-liste">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 border-bottom pb-3">
                    <div>
                        <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill mb-1">Dossiers de la Mairie</span>
                        <h4 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-folder-open me-2 text-success"></i> Liste des Demandes à Traiter (<?php echo count($demandes_agent); ?>)</h4>
                    </div>

                    <form action="portail_agent.php#rubrique-liste" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" class="form-control form-control-sm bg-light" placeholder="N° Récépissé, Nom..." value="<?php echo htmlspecialchars($search_query); ?>">
                        <select name="statut" class="form-select form-select-sm bg-light">
                            <option value="">Tous Statuts</option>
                            <?php foreach ($statuts as $st): ?>
                                <option value="<?php echo $st['code']; ?>" <?php echo $statut_filter === $st['code'] ? 'selected' : ''; ?>><?php echo $st['libelle']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-emerald px-3"><i class="fa-solid fa-filter"></i></button>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>N° Récépissé</th>
                                <th>Citoyen Demandeur</th>
                                <th>Type d'Acte</th>
                                <th>Statut Actuel</th>
                                <th>Date Dépôt</th>
                                <th class="text-end">Mettre à Jour Étape</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($demandes_agent)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Aucun dossier enregistré pour cette mairie.</td></tr>
                            <?php else: ?>
                                <?php foreach ($demandes_agent as $d): ?>
                                    <tr>
                                        <td><span class="fw-bold font-monospace text-primary"><?php echo $d['numero_declaration']; ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo $d['cit_prenom'] . ' ' . $d['cit_nom']; ?></div>
                                            <small class="text-muted"><?php echo $d['cit_telephone']; ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo $d['type_acte_libelle']; ?></span></td>
                                        <td><span class="badge bg-primary text-white px-3 py-1 rounded-pill"><?php echo $d['statut_code']; ?></span></td>
                                        <td><small class="text-muted"><?php echo date('d/m/Y', strtotime($d['created_at'])); ?></small></td>
                                        <td class="text-end">
                                            <form action="portail_agent.php" method="POST" class="d-inline-flex gap-1">
                                                <input type="hidden" name="action_agent_statut" value="1">
                                                <input type="hidden" name="demande_id" value="<?php echo $d['id']; ?>">
                                                <select name="nouveau_statut" class="form-select form-select-sm bg-light" style="width: 150px;" onchange="this.form.submit()">
                                                    <?php foreach ($statuts as $st): ?>
                                                        <option value="<?php echo $st['code']; ?>" <?php echo $d['statut_code'] === $st['code'] ? 'selected' : ''; ?>><?php echo $st['libelle']; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>

                                            <a href="suivi.php?telephone=<?php echo urlencode($d['cit_telephone']); ?>&numero_declaration=<?php echo urlencode($d['numero_declaration']); ?>&otp_code=4819" class="btn btn-sm btn-outline-secondary rounded-pill px-2 ms-1">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
