<?php
require_once __DIR__ . '/header.php';

// Protection Stricte : Authentification Obligatoire avec Mot de Passe
if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash_error'] = "🔒 Authentification requise. Veuillez vous identifier avec vos identifiants professionnels.";
    header("Location: login.php?redirect=demandes_autorisations.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'agent';
$user_centre_id = $_SESSION['user_centre_id'] ?? 1;

// Traitement des actions (Demande d'autorisation par Agent ou Décision par Super Admin/Responsable)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'demander_permission' && $user_role === 'agent') {
        $permission_code = $_POST['permission_code'] ?? '';
        $commentaire = trim($_POST['commentaire_agent'] ?? '');

        if (!empty($permission_code)) {
            $stmtCheck = $pdo->prepare("SELECT id FROM autorisations_agents WHERE agent_id = ? AND permission_code = ? AND statut = 'EN_ATTENTE'");
            $stmtCheck->execute([$user_id, $permission_code]);
            if ($stmtCheck->fetch()) {
                $_SESSION['flash_error'] = "Une demande d'autorisation pour cette fonctionnalité est déjà en cours de traitement.";
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO autorisations_agents (agent_id, mairie_id, permission_code, statut, commentaire_agent, date_demande) VALUES (?, ?, ?, 'EN_ATTENTE', ?, datetime('now'))");
                $stmtIns->execute([$user_id, $user_centre_id, $permission_code, $commentaire]);

                log_audit($pdo, $user_id, 'DEMANDE_AUTORISATION', "Agent #{$user_id} a demandé l'autorisation: {$permission_code}");
                $_SESSION['flash_success'] = "Demande d'autorisation transmise avec succès au Super Administrateur.";
            }
        }
        header("Location: demandes_autorisations.php");
        exit;
    } elseif ($action === 'traiter_permission' && in_array($user_role, ['admin', 'responsable'])) {
        $demande_id = $_POST['autorisation_id'] ?? 0;
        $nouveau_statut = $_POST['nouveau_statut'] ?? 'EN_ATTENTE';
        $commentaire_admin = trim($_POST['commentaire_admin'] ?? '');

        $stmtUpd = $pdo->prepare("UPDATE autorisations_agents SET statut = ?, commentaire_admin = ?, valide_par_id = ?, date_decision = datetime('now') WHERE id = ?");
        $stmtUpd->execute([$nouveau_statut, $commentaire_admin, $user_id, $demande_id]);

        log_audit($pdo, $user_id, 'DECISION_AUTORISATION', "Demande d'autorisation #{$demande_id} passée au statut {$nouveau_statut} par utilisateur #{$user_id}");
        $_SESSION['flash_success'] = "La décision sur la demande d'autorisation a été enregistrée avec succès par le Super Administrateur.";
        header("Location: demandes_autorisations.php");
        exit;
    }
}

$permissions_catalog = [
    'ajout_demande' => 'Enregistrement de Nouvelle Demande',
    'consultation' => 'Consultation des Demandes',
    'modification' => 'Modification des Dossiers',
    'changement_statut' => 'Modification de Statut & Timeline',
    'validation' => 'Validation Officielle des Demandes',
    'rejet' => 'Rejet de Demande avec Motif',
    'documents' => 'Ajout & Gestion de Pièces Jointes',
    'affectation' => 'Affectation & Transfert de Dossiers',
    'stats' => 'Consultation des Statistiques & Rapports'
];

if ($user_role === 'admin') {
    $sqlAuth = "SELECT a.*, u.nom as agent_nom, u.prenom as agent_prenom, c.nom as mairie_nom FROM autorisations_agents a LEFT JOIN utilisateurs u ON a.agent_id = u.id LEFT JOIN centres c ON a.mairie_id = c.id ORDER BY a.date_demande DESC";
    $stmtAuth = $pdo->query($sqlAuth);
} elseif ($user_role === 'responsable') {
    $sqlAuth = "SELECT a.*, u.nom as agent_nom, u.prenom as agent_prenom, c.nom as mairie_nom FROM autorisations_agents a LEFT JOIN utilisateurs u ON a.agent_id = u.id LEFT JOIN centres c ON a.mairie_id = c.id WHERE a.mairie_id = ? ORDER BY a.date_demande DESC";
    $stmtAuth = $pdo->prepare($sqlAuth);
    $stmtAuth->execute([$user_centre_id]);
} else {
    $sqlAuth = "SELECT a.*, u.nom as agent_nom, u.prenom as agent_prenom, c.nom as mairie_nom FROM autorisations_agents a LEFT JOIN utilisateurs u ON a.agent_id = u.id LEFT JOIN centres c ON a.mairie_id = c.id WHERE a.agent_id = ? ORDER BY a.date_demande DESC";
    $stmtAuth = $pdo->prepare($sqlAuth);
    $stmtAuth->execute([$user_id]);
}
$autorisations = $stmtAuth->fetchAll();
?>

