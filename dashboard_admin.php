<?php
require_once __DIR__ . '/header.php';

// Protection Stricte : Authentification Obligatoire du Super Administrateur avec Mot de Passe suivi2DEV@
if (!is_super_admin()) {
    $_SESSION['flash_error'] = "🔒 Authentification requise. Veuillez vous identifier avec le mot de passe Super Administrateur.";
    header("Location: login.php?redirect=dashboard_admin.php");
    exit;
}

// ACTION 1 : Créer / Ajouter un Nouvel Agent Municipal pour n'importe quelle Mairie Intégrée
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_creer_agent'])) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $telephone = trim($_POST['telephone'] ?? '');
    $password_raw = $_POST['password'] ?? 'Password2026!';
    $centre_id = $_POST['centre_id'] ?? null;
    $role = $_POST['role'] ?? 'agent'; // 'agent' ou 'responsable'
    $permissions_initiales = $_POST['permissions'] ?? [];

    if (!empty($nom) && !empty($prenom) && !empty($email) && !empty($centre_id)) {
        // Vérification si l'email existe déjà
        $stmtCheck = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmtCheck->execute([$email]);
        if ($stmtCheck->fetch()) {
            $_SESSION['flash_error'] = "⚠️ Un utilisateur avec l'adresse email '{$email}' existe déjà.";
        } else {
            $pwd_hash = password_hash($password_raw, PASSWORD_DEFAULT);
            $stmtIns = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, password, telephone, role, centre_id, statut_approbation, date_approbation, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'APPROUVE', datetime('now'), datetime('now'), datetime('now'))");
            $stmtIns->execute([$nom, $prenom, $email, $pwd_hash, $telephone, $role, $centre_id]);
            $new_agent_id = $pdo->lastInsertId();

            // Attrirbution directe des permissions sélectionnées par le Super Admin
            if (!empty($permissions_initiales) && is_array($permissions_initiales)) {
                $stmtPerm = $pdo->prepare("INSERT INTO autorisations_agents (agent_id, mairie_id, permission_code, statut, commentaire_admin, valide_par_id, date_demande, date_decision) VALUES (?, ?, ?, 'APPROUVE', 'Accordé lors de la création par Super Admin', ?, datetime('now'), datetime('now'))");
                foreach ($permissions_initiales as $pcode) {
                    $stmtPerm->execute([$new_agent_id, $centre_id, $pcode, $_SESSION['user_id']]);
                }
            }

            // Récupérer le nom de la mairie
            $stmtM = $pdo->prepare("SELECT nom FROM centres WHERE id = ?");
            $stmtM->execute([$centre_id]);
            $mairie_nom = $stmtM->fetchColumn();

            log_audit($pdo, $_SESSION['user_id'], 'CREATION_AGENT', "Super Admin a créé l'agent {$prenom} {$nom} ({$email}) pour la mairie #{$centre_id} ({$mairie_nom})");
            $_SESSION['flash_success'] = "🎉 L'agent municipal <strong>{$prenom} {$nom}</strong> a été créé et rattaché avec succès à la <strong>{$mairie_nom}</strong> !";
        }
    } else {
        $_SESSION['flash_error'] = "Veuillez remplir tous les champs obligatoires pour la création de l'agent.";
    }

    header("Location: dashboard_admin.php#rubrique-agents");
    exit;
}

// ACTION 2 : Intégrer une Mairie du Référentiel National
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_integrer_mairie'])) {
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
            $_SESSION['flash_success'] = "🎉 La mairie '{$mairieRef['nom']}' a été intégrée avec succès ! Vous pouvez maintenant lui ajouter des agents.";
        }
    }
    header("Location: dashboard_admin.php#rubrique-services");
    exit;
}

