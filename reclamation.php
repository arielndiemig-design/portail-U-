<?php
require_once __DIR__ . '/header.php';

$message_success = null;
$message_error = null;

$regions = [
    'Centre' => ['Mfoundi (Yaoundé)', 'Lekié', 'Mbalmayo / Nyong-et-So\'o', 'Haute-Sanaga', 'Mbam-et-Inoubou'],
    'Littoral' => ['Wouri (Douala)', 'Sanaga-Maritime (Edéa)', 'Moungo (Nkongsamba)', 'Nkam'],
    'Ouest' => ['Mifi (Bafoussam)', 'Hauts-Plateaux', 'Ndé (Bangangté)', 'Koung-Khe', 'Bamboutos (Mbouda)', 'Noun (Foumban)'],
    'Nord-Ouest' => ['Mezam (Bamenda)', 'Bui', 'Donga-Mantung', 'Menchum', 'Momo'],
    'Sud-Ouest' => ['Fako (Limbe/Buea)', 'Meme (Kumba)', 'Ndian', 'Manyu'],
    'Sud' => ['Mvila (Ebolowa)', 'Océan (Kribi)', 'Dja-et-Lobo (Sangmélima)', 'Vallee-du-Ntem'],
    'Nord' => ['Benoué (Garoua)', 'Mayo-Louti', 'Mayo-Rey', 'Faro'],
    'Extrême-Nord' => ['Diamaré (Maroua)', 'Logone-et-Chari (Kousseri)', 'Mayo-Kani', 'Mayo-Sava', 'Mayo-Tsanaga'],
    'Adamaoua' => ['Vina (Ngaoundéré)', 'Djérem', 'Faro-et-Déo', 'Mayo-Banyo', 'Mbéré'],
    'Est' => ['Lom-et-Djérem (Bertoua)', 'Boumba-et-Ngoko', 'Kadey', 'Haut-Nyong'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_declaration = strtoupper(trim($_POST['numero_declaration'] ?? ''));
    $nom_citoyen = trim($_POST['nom_citoyen'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $region = trim($_POST['region'] ?? 'Centre');
    $departement = trim($_POST['departement'] ?? '');
    $lieu_declaration = trim($_POST['lieu_declaration'] ?? '');
    $localite_centre = trim($_POST['localite_centre'] ?? '');
    $type_procedure = trim($_POST['type_procedure'] ?? 'RECUPERATION_NON_RECONNU');
    $description = trim($_POST['description'] ?? '');

    if (isset($_FILES['fichier_preuve']) && $_FILES['fichier_preuve']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['fichier_preuve']['tmp_name'];
        $fileName = $_FILES['fichier_preuve']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($fileExtension, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $newFileName = 'preuve_' . time() . '_' . rand(1000, 9999) . '.' . $fileExtension;
            $uploadFileDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $code_rec = 'REC-2026-' . rand(10000, 99999);

                $full_location = $lieu_declaration . (!empty($localite_centre) ? ' (' . $localite_centre . ')' : '');

                $stmt = $pdo->prepare("INSERT INTO reclamations (code_reclamation, numero_declaration, nom_citoyen, telephone, region, departement, lieu_declaration, type_procedure, fichier_preuve_path, fichier_original_name, statut, description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'SOUMIS', ?, datetime('now'), datetime('now'))");
                $stmt->execute([$code_rec, $numero_declaration, $nom_citoyen, $telephone, $region, $departement, $full_location, $type_procedure, $newFileName, $fileName, $description]);

                log_audit($pdo, null, 'RECLAMATION_CREEE', "Recours N° {$code_rec} soumis par {$nom_citoyen} pour le récépissé {$numero_declaration}");

                $message_success = "Votre recours N° <strong>{$code_rec}</strong> et la pièce justificative ont été transmis avec succès au BUNEC pour numérisation et vérification prioritaire !";
            } else {
                $message_error = "Une erreur est survenue lors de l'enregistrement du fichier de preuve.";
            }
        } else {
            $message_error = "Format de fichier non autorisé. Veuillez joindre un document PDF, PNG ou JPG.";
        }
    } else {
        $message_error = "Veuillez sélectionner un fichier numérisé (PDF ou Image du récépissé/attestation).";
    }
}

$numero_default = htmlspecialchars($_GET['numero_declaration'] ?? '');
$telephone_default = htmlspecialchars($_GET['telephone'] ?? '');
$localite_default = htmlspecialchars($_GET['localite_centre'] ?? '');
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
        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">
            <i class="fa-solid fa-file-shield me-1"></i> Dépôt de Pièces Justificatives & Recours Judiciaires
        </span>
        <h1 class="display-5 fw-extrabold brand-font mt-3 mb-2">Signalement & Dépôt de Preuves sur Récépissé Non Reconnu</h1>
        <p class="text-muted lead">Transmettez ci-dessous la copie numérisée (PDF ou Photo) de votre récépissé physique ou attestation d'accouchement pour numérisation prioritaire par le BUNEC.</p>
    </div>

    <?php if ($message_success): ?>
        <div class="alert alert-success p-4 rounded-4 shadow-sm mb-4 text-center">
            <i class="fa-solid fa-circle-check fs-1 mb-2"></i>
            <h5 class="fw-bold mb-1">Recours Transmis avec Succès !</h5>
            <p class="mb-0"><?php echo $message_success; ?></p>
        </div>
    <?php endif; ?>

    <?php if ($message_error): ?>
        <div class="alert alert-danger p-4 rounded-4 shadow-sm mb-4 text-center">
            <i class="fa-solid fa-triangle-exclamation fs-1 mb-2"></i>
            <h5 class="fw-bold mb-1">Erreur de Dépôt</h5>
            <p class="mb-0"><?php echo $message_error; ?></p>
        </div>
    <?php endif; ?>

    <!-- FORMULAIRE EN DISPOSITION VERTICALE DE HAUT EN BAS -->
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card card-custom p-4 p-md-5 border-0 shadow-xl bg-white">
                <form action="reclamation.php" method="POST" enctype="multipart/form-data" class="d-flex flex-column gap-3">
                    
                    <div>
                        <label class="form-label fw-bold text-dark mb-1">1. N° Déclaration / Récépissé Physique *</label>
                        <input type="text" name="numero_declaration" class="form-control form-control-lg bg-light font-monospace text-uppercase fw-bold" placeholder="ex: SC-2026-10001" value="<?php echo $numero_default; ?>" required>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">2. Nom & Prénom du Demandeur *</label>
                        <input type="text" name="nom_citoyen" class="form-control form-control-lg bg-light" placeholder="ex: Paul Biya Junior" required>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">3. Numéro de Téléphone (Cameroun) *</label>
                        <input type="text" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670809101" value="<?php echo $telephone_default; ?>" required>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">4. Nature du Recours *</label>
                        <select name="type_procedure" class="form-select form-select-lg bg-light" required>
                            <option value="RECUPERATION_NON_RECONNU" selected>Récépissé non reconnu dans le système</option>
                            <option value="PROCEDURE_JUDICIAIRE">Procédure Judiciaire / Jugement Supplétif</option>
                            <option value="RECTIFICATION_ACTE">Rectification ou Correction d'Acte d'État Civil</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">5. Région Administrative (Cameroun) *</label>
                        <select name="region" class="form-select form-select-lg bg-light" required>
                            <?php foreach (array_keys($regions) as $reg): ?>
                                <option value="<?php echo $reg; ?>">Région du <?php echo $reg; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">6. Département *</label>
                        <input type="text" name="departement" class="form-control form-control-lg bg-light" placeholder="ex: Mfoundi, Wouri, Mifi..." value="Mfoundi (Yaoundé)" required>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">7. Localité du Centre d'État Civil *</label>
                        <input type="text" name="localite_centre" class="form-control form-control-lg bg-light" placeholder="ex: Yaoundé 1er, Douala 1er, Bafoussam..." value="<?php echo $localite_default; ?>" required>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">8. Lieu de Déclaration / Centre d'État Civil ou Hospitalier *</label>
                        <input type="text" name="lieu_declaration" class="form-control form-control-lg bg-light" placeholder="ex: Mairie de Yaoundé 1er, Hôpital Laquintinie de Douala..." required>
                        <small class="text-muted"><i class="fa-solid fa-hospital text-danger me-1"></i> Renseignez la Mairie (Centre Communal) ou la Formation Sanitaire (Hôpital/Maternité).</small>
                    </div>

                    <div>
                        <div class="p-4 rounded-4 bg-light border border-2 border-dashed border-success text-center">
                            <i class="fa-solid fa-cloud-arrow-up text-success fs-1 mb-2"></i>
                            <h6 class="fw-bold text-dark mb-1">9. Joindre la Pièce Justificative / Preuve Numérisée *</h6>
                            <p class="text-muted small mb-3">PDF, PNG, JPG, JPEG (Max 10 Mo). Photo lisible du récépissé ou jugement supplétif.</p>
                            <input type="file" name="fichier_preuve" class="form-control form-control-lg bg-white" accept=".pdf,.png,.jpg,.jpeg" required>
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-bold text-dark mb-1">10. Explications / Détails complémentaires (Optionnel)</label>
                        <textarea name="description" class="form-control bg-light" rows="3" placeholder="Précisez la date approximative de déclaration ou la référence judiciaire..."></textarea>
                    </div>

                    <div class="pt-3 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                        <a href="suivi.php" class="btn btn-outline-secondary rounded-pill px-4 w-100 w-md-auto"><i class="fa-solid fa-arrow-left me-1"></i> Annuler</a>
                        <button type="submit" class="btn btn-emerald btn-lg px-5 rounded-pill fw-bold shadow-lg w-100 w-md-auto"><i class="fa-solid fa-paper-plane me-2"></i> Transmettre la Preuve au BUNEC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