<div class="container py-5">
    <div class="mb-4">
        <?php if ($user_role === 'admin'): ?>
            <a href="dashboard_admin.php" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm"><i class="fa-solid fa-arrow-left me-2"></i> Espace Super Admin</a>
        <?php else: ?>
            <a href="dashboard_agent.php" class="btn btn-outline-secondary rounded-pill px-4 shadow-sm"><i class="fa-solid fa-arrow-left me-2"></i> Espace Agent</a>
        <?php endif; ?>
    </div>

    <!-- Header Module Autorisations -->
    <div class="card card-custom p-4 mb-4 border-0 text-white rounded-4 shadow-xl" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 60%, #007a3d 100%);">
        <div class="d-flex align-items-center gap-3">
            <img src="images/bunec_logo.png" alt="Logo BUNEC" class="bg-white p-2 rounded-circle shadow-md" style="width: 70px; height: 70px; object-fit: contain;">
            <div>
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1">Module d'Habilitation & Permissions</span>
                <h2 class="fw-bold brand-font mb-0 text-white">Habilitations des Agents & Contrôle d'Accès</h2>
                <p class="mb-0 text-light opacity-90 small">Supervision et validation des habilitations agents par le Super Administrateur.</p>
            </div>
        </div>
    </div>

    <!-- Section 1 : Formulaire de Demande d'Autorisation pour Agent -->
    <?php if ($user_role === 'agent'): ?>
        <div class="card border-0 shadow-sm rounded-4 bg-white p-4 mb-5">
            <h5 class="fw-bold brand-font text-primary mb-3"><i class="fa-solid fa-key me-2 text-warning"></i> Solliciter une Habilitation auprès du Super Admin</h5>
            <form action="demandes_autorisations.php" method="POST" class="row g-3">
                <input type="hidden" name="action" value="demander_permission">
                
                <div class="col-md-6">
                    <label class="form-label fw-bold text-dark">Fonctionnalité / Permission Souhaitée *</label>
                    <select name="permission_code" class="form-select form-select-lg bg-light" required>
                        <option value="">-- Sélectionnez une permission --</option>
                        <?php foreach ($permissions_catalog as $code => $label): ?>
                            <option value="<?php echo $code; ?>"><?php echo $label; ?> (<code><?php echo $code; ?></code>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold text-dark">Commentaire / Justification *</label>
                    <input type="text" name="commentaire_agent" class="form-control form-control-lg bg-light" placeholder="ex: Affectation au guichet des naissances..." required>
                </div>

                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-emerald btn-lg fw-bold px-5 rounded-pill shadow-md"><i class="fa-solid fa-paper-plane me-2"></i> Transmettre au Super Admin</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Section 2 : Tableau des Demandes d'Autorisations -->
    <div class="card border-0 shadow-sm rounded-4 bg-white p-4">
        <h5 class="fw-bold brand-font text-dark mb-3"><i class="fa-solid fa-list-check me-2 text-success"></i> Suivi des Demandes d'Habilitations</h5>
        
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Agent</th>
                        <th>Mairie</th>
                        <th>Permission Demandée</th>
                        <th>Date Demande</th>
                        <th>Statut</th>
                        <th>Justification Agent</th>
                        <?php if (in_array($user_role, ['admin', 'responsable'])): ?>
                            <th class="text-end">Décision Super Admin</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($autorisations)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Aucune demande d'autorisation enregistrée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($autorisations as $a): ?>
                            <tr>
                                <td><strong class="text-dark"><?php echo $a['agent_prenom'] . ' ' . $a['agent_nom']; ?></strong></td>
                                <td><small class="fw-semibold text-muted"><?php echo $a['mairie_nom']; ?></small></td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary fw-bold">
                                        <?php echo $permissions_catalog[$a['permission_code']] ?? $a['permission_code']; ?>
                                    </span>
                                </td>
                                <td><small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($a['date_demande'])); ?></small></td>
                                <td>
                                    <?php
                                    $st = $a['statut'];
                                    if ($st === 'APPROUVE') echo '<span class="badge bg-success text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-check me-1"></i> Approuvée</span>';
                                    elseif ($st === 'REFUSE') echo '<span class="badge bg-danger text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-xmark me-1"></i> Refusée</span>';
                                    elseif ($st === 'SUSPENDU') echo '<span class="badge bg-warning text-dark px-3 py-1 rounded-pill"><i class="fa-solid fa-pause me-1"></i> Suspendue</span>';
                                    elseif ($st === 'REVOQUE') echo '<span class="badge bg-dark text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-ban me-1"></i> Révoquée</span>';
                                    else echo '<span class="badge bg-secondary text-white px-3 py-1 rounded-pill"><i class="fa-solid fa-clock me-1"></i> En Attente</span>';
                                    ?>
                                </td>
                                <td><small class="text-muted"><?php echo htmlspecialchars($a['commentaire_agent']); ?></small></td>
                                
                                <?php if (in_array($user_role, ['admin', 'responsable'])): ?>
                                    <td class="text-end">
                                        <form action="demandes_autorisations.php" method="POST" class="d-inline-flex gap-1">
                                            <input type="hidden" name="action" value="traiter_permission">
                                            <input type="hidden" name="autorisation_id" value="<?php echo $a['id']; ?>">
                                            <button type="submit" name="nouveau_statut" value="APPROUVE" class="btn btn-sm btn-success rounded-circle" title="Approuver"><i class="fa-solid fa-check"></i></button>
                                            <button type="submit" name="nouveau_statut" value="REFUSE" class="btn btn-sm btn-danger rounded-circle" title="Refuser"><i class="fa-solid fa-xmark"></i></button>
                                            <button type="submit" name="nouveau_statut" value="REVOQUE" class="btn btn-sm btn-dark rounded-circle" title="Révoquer"><i class="fa-solid fa-ban"></i></button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