// ACTION 3 : Mise à jour directe du statut d'un dossier par le Super Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_admin_statut'])) {
    $demande_id = $_POST['demande_id'];
    $nouveau_statut = $_POST['nouveau_statut'];
    $remarques = trim($_POST['remarques'] ?? 'Mise à jour directe par Super Administrateur');

    $stmtCheck = $pdo->prepare("SELECT numero_declaration, statut_code FROM demandes WHERE id = ?");
    $stmtCheck->execute([$demande_id]);
    $demande_actuelle = $stmtCheck->fetch();

    if ($demande_actuelle) {
        $ancien_statut = $demande_actuelle['statut_code'];

        $stmtUpd = $pdo->prepare("UPDATE demandes SET statut_code = ?, remarques = ?, updated_at = datetime('now') WHERE id = ?");
        $stmtUpd->execute([$nouveau_statut, $remarques, $demande_id]);

        $stmtHist = $pdo->prepare("INSERT INTO historiques (demande_id, ancien_statut_code, nouveau_statut_code, agent_id, commentaire, created_at) VALUES (?, ?, ?, ?, ?, datetime('now'))");
        $stmtHist->execute([$demande_id, $ancien_statut, $nouveau_statut, $_SESSION['user_id'], $remarques]);

        log_audit($pdo, $_SESSION['user_id'], 'SUPER_ADMIN_STATUT_MIS_A_JOUR', "Super Admin a fait passer le dossier {$demande_actuelle['numero_declaration']} de {$ancien_statut} à {$nouveau_statut}");
        $_SESSION['flash_success'] = "👑 Action Super Admin : Dossier {$demande_actuelle['numero_declaration']} mis à jour vers '{$nouveau_statut}'.";
    }
    header("Location: dashboard_admin.php#rubrique-dossiers");
    exit;
}

// ACTION 4 : Approbation / Révocation d'un agent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_agent'])) {
    $agent_id = $_POST['agent_id'];
    $statut_actuel = $_POST['statut_actuel'];
    $nouveau_statut = ($statut_actuel === 'APPROUVE') ? 'REVOKE' : 'APPROUVE';

    $stmt = $pdo->prepare("UPDATE utilisateurs SET statut_approbation = ?, date_approbation = datetime('now') WHERE id = ?");
    $stmt->execute([$nouveau_statut, $agent_id]);

    log_audit($pdo, $_SESSION['user_id'], 'STATUT_AGENT_MODIFIE', "Statut agent #{$agent_id} modifié à '{$nouveau_statut}'");
    $_SESSION['flash_success'] = "👑 Accès de l'agent mis à jour vers " . ($nouveau_statut === 'APPROUVE' ? 'Approuvé' : 'Révoqué / Suspendu');
    header("Location: dashboard_admin.php#rubrique-agents");
    exit;
}

// Filtres de recherche globale des dossiers
$search_query = trim($_GET['search'] ?? '');
$centre_filter = $_GET['centre_id'] ?? '';
$statut_filter = $_GET['statut'] ?? '';

// KPI Statistiques Globales
$stats = [
    'total_mairies' => $pdo->query("SELECT COUNT(*) FROM centres WHERE actif = 1")->fetchColumn(),
    'total_demandes' => $pdo->query("SELECT COUNT(*) FROM demandes")->fetchColumn(),
    'demandes_traitement' => $pdo->query("SELECT COUNT(*) FROM demandes WHERE statut_code IN ('VERIFICATION','EN_TRAITEMENT','IMPRESSION','SIGNATURE')")->fetchColumn(),
    'demandes_disponibles' => $pdo->query("SELECT COUNT(*) FROM demandes WHERE statut_code = 'DISPONIBLE'")->fetchColumn(),
    'agents_en_attente' => $pdo->query("SELECT COUNT(*) FROM autorisations_agents WHERE statut = 'EN_ATTENTE'")->fetchColumn(),
];

// Requête globale des demandes
$sql = "SELECT d.*, c.nom as centre_nom, c.commune as centre_commune, t.libelle as type_acte_libelle, cit.nom as cit_nom, cit.prenom as cit_prenom, cit.telephone as cit_telephone FROM demandes d LEFT JOIN centres c ON d.centre_id = c.id LEFT JOIN types_actes t ON d.type_acte_id = t.id LEFT JOIN citoyens cit ON d.citoyen_id = cit.id WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (d.numero_declaration LIKE ? OR cit.nom LIKE ? OR cit.telephone LIKE ?)";
    $p = "%{$search_query}%";
    $params[] = $p; $params[] = $p; $params[] = $p;
}
if (!empty($centre_filter)) {
    $sql .= " AND d.centre_id = ?";
    $params[] = $centre_filter;
}
if (!empty($statut_filter)) {
    $sql .= " AND d.statut_code = ?";
    $params[] = $statut_filter;
}
$sql .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$demandes = $stmt->fetchAll();

