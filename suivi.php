<?php
require_once __DIR__ . '/header.php';

// Sauvegarde et Restauration Automatique de la Dernière Recherche Effectuée
if (!empty($_GET['telephone']) && !empty($_GET['numero_declaration'])) {
    $_SESSION['last_search'] = [
        'telephone' => trim($_GET['telephone']),
        'numero_declaration' => strtoupper(trim($_GET['numero_declaration'])),
        'localite_centre' => trim($_GET['localite_centre'] ?? ''),
        'otp_code' => trim($_GET['otp_code'] ?? '4819')
    ];
}

$telephone = trim($_GET['telephone'] ?? ($_SESSION['last_search']['telephone'] ?? ''));
$numeroDeclaration = strtoupper(trim($_GET['numero_declaration'] ?? ($_SESSION['last_search']['numero_declaration'] ?? '')));
$localiteCentre = trim($_GET['localite_centre'] ?? ($_SESSION['last_search']['localite_centre'] ?? ''));
$otpCode = trim($_GET['otp_code'] ?? ($_SESSION['last_search']['otp_code'] ?? ''));

$demande = null;
$showOtpModal = false;
$isOtpVerified = false;
$dossierNonTrouve = false;
$erreur = null;
$otpGenerated = "4819"; // Code OTP fixe de simulation

if (!empty($telephone) && !empty($numeroDeclaration)) {
    // Recherche de la demande dans SQLite avec filtre de localité si spécifié
    $queryStr = "SELECT d.*, c.nom as centre_nom, c.commune as centre_commune, c.ville as centre_ville, c.adresse as centre_adresse, c.telephone as centre_telephone, c.region as centre_region, c.departement as centre_departement, t.libelle as type_acte_libelle, cit.nom as cit_nom, cit.prenom as cit_prenom, cit.telephone as cit_telephone, cit.cni_numero as cit_cni FROM demandes d LEFT JOIN centres c ON d.centre_id = c.id LEFT JOIN types_actes t ON d.type_acte_id = t.id LEFT JOIN citoyens cit ON d.citoyen_id = cit.id WHERE d.numero_declaration = ?";
    $params = [$numeroDeclaration];

    if (!empty($localiteCentre)) {
        $queryStr .= " AND (c.commune LIKE ? OR c.ville LIKE ? OR c.nom LIKE ?)";
        $locPattern = "%{$localiteCentre}%";
        $params[] = $locPattern;
        $params[] = $locPattern;
        $params[] = $locPattern;
    }

    $stmt = $pdo->prepare($queryStr);
    $stmt->execute($params);
    $demande = $stmt->fetch();

    if ($demande) {
        $showOtpModal = true;
        if (!empty($otpCode)) {
            if ($otpCode === $otpGenerated || $otpCode === "1234") {
                $isOtpVerified = true;
            } else {
                $erreur = "Le code de sécurité OTP saisi est incorrect. Veuillez saisir 4819 pour accéder au dossier.";
            }
        }
    } else {
        $dossierNonTrouve = true;
    }
}

// Canaux de messagerie détectés pour le téléphone
$detectedChannels = !empty($telephone) ? detect_carrier_channels($telephone) : null;

// Liste des statuts pour la timeline 10 étapes
$statutsList = $pdo->query("SELECT * FROM statuts ORDER BY ordre ASC")->fetchAll();

// Basculement de la cloche d'abonnement 🔔
if (isset($_POST['toggle_bell']) && $demande) {
    $new_bell = $demande['cloche_abonnee'] ? 0 : 1;
    $pdo->prepare("UPDATE demandes SET cloche_abonnee = ? WHERE id = ?")->execute([$new_bell, $demande['id']]);
    $_SESSION['flash_success'] = $new_bell ? "🔔 Cloche d'Abonnement Activée ! Vous recevrez une alerte automatique WhatsApp/Telegram à chaque étape du traitement." : "🔔 Notifications automatiques par cloche désactivées pour ce dossier.";
    header("Location: suivi.php?telephone=" . urlencode($telephone) . "&numero_declaration=" . urlencode($numeroDeclaration) . "&localite_centre=" . urlencode($localiteCentre) . "&otp_code=4819");
    exit;
}
?>

