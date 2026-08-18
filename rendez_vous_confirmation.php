<?php
require_once __DIR__ . '/header.php';

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT r.*, d.numero_declaration FROM rendez_vous r LEFT JOIN demandes d ON r.demande_id = d.id WHERE r.id = ?");
$stmt->execute([$id]);
$rdv = $stmt->fetch();

if (!$rdv) {
    header("Location: index.php");
    exit;
}
?>

<div class="container py-5">
    <div class="mb-4">
        <a href="index.php" class="btn btn-outline-secondary fw-semibold rounded-pill px-4 shadow-sm">
            <i class="fa-solid fa-arrow-left me-2"></i> Retour à l'accueil
        </a>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-custom p-4 p-md-5 border-0 shadow-2xl rounded-4 text-center bg-white">
                <div class="d-flex justify-content-center mb-3">
                    <img src="images/bunec_logo.png" alt="Logo BUNEC" class="bg-white p-2 rounded-circle shadow-md" style="width: 85px; height: 85px; object-fit: contain;">
                </div>
                <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-bold mb-3 d-inline-block">
                    <i class="fa-solid fa-circle-check me-1"></i> Pass de Rendez-vous Confirmé
                </span>
                <h2 class="display-6 fw-extrabold brand-font text-dark mb-1">Pass de Passation au Guichet</h2>
                <p class="text-muted small mb-4">Présentez ce reçu physique ou numérique lors de votre arrivée à la mairie.</p>

                <!-- Pass Badge Details -->
                <div class="p-4 rounded-4 text-white text-start mb-4 shadow-lg" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 60%, #007a3d 100%);">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom border-light border-opacity-25">
                        <div>
                            <span class="badge bg-warning text-dark font-monospace fw-extrabold fs-5 px-3 py-2"><?php echo $rdv['code_rdv']; ?></span>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-white text-dark fw-bold">Statut : Confirmé</span>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <small class="text-light opacity-75 d-block">Nom du Citoyen :</small>
                            <span class="fw-bold text-white fs-5"><?php echo $rdv['nom_citoyen']; ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-light opacity-75 d-block">Téléphone :</small>
                            <span class="fw-bold text-white fs-5"><?php echo $rdv['telephone']; ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-light opacity-75 d-block">Service Attribué par le Système :</small>
                            <span class="fw-bold text-warning fs-6"><i class="fa-solid fa-building-columns me-1"></i> <?php echo $rdv['service_attribue']; ?></span>
                        </div>
                        <div class="col-md-6">
                            <small class="text-light opacity-75 d-block">Date & Créneau Horaire :</small>
                            <span class="fw-bold text-success fs-6"><i class="fa-solid fa-clock me-1"></i> <?php echo date('d/m/Y', strtotime($rdv['date_rdv'])); ?> (<?php echo $rdv['creneau_horaire']; ?>)</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-3">
                    <button onclick="window.print()" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold"><i class="fa-solid fa-print me-2"></i> Imprimer mon Pass</button>
                    <a href="index.php" class="btn btn-outline-secondary btn-lg rounded-pill px-4">Accueil</a>
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