$agents = $pdo->query("SELECT u.*, c.nom as centre_nom FROM utilisateurs u LEFT JOIN centres c ON u.centre_id = c.id WHERE u.role IN ('agent','responsable') ORDER BY u.created_at DESC")->fetchAll();
$centres = $pdo->query("SELECT * FROM centres WHERE actif = 1 ORDER BY nom ASC")->fetchAll();
$statuts = $pdo->query("SELECT * FROM statuts ORDER BY ordre ASC")->fetchAll();

$permissions_catalog = [
    'ajout_demande' => 'Ajout de Demande',
    'consultation' => 'Consultation',
    'modification' => 'Modification',
    'changement_statut' => 'Changement de Statut',
    'validation' => 'Validation Officielle',
    'rejet' => 'Rejet de Dossier',
    'documents' => 'Ajout de Pièces Jointes',
    'affectation' => 'Affectation & Transfert',
    'stats' => 'Statistiques & Rapports'
];
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11 col-xl-10 rubrique-vertical-container">

            <!-- RUBRIQUE 1 : HEADER ESPACE PRIVE SUPER ADMINISTRATEUR -->
            <div class="rubrique-card p-4 p-md-5 text-white shadow-xl" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 60%, #007a3d 100%);">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <img src="images/bunec_logo.png" alt="BUNEC Logo" class="bg-white p-2 rounded-circle shadow-md" style="width: 75px; height: 75px; object-fit: contain;">
                        <div>
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1"><i class="fa-solid fa-crown me-1"></i> ESPACE PRIVÉ SUPER ADMINISTRATEUR (PLEINS DROITS)</span>
                            <h2 class="fw-bold brand-font mb-0 text-white">Console d'Administration & Habilitations</h2>
                            <p class="mb-0 text-light opacity-90 small">Supervision intégrale, création d'agents, attribution des mairies et des autorisations.</p>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap align-self-start align-self-md-center">
                        <a href="logout.php" class="btn btn-outline-light rounded-pill px-4"><i class="fa-solid fa-power-off me-1"></i> Déconnexion</a>
                    </div>
                </div>
            </div>

            <!-- RUBRIQUE 2 : SERVICES & MODULES DU SUPER ADMINISTRATEUR -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-services">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 2 : Services & Rôles Réservés</span>
                    <h3 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-shield-halved me-2 text-warning"></i> Catalogue des Services du Super Administrateur</h3>
                </div>

                <div class="row g-4">
                    <!-- Service 1 : Intégrer Mairie -->
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 bg-light border h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle bg-warning text-dark p-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                        <i class="fa-solid fa-building-columns fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold brand-font text-dark mb-0">Intégration des Mairies</h5>
                                        <small class="text-muted">Référentiel National (Régions, Départements)</small>
                                    </div>
                                </div>
                                <p class="text-muted small mb-3">Ajoutez n'importe quelle mairie du Cameroun à la plateforme Suivi Civil et créez son espace de gestion dédié.</p>
                            </div>
                            <a href="gestion_mairies.php" class="btn btn-warning text-dark fw-bold rounded-pill w-100 py-2">
                                <i class="fa-solid fa-plus me-1"></i> Accéder au Module Intégrer Mairie
                            </a>
                        </div>
                    </div>

                    <!-- Service 2 : Habilitations Agents -->
                    <div class="col-md-6">
                        <div class="p-4 rounded-4 bg-light border h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div class="rounded-circle bg-info-subtle text-info p-3 d-flex align-items-center justify-content-center" style="width: 54px; height: 54px;">
                                        <i class="fa-solid fa-key fs-3"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold brand-font text-dark mb-0">Habilitations & Permissions Agents</h5>
                                        <small class="text-muted">Approbation & Contrôle d'Accès</small>
                                    </div>
                                </div>
                                <p class="text-muted small mb-3">Validez, refusez, suspendez ou révoquez les demandes d'autorisations des agents municipaux.</p>
                            </div>
                            <a href="demandes_autorisations.php" class="btn btn-info text-white fw-bold rounded-pill w-100 py-2">
                                <i class="fa-solid fa-lock-open me-1"></i> Gérer les Habilitations Agents
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RUBRIQUE 3 : FORMULAIRE DE CRÉATION & RATTACHEMENT D'UN AGENT MUNICIPAL (NOUVELLE FONCTIONNALITÉ) -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-creer-agent">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-success text-white fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 3 : Création d'Agent Municipal</span>
                    <h3 class="fw-bold brand-font text-dark mb-1"><i class="fa-solid fa-user-plus me-2 text-success"></i> Ajouter un Agent pour une Mairie Intégrée</h3>
                    <p class="text-muted small mb-0">Créez le compte d'un agent ou d'un responsable, rattachez-le à la mairie souhaitée et attribuez-lui ses permissions initiales.</p>
                </div>

                <form action="dashboard_admin.php" method="POST" class="row g-3">
                    <input type="hidden" name="action_creer_agent" value="1">

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Mairie de Rattachement *</label>
                        <select name="centre_id" class="form-select form-select-lg bg-light" required>
                            <option value="">-- Sélectionnez la Mairie --</option>
                            <?php foreach ($centres as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo $c['nom']; ?> (Commune de <?php echo $c['commune']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Rôle de l'Utilisateur *</label>
                        <select name="role" class="form-select form-select-lg bg-light" required>
                            <option value="agent" selected>Agent Municipal (Traitement)</option>
                            <option value="responsable">Responsable de Mairie (Supervision)</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-bold text-dark">Mot de Passe Initial *</label>
                        <input type="text" name="password" class="form-control form-control-lg bg-light font-monospace" value="Password2026!" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Nom de l'Agent *</label>
                        <input type="text" name="nom" class="form-control form-control-lg bg-light" placeholder="ex: NKOM" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Prénom de l'Agent *</label>
                        <input type="text" name="prenom" class="form-control form-control-lg bg-light" placeholder="ex: Jean-Paul" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-dark">Adresse E-mail Professionnelle *</label>
                        <input type="email" name="email" class="form-control form-control-lg bg-light" placeholder="ex: agent.nkom@suivicivil.cm" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Numéro de Téléphone (Cameroun)</label>
                        <input type="text" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670112233">
                    </div>

                    <!-- Sélection des Permissions Initiales à accorder directement par le Super Admin -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark">Permissions Initiales Accordées Directement</label>
                        <div class="p-3 bg-light rounded-4 border d-flex flex-wrap gap-2" style="max-height: 140px; overflow-y: auto;">
                            <?php foreach ($permissions_catalog as $pcode => $plabel): ?>
                                <div class="form-check me-2">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?php echo $pcode; ?>" id="perm_<?php echo $pcode; ?>" checked>
                                    <label class="form-check-label small fw-semibold text-dark" for="perm_<?php echo $pcode; ?>"><?php echo $plabel; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12 text-end pt-2">
                        <button type="submit" class="btn btn-emerald btn-lg px-5 rounded-pill fw-bold shadow-md">
                            <i class="fa-solid fa-user-plus me-2"></i> Créer et Rattacher l'Agent à la Mairie
                        </button>
                    </div>
                </form>
            </div>

            <!-- RUBRIQUE 4 : CONTRÔLE DIRECT ET MODIFICATION DE TOUS LES DOSSIERS -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-dossiers">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 border-bottom pb-3">
                    <div>
                        <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 4 : Contrôle Direct des Dossiers</span>
                        <h4 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-folder-tree me-2 text-primary"></i> Tous les Dossiers d'État Civil (Modification Directe)</h4>
                    </div>

                    <form action="dashboard_admin.php#rubrique-dossiers" method="GET" class="d-flex gap-2 flex-wrap flex-grow-1 max-w-xl">
                        <input type="text" name="search" class="form-control form-control-sm bg-light" placeholder="N° Récépissé, Nom..." value="<?php echo htmlspecialchars($search_query); ?>">
                        <select name="centre_id" class="form-select form-select-sm bg-light" style="max-width: 170px;">
                            <option value="">Toutes Mairies</option>
                            <?php foreach ($centres as $c): ?>
                                <option value="<?php echo $c['id']; ?>" <?php echo $centre_filter == $c['id'] ? 'selected' : ''; ?>><?php echo $c['nom']; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="statut" class="form-select form-select-sm bg-light" style="max-width: 140px;">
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
                                <th>N° Déclaration</th>
                                <th>Demandeur</th>
                                <th>Type d'Acte</th>
                                <th>Mairie Concernée</th>
                                <th>Statut Actuel</th>
                                <th class="text-end">Action Super Admin Directe</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($demandes)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Aucun dossier trouvé.</td></tr>
                            <?php else: ?>
                                <?php foreach ($demandes as $d): ?>
                                    <tr>
                                        <td><span class="fw-bold font-monospace text-primary"><?php echo $d['numero_declaration']; ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?php echo $d['cit_prenom'] . ' ' . $d['cit_nom']; ?></div>
                                            <small class="text-muted"><i class="fa-solid fa-phone me-1"></i> <?php echo $d['cit_telephone']; ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo $d['type_acte_libelle']; ?></span></td>
                                        <td><small class="fw-semibold text-dark"><?php echo $d['centre_nom']; ?></small></td>
                                        <td><span class="badge bg-primary text-white px-3 py-1 rounded-pill"><?php echo $d['statut_code']; ?></span></td>
                                        <td class="text-end">
                                            <form action="dashboard_admin.php" method="POST" class="d-inline-flex gap-1">
                                                <input type="hidden" name="action_admin_statut" value="1">
                                                <input type="hidden" name="demande_id" value="<?php echo $d['id']; ?>">
                                                <select name="nouveau_statut" class="form-select form-select-sm bg-warning-subtle text-dark fw-bold border-warning" style="width: 150px;" onchange="this.form.submit()">
                                                    <?php foreach ($statuts as $st): ?>
                                                        <option value="<?php echo $st['code']; ?>" <?php echo $d['statut_code'] === $st['code'] ? 'selected' : ''; ?>><?php echo $st['libelle']; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>

                                            <a href="suivi.php?telephone=<?php echo urlencode($d['cit_telephone']); ?>&numero_declaration=<?php echo urlencode($d['numero_declaration']); ?>&otp_code=4819" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold ms-1">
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

            <!-- RUBRIQUE 5 : GESTION DES COMPTES AGENTS & APPROBATIONS DIRECTES -->
            <div class="rubrique-card p-4 p-md-5 bg-white" id="rubrique-agents">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-info-subtle text-info fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 5 : Contrôle & Liste des Agents</span>
                    <h4 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-users-gear me-2 text-warning"></i> Comptes Agents Municipaux Rattachés (<?php echo count($agents); ?>)</h4>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nom & Prénom Agent</th>
                                <th>Email / Contact</th>
                                <th>Mairie de Rattachement</th>
                                <th>Rôle</th>
                                <th>Statut Compte</th>
                                <th class="text-end">Approbation Super Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agents as $ag): ?>
                                <tr>
                                    <td><strong class="text-dark"><?php echo $ag['prenom'] . ' ' . $ag['nom']; ?></strong></td>
                                    <td><small class="text-muted"><?php echo $ag['email']; ?> (<?php echo $ag['telephone']; ?>)</small></td>
                                    <td><small class="fw-semibold text-primary"><?php echo $ag['centre_nom'] ?? 'Multi-Mairies'; ?></small></td>
                                    <td><span class="badge bg-secondary-subtle text-dark"><?php echo strtoupper($ag['role']); ?></span></td>
                                    <td>
                                        <?php if ($ag['statut_approbation'] === 'APPROUVE'): ?>
                                            <span class="badge bg-success text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-check me-1"></i> Approuvé</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-ban me-1"></i> Révoqué / En attente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <form action="dashboard_admin.php" method="POST" class="d-inline">
                                            <input type="hidden" name="action_agent" value="1">
                                            <input type="hidden" name="agent_id" value="<?php echo $ag['id']; ?>">
                                            <input type="hidden" name="statut_actuel" value="<?php echo $ag['statut_approbation']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $ag['statut_approbation'] === 'APPROUVE' ? 'btn-outline-danger' : 'btn-success'; ?> rounded-pill px-3 fw-bold">
                                                <?php echo $ag['statut_approbation'] === 'APPROUVE' ? 'Révoquer Accès' : 'Approuver Accès'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