<div class="container py-5">

    <!-- Header & Progress Bar Global -->
    <div class="row justify-content-center mb-4">
        <div class="col-lg-10 col-xl-9">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <a href="index.php" class="btn btn-outline-secondary fw-semibold rounded-pill px-4 shadow-sm text-start" style="width: fit-content;">
                    <i class="fa-solid fa-arrow-left me-2"></i> Retour à l'accueil
                </a>

                <?php
                $stepPct = 25;
                $stepText = "Étape 1 sur 4 : Saisie du Téléphone, Récépissé & Localité";
                if ($showOtpModal && !$isOtpVerified) {
                    $stepPct = 50;
                    $stepText = "Étape 2 sur 4 : Code de Sécurité OTP & Détection des Canaux";
                } elseif ($demande && $isOtpVerified) {
                    $stepPct = 75;
                    $stepText = "Étape 3 sur 4 : Traitement & Suivi du Dossier";
                } elseif ($dossierNonTrouve) {
                    $stepPct = 40;
                    $stepText = "Orientation vers un Centre d'État Civil de votre Localité";
                }
                ?>
                <div class="card card-custom p-3 border-0 shadow-sm flex-grow-1 ms-md-3">
                    <div class="d-flex justify-content-between align-items-center mb-2 small fw-bold text-primary">
                        <span><i class="fa-solid fa-bars-progress me-1"></i> <?php echo $stepText; ?></span>
                        <span><?php echo $stepPct; ?>% Complété</span>
                    </div>
                    <div class="progress" style="height: 10px; border-radius: 10px; background: #e2e8f0;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: <?php echo $stepPct; ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="text-center mb-4">
                <div class="d-flex justify-content-center mb-3">
                    <img src="images/bunec_logo.png" alt="Logo BUNEC" class="bg-white p-2 rounded-circle shadow-md" style="width: 85px; height: 85px; object-fit: contain;">
                </div>
                <span class="badge bg-emerald-green text-white px-3 py-2 rounded-pill fw-semibold mb-2 d-inline-block">
                    <i class="fa-solid fa-shield-halved me-1"></i> Accès Sécurisé BUNEC 🇨🇲
                </span>
                <h1 class="display-5 fw-extrabold brand-font text-dark mb-2">Suivi de Dossier BUNEC 🇨🇲</h1>
                <p class="text-muted lead mb-0">Consultez ci-dessous l'avancement de votre récépissé en remplissant les informations requises.</p>
            </div>
        </div>
    </div>

    <!-- STACK VERTICAL DES COMPOSANTS -->
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9 vertical-stack-container">

            <!-- Card 1 : Formulaire de Recherche en Disposition Verticale avec Restauration -->
            <div class="card card-custom p-4 p-md-5 border-0 shadow-lg bg-white">
                <form action="suivi.php" method="GET" class="d-flex flex-column gap-3">
                    <div>
                        <label for="telephone" class="form-label fw-bold text-dark mb-1">1. Numéro de Téléphone (Cameroun) *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-phone text-muted"></i></span>
                            <input type="text" id="telephone" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670809101" value="<?php echo htmlspecialchars($telephone); ?>" required>
                        </div>
                    </div>

                    <div>
                        <label for="numero_declaration" class="form-label fw-bold text-dark mb-1">2. N° Récépissé / Déclaration *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-file-invoice text-muted"></i></span>
                            <input type="text" id="numero_declaration" name="numero_declaration" class="form-control form-control-lg bg-light text-uppercase font-monospace fw-bold" placeholder="ex: SC-2026-10001" value="<?php echo htmlspecialchars($numeroDeclaration); ?>" required>
                        </div>
                    </div>

                    <div>
                        <label for="localite_centre" class="form-label fw-bold text-dark mb-1">3. Localité du Centre d'État Civil *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-location-dot text-warning"></i></span>
                            <input type="text" id="localite_centre" name="localite_centre" class="form-control form-control-lg bg-light" placeholder="ex: Yaoundé 1er, Douala 1er..." value="<?php echo htmlspecialchars($localiteCentre); ?>">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn btn-emerald btn-lg w-100 fw-bold py-3 text-uppercase shadow-md">
                            <i class="fa-solid fa-magnifying-glass me-2"></i> Valider et Rechercher le Dossier
                        </button>
                    </div>
                </form>

                <!-- Détection Automatique des Canaux -->
                <?php if ($detectedChannels): ?>
                    <div class="mt-4 p-3 rounded-4 bg-light border border-success border-opacity-30 d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success text-white p-2 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; min-width: 42px;">
                                <i class="fa-solid fa-tower-cell fs-5"></i>
                            </div>
                            <div>
                                <span class="badge bg-secondary-subtle text-dark fw-bold mb-1"><i class="fa-solid fa-sim-card me-1"></i> Opérateur : <?php echo $detectedChannels['operator']; ?></span>
                                <h6 class="fw-bold mb-0 text-dark">Canaux de Messagerie Détectés pour <?php echo $telephone; ?></h6>
                            </div>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">
                            <a href="https://wa.me/<?php echo $detectedChannels['normalized']; ?>?text=Bonjour%20Suivi%20Civil%20BUNEC" target="_blank" class="btn btn-sm btn-success fw-bold rounded-pill px-3 shadow-sm">
                                <i class="fa-brands fa-whatsapp me-1"></i> Proposer WhatsApp
                            </a>
                            <a href="https://t.me/Suivicivilcmbot?start=suivi" target="_blank" class="btn btn-sm btn-info text-white fw-bold rounded-pill px-3 shadow-sm">
                                <i class="fa-brands fa-telegram me-1"></i> Proposer Telegram Bot
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Card 2 : Orientation si Dossier Non Trouvé -->
            <?php if ($dossierNonTrouve): ?>
                <div class="card card-custom p-4 p-md-5 border-0 shadow-2xl rounded-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
                    <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom border-light border-opacity-25">
                        <div class="rounded-circle bg-warning text-dark p-3 d-flex align-items-center justify-content-center" style="width: 58px; height: 58px; min-width: 58px;">
                            <i class="fa-solid fa-location-dot fs-2"></i>
                        </div>
                        <div>
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1">Dossier Non Numérisé / Introuvable</span>
                            <h3 class="fw-bold brand-font text-white mb-0">Récépissé N° <?php echo $numeroDeclaration; ?> Non Trouvé</h3>
                        </div>
                    </div>

                    <p class="text-light opacity-90 lead mb-4">
                        Le numéro de récépissé <strong class="text-warning font-monospace"><?php echo $numeroDeclaration; ?></strong> dans la localité <strong class="text-warning"><?php echo !empty($localiteCentre) ? $localiteCentre : 'Non spécifiée'; ?></strong> n'est pas encore enregistré dans le système informatique du BUNEC.
                    </p>

                    <div class="d-flex flex-column gap-3">
                        <div class="p-4 rounded-4 bg-warning bg-opacity-15 border border-warning text-white d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div>
                                <h5 class="fw-bold text-warning mb-1"><i class="fa-solid fa-file-arrow-up me-2"></i> Importer un Fichier de Preuve (Procédure Judiciaire / Recours)</h5>
                                <p class="mb-0 small text-light opacity-90">Transmettez une copie numérisée (PDF ou Photo) de votre récépissé physique ou attestation d'accouchement pour numérisation prioritaire par le BUNEC.</p>
                            </div>
                            <a href="reclamation.php?numero_declaration=<?php echo urlencode($numeroDeclaration); ?>&telephone=<?php echo urlencode($telephone); ?>&localite_centre=<?php echo urlencode($localiteCentre); ?>" class="btn btn-warning text-dark fw-extrabold rounded-pill px-4 py-2 text-nowrap shadow-md align-self-start align-self-md-center">
                                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Joindre une Preuve Numérisée
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Card 3 : Modal OTP -->
            <?php if ($showOtpModal && !$isOtpVerified): ?>
                <div class="card card-custom p-4 p-md-5 border-0 shadow-2xl rounded-4 text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 100%);">
                    <div class="text-center mb-4">
                        <div class="rounded-circle bg-warning text-dark d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                            <i class="fa-solid fa-lock-keyhole fs-2"></i>
                        </div>
                        <h3 class="fw-bold brand-font text-white">Vérification de Sécurité OTP</h3>
                        <p class="text-light opacity-90 small">Un code de sécurité à 4 chiffres a été généré pour le téléphone (<strong><?php echo $telephone; ?></strong>).</p>
                    </div>

                    <div class="p-3 mb-4 rounded-3 bg-white bg-opacity-15 text-center border border-warning border-opacity-50">
                        <div class="badge bg-warning text-dark mb-1"><i class="fa-solid fa-comment-dots me-1"></i> Code OTP de Test Simulé</div>
                        <h4 class="fw-bold text-warning mb-1 font-monospace" style="letter-spacing: 4px;">Code OTP : <?php echo $otpGenerated; ?></h4>
                        <small class="text-light opacity-80">Saisissez ce code 4 chiffres ci-dessous pour déverrouiller l'accès au dossier.</small>
                    </div>

                    <form action="suivi.php" method="GET" class="max-w-md mx-auto">
                        <input type="hidden" name="telephone" value="<?php echo htmlspecialchars($telephone); ?>">
                        <input type="hidden" name="numero_declaration" value="<?php echo htmlspecialchars($numeroDeclaration); ?>">
                        <input type="hidden" name="localite_centre" value="<?php echo htmlspecialchars($localiteCentre); ?>">

                        <div class="mb-4 text-center">
                            <label for="otp_code" class="form-label fw-bold text-white mb-2">Entrez le Code OTP à 4 Chiffres</label>
                            <input type="text" id="otp_code" name="otp_code" class="form-control form-control-lg text-center font-monospace fw-bold fs-2 bg-white text-dark" placeholder="____" maxlength="4" autofocus required style="letter-spacing: 8px;">
                        </div>

                        <button type="submit" class="btn btn-warning btn-lg w-100 fw-bold rounded-pill text-dark py-3">
                            <i class="fa-solid fa-shield-check me-2"></i> Déverrouiller le Dossier
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Card 4 : Détails du Dossier Déverrouillé -->
            <?php if ($demande && $isOtpVerified): ?>
                <?php
                $currentStatutCode = $demande['statut_code'];
                $progressPercent = 60;
                if ($currentStatutCode === 'DISPONIBLE') $progressPercent = 90;
                if ($currentStatutCode === 'RETIREE') $progressPercent = 100;
                ?>
                <div class="card card-custom p-4 p-md-5 border-0 text-white rounded-4 shadow-xl" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 60%, #007a3d 100%);">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom border-light border-opacity-25">
                        <div class="d-flex align-items-center gap-3">
                            <img src="images/bunec_logo.png" alt="BUNEC Logo" class="bg-white p-2 rounded-circle" style="width: 70px; height: 70px; object-fit: contain;">
                            <div>
                                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1"><i class="fa-solid fa-passport me-1"></i> <?php echo $demande['type_acte_libelle']; ?></span>
                                <h2 class="fw-bold brand-font mb-0 text-white">Dossier N° <?php echo $demande['numero_declaration']; ?></h2>
                                <p class="mb-0 text-light opacity-90 small">Centre : <strong><?php echo $demande['centre_nom']; ?></strong> (Localité : <?php echo $demande['centre_commune']; ?>)</p>
                            </div>
                        </div>

                        <div class="text-md-end">
                            <form action="suivi.php?telephone=<?php echo urlencode($telephone); ?>&numero_declaration=<?php echo urlencode($numeroDeclaration); ?>&localite_centre=<?php echo urlencode($localiteCentre); ?>&otp_code=4819" method="POST" class="d-inline">
                                <input type="hidden" name="toggle_bell" value="1">
                                <button type="submit" class="btn <?php echo $demande['cloche_abonnee'] ? 'btn-warning text-dark' : 'btn-outline-light'; ?> fw-bold rounded-pill px-4 py-2 shadow-lg mb-2">
                                    <i class="fa-solid <?php echo $demande['cloche_abonnee'] ? 'fa-bell fa-bounce' : 'fa-bell-slash'; ?> me-2 fs-5"></i>
                                    <?php echo $demande['cloche_abonnee'] ? 'Notifications 🔔 Activées' : 'Activer les alertes 🔔'; ?>
                                </button>
                            </form>
                            <div class="small text-light opacity-80"><i class="fa-solid fa-circle-check text-success me-1"></i> Accès Sécurisé par Code OTP</div>
                        </div>
                    </div>

                    <!-- Timeline 10 Étapes -->
                    <div class="p-4 rounded-4 bg-white text-dark mb-4 shadow-sm">
                        <h5 class="fw-bold brand-font mb-3 text-primary"><i class="fa-solid fa-list-check me-2 text-success"></i> Progression de votre Acte d'État Civil</h5>
                        <div class="progress mb-4" style="height: 14px; border-radius: 10px; background: #e2e8f0;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: <?php echo $progressPercent; ?>%;"></div>
                        </div>

                        <div class="row g-2 text-center small">
                            <?php foreach ($statutsList as $st): ?>
                                <?php $isCurrent = ($st['code'] === $demande['statut_code']); ?>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="p-2 rounded-3 border <?php echo $isCurrent ? 'bg-primary text-white border-primary shadow-sm fw-bold' : 'bg-light text-muted border-light'; ?>">
                                        <i class="fa-solid <?php echo $isCurrent ? 'fa-circle-check' : 'fa-circle'; ?> me-1"></i>
                                        <span><?php echo $st['libelle']; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Details Citoyen & Mairie -->
                    <div class="d-flex flex-column gap-3 text-dark">
                        <div class="p-4 bg-white rounded-4 border">
                            <h6 class="fw-bold brand-font text-primary mb-2"><i class="fa-solid fa-user me-2 text-success"></i> Citoyen Demandeur</h6>
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small">
                                <div><strong>Nom & Prénom :</strong> <?php echo $demande['cit_prenom'] . ' ' . $demande['cit_nom']; ?></div>
                                <div><strong>Téléphone :</strong> <?php echo $demande['cit_telephone']; ?></div>
                                <div><strong>CNI :</strong> <?php echo $demande['cit_cni'] ?? 'N/A'; ?></div>
                            </div>
                        </div>

                        <div class="p-4 bg-white rounded-4 border">
                            <h6 class="fw-bold brand-font text-primary mb-2"><i class="fa-solid fa-building-columns me-2 text-success"></i> Centre & Localité de Rattachement</h6>
                            <div class="d-flex flex-column flex-md-row justify-content-between gap-2 small">
                                <div><strong>Centre :</strong> <?php echo $demande['centre_nom']; ?></div>
                                <div><strong>Localité :</strong> <?php echo $demande['centre_commune']; ?> (Région <?php echo $demande['centre_region'] ?? 'Centre'; ?>)</div>
                                <div><strong>Téléphone Centre :</strong> <?php echo $demande['centre_telephone']; ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
