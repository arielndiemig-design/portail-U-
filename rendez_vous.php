<?php
require_once __DIR__ . '/header.php';

$centres = $pdo->query("SELECT * FROM centres WHERE actif = 1")->fetchAll();
$demande_id = $_GET['demande_id'] ?? null;
$numero_declaration = $_GET['numero_declaration'] ?? '';
$localite_default = $_GET['localite'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_citoyen = trim($_POST['nom_citoyen'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $centre_id = $_POST['centre_id'] ?? null;
    $localite = trim($_POST['localite'] ?? '');
    $type_acte = $_POST['type_acte'] ?? 'Naissance';
    $date_rdv = $_POST['date_rdv'] ?? date('Y-m-d', strtotime('+2 days'));
    $creneau_horaire = $_POST['creneau_horaire'] ?? '09h00 - 10h30';
    $motif_visite = trim($_POST['motif_visite'] ?? '');

    // Attribution automatique de service par le système
    $service_attribue = "Service de l'État Civil - Guichet Naissances";
    if (str_contains(strtolower($type_acte), 'mariage')) {
        $service_attribue = "Service des Mariages - Guichet 02";
    } elseif (str_contains(strtolower($type_acte), 'décès') || str_contains(strtolower($type_acte), 'deces')) {
        $service_attribue = "Service Décès & Inhumations - Guichet 03";
    }

    if (!empty($localite)) {
        $service_attribue .= " ({$localite})";
    }

    $code_rdv = 'RDV-2026-' . rand(10000, 99999);

    $stmt = $pdo->prepare("INSERT INTO rendez_vous (code_rdv, demande_id, nom_citoyen, telephone, email, service_attribue, date_rdv, creneau_horaire, motif_visite, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now'), datetime('now'))");
    $stmt->execute([$code_rdv, $demande_id, $nom_citoyen, $telephone, $email, $service_attribue, $date_rdv, $creneau_horaire, $motif_visite]);

    $last_id = $pdo->lastInsertId();
    header("Location: rendez_vous_confirmation.php?id=" . $last_id);
    exit;
}
?>

<div class="container py-5">
    <div class="mb-4">
        <a href="index.php" class="btn btn-outline-secondary fw-semibold rounded-pill px-4 shadow-sm">
            <i class="fa-solid fa-arrow-left me-2"></i> Retour à l'accueil
        </a>
    </div>

    <div class="text-center max-w-2xl mx-auto mb-5">
        <div class="d-flex justify-content-center mb-3">
            <img src="images/bunec_logo.png" alt="Logo BUNEC" class="bg-white p-2 rounded-circle shadow-md" style="width: 85px; height: 85px; object-fit: contain;">
        </div>
        <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-bold">
            <i class="fa-solid fa-calendar-check me-1"></i> Guichet Municipal Interconnecté
        </span>
        <h1 class="display-5 fw-extrabold brand-font mt-3 mb-2">Prise de Rendez-vous en Mairie</h1>
        <p class="text-muted lead">Réservez votre créneau de passage au guichet municipal. Le système attribue automatiquement le service habilité selon le type d'acte.</p>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-custom p-4 p-md-5 border-0 shadow-xl bg-white">
                <form action="rendez_vous.php" method="POST">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Nom & Prénom *</label>
                            <input type="text" name="nom_citoyen" class="form-control form-control-lg bg-light" placeholder="ex: Paul Biya Junior" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Téléphone Cameroun *</label>
                            <input type="text" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670809101" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">Type d'Acte Concerné *</label>
                            <select name="type_acte" class="form-select form-select-lg bg-light" required>
                                <option value="Naissance" selected>Acte de Naissance</option>
                                <option value="Mariage">Acte de Mariage</option>
                                <option value="Décès">Acte de Décès</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">Localité de la Mairie / Commune *</label>
                            <input type="text" name="localite" class="form-control form-control-lg bg-light" placeholder="ex: Yaoundé 1er, Douala 1er..." value="<?php echo $localite_default; ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">Centre d'État Civil *</label>
                            <select name="centre_id" class="form-select form-select-lg bg-light" required>
                                <?php foreach ($centres as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo $c['nom']; ?> (<?php echo $c['commune']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Date Souhaitée du RDV *</label>
                            <input type="date" name="date_rdv" class="form-control form-control-lg bg-light" value="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Créneau Horaire *</label>
                            <select name="creneau_horaire" class="form-select form-select-lg bg-light" required>
                                <option value="08h00 - 09h30">08h00 - 09h30 (Matin)</option>
                                <option value="09h30 - 11h00" selected>09h30 - 11h00 (Matin)</option>
                                <option value="11h00 - 12h30">11h00 - 12h30 (Matin)</option>
                                <option value="13h30 - 15h00">13h30 - 15h00 (Après-midi)</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Motif / Remarques (Optionnel)</label>
                            <textarea name="motif_visite" class="form-control bg-light" rows="3" placeholder="Précisez le motif du déplacement au guichet municipal..."></textarea>
                        </div>
                    </div>

                    <div class="mt-5 d-flex justify-content-between align-items-center">
                        <a href="suivi.php" class="btn btn-outline-secondary rounded-pill px-4"><i class="fa-solid fa-arrow-left me-1"></i> Annuler</a>
                        <button type="submit" class="btn btn-emerald btn-lg px-5 rounded-pill fw-bold shadow-lg"><i class="fa-solid fa-check me-2"></i> Générer mon Pass RDV</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
