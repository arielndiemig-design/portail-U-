<?php
require_once __DIR__ . '/header.php';

// Statistiques depuis la base de données
$total_demandes = $pdo->query("SELECT COUNT(*) FROM demandes")->fetchColumn();
$total_centres = $pdo->query("SELECT COUNT(*) FROM centres WHERE actif = 1")->fetchColumn();
?>

<!-- Hero Section avec Gradient Tricolore & Logo BUNEC -->
<section class="hero-section text-center position-relative py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e40af 50%, #007a3d 100%); color: white;">
    <div class="container py-4">
        <div class="d-flex justify-content-center mb-3">
            <img src="images/bunec_logo.png" alt="Logo BUNEC Officiel" class="bg-white p-2 rounded-circle shadow-lg" style="width: 100px; height: 100px; object-fit: contain;">
        </div>
        <span class="badge bg-success text-white px-3 py-2 rounded-pill fw-bold mb-3 shadow-sm">
            <i class="fa-solid fa-gift me-1"></i> <?php echo __t('free_badge'); ?>
        </span>
        <h1 class="display-4 fw-extrabold brand-font mb-3 text-white">
            <?php echo __t('hero_title'); ?>
        </h1>
        <p class="lead max-w-2xl mx-auto mb-4 text-light opacity-90">
            <?php echo __t('hero_subtitle'); ?>
        </p>

        <!-- RUBRIQUE 1 : FORMULAIRE DE RECHERCHE EN DISPOSITION VERTICALE FLUIDE -->
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="card card-custom p-4 p-md-5 border-0 shadow-2xl bg-white text-dark rounded-4">
                    <div class="text-start mb-4 border-bottom pb-3">
                        <h4 class="fw-bold brand-font text-primary mb-1"><i class="fa-solid fa-search me-2 text-success"></i> Rubrique 1 : Consultation Directe de Récépissé</h4>
                        <p class="text-muted small mb-0">Renseignez vos informations de haut en bas pour vérifier l'état de votre dossier.</p>
                    </div>

                    <form action="suivi.php" method="GET" class="d-flex flex-column gap-3 text-start">
                        <div>
                            <label class="form-label fw-bold text-dark mb-1"><i class="fa-solid fa-phone me-1 text-primary"></i> 1. Numéro de Téléphone (Cameroun) *</label>
                            <input type="text" name="telephone" class="form-control form-control-lg bg-light" placeholder="ex: 670809101" value="670809101" required>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1"><i class="fa-solid fa-file-invoice me-1 text-success"></i> 2. N° Récépissé / Déclaration *</label>
                            <input type="text" name="numero_declaration" class="form-control form-control-lg bg-light text-uppercase font-monospace fw-bold" placeholder="ex: SC-2026-10001" value="SC-2026-10001" required>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark mb-1"><i class="fa-solid fa-location-dot me-1 text-warning"></i> 3. Localité du Centre d'État Civil *</label>
                            <input type="text" name="localite_centre" class="form-control form-control-lg bg-light" placeholder="ex: Yaoundé 1er, Douala 1er, Bafoussam..." value="Yaoundé 1er" required>
                        </div>

                        <div class="pt-2">
                            <button type="submit" class="btn btn-emerald btn-lg w-100 fw-bold py-3 text-uppercase shadow-md">
                                <i class="fa-solid fa-magnifying-glass me-2"></i> Lancer la Recherche du Dossier
                            </button>
                        </div>
                    </form>

                    <div class="mt-4 pt-3 border-top d-flex flex-column align-items-start gap-2 small text-start">
                        <span class="fw-bold text-muted"><i class="fa-solid fa-lightbulb text-warning me-1"></i> Raccourcis de démonstration :</span>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="suivi.php?telephone=670809101&numero_declaration=SC-2026-10001&localite_centre=Yaoundé 1er" class="badge bg-light text-primary border text-decoration-none p-2">SC-2026-10001 (Yaoundé 1er)</a>
                            <a href="suivi.php?telephone=690809101&numero_declaration=SC-2026-10002&localite_centre=Douala 1er" class="badge bg-light text-success border text-decoration-none p-2">SC-2026-10002 (Douala 1er)</a>
                            <a href="suivi.php?telephone=670809101&numero_declaration=SC-2026-99999&localite_centre=Bafoussam" class="badge bg-light text-danger border text-decoration-none p-2">SC-2026-99999 (Inexistant / Preuve)</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- EMPILLEMENT VERTICAL FLUIDE DE TOUTES LES RUBRIQUES -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9 rubrique-vertical-container">

            <!-- RUBRIQUE 2 : INFORMATION GRATUITÉ SERVICE BUNEC -->
            <div class="rubrique-card p-4 text-white shadow-lg" style="background: linear-gradient(135deg, #007a3d 0%, #1e40af 100%);">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-white text-success p-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; min-width: 60px;">
                            <i class="fa-solid fa-gift fs-2"></i>
                        </div>
                        <div>
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 2 : Information Officielle</span>
                            <h4 class="fw-bold brand-font text-white mb-0">Le Suivi des Actes d'État Civil est 100% Gratuit</h4>
                            <p class="mb-0 text-light opacity-90 small">Aucun frais supplémentaire ne peut être réclamé pour le suivi en ligne ou la réception des alertes SMS/WhatsApp/Telegram.</p>
                        </div>
                    </div>
                    <a href="rendez_vous.php" class="btn btn-warning text-dark fw-extrabold rounded-pill px-4 py-2 text-nowrap shadow-md align-self-start align-self-md-center">
                        <i class="fa-solid fa-calendar-plus me-2"></i> RDV Mairie
                    </a>
                </div>
            </div>

            <!-- RUBRIQUE 3 : INDICATEURS NATIONAUX BUNEC -->
            <div class="rubrique-card p-4 p-md-5 bg-white">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-primary-subtle text-primary fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 3 : Transparence & Performance</span>
                    <h4 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-chart-pie me-2 text-success"></i> Indicateurs du Réseau National d'État Civil</h4>
                </div>

                <div class="row g-3 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="text-primary fs-2 fw-bold brand-font"><?php echo number_format($total_demandes); ?></div>
                            <div class="text-muted small">Demandes Enregistrées</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="text-success fs-2 fw-bold brand-font"><?php echo number_format($total_centres); ?></div>
                            <div class="text-muted small">Mairies & Hôpitaux</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="text-warning fs-2 fw-bold brand-font">98.5%</div>
                            <div class="text-muted small">Satisfaction Citoyenne</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="text-info fs-2 fw-bold brand-font">48h</div>
                            <div class="text-muted small">Délai Moyen</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RUBRIQUE 4 : SERVICES D'ÉTAT CIVIL NUMÉRISÉS (EMPILLEMENT VERTICAL) -->
            <div class="rubrique-card p-4 p-md-5 bg-white">
                <div class="border-bottom pb-3 mb-4">
                    <span class="badge bg-success-subtle text-success fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 4 : Catalogue des Actes</span>
                    <h3 class="fw-bold brand-font text-dark mb-0"><i class="fa-solid fa-layer-group me-2 text-primary"></i> Services d'État Civil Numérisés</h3>
                </div>

                <div class="d-flex flex-column gap-3">
                    <!-- Acte de Naissance -->
                    <div class="p-4 rounded-4 bg-light border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary-subtle text-primary p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; min-width: 56px;">
                                <i class="fa-solid fa-baby fs-3"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold brand-font mb-1 text-dark">Acte de Naissance</h5>
                                <p class="text-muted small mb-0">Copie intégrale ou extrait d'acte de naissance enregistré à la Mairie ou en formation sanitaire (Hôpital/Maternité).</p>
                            </div>
                        </div>
                        <a href="suivi.php" class="btn btn-outline-primary rounded-pill fw-bold px-4 text-nowrap align-self-start align-self-md-center"><i class="fa-solid fa-magnifying-glass me-1"></i> Consulter</a>
                    </div>

                    <!-- Acte de Mariage -->
                    <div class="p-4 rounded-4 bg-light border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-success-subtle text-success p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; min-width: 56px;">
                                <i class="fa-solid fa-ring fs-3"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold brand-font mb-1 text-dark">Acte de Mariage</h5>
                                <p class="text-muted small mb-0">Certificat officiel célébrant l'union civile en mairie principale ou secondaire.</p>
                            </div>
                        </div>
                        <a href="suivi.php" class="btn btn-outline-success rounded-pill fw-bold px-4 text-nowrap align-self-start align-self-md-center"><i class="fa-solid fa-magnifying-glass me-1"></i> Consulter</a>
                    </div>

                    <!-- Acte de Décès -->
                    <div class="p-4 rounded-4 bg-light border d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning-subtle text-warning p-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; min-width: 56px;">
                                <i class="fa-solid fa-heart-crack fs-3"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold brand-font mb-1 text-dark">Acte de Décès</h5>
                                <p class="text-muted small mb-0">Déclaration officielle et copie intégrale d'acte de décès ou permis d'inhumer.</p>
                            </div>
                        </div>
                        <a href="suivi.php" class="btn btn-outline-warning text-dark rounded-pill fw-bold px-4 text-nowrap align-self-start align-self-md-center"><i class="fa-solid fa-magnifying-glass me-1"></i> Consulter</a>
                    </div>
                </div>
            </div>

            <!-- RUBRIQUE 5 : PRSISE DE RENDEZ-VOUS EN MAIRIE -->
            <div class="rubrique-card p-4 p-md-5 bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <span class="badge bg-info-subtle text-info fw-bold px-3 py-1 rounded-pill mb-1">Rubrique 5 : Passation Municipal</span>
                        <h4 class="fw-bold brand-font text-dark mb-1"><i class="fa-solid fa-calendar-check me-2 text-info"></i> Prise de Rendez-vous au Guichet Municipal</h4>
                        <p class="text-muted small mb-0">Réservez votre créneau de passage prioritaire dans la mairie de votre localité.</p>
                    </div>
                    <a href="rendez_vous.php" class="btn btn-emerald rounded-pill px-4 py-3 text-nowrap fw-bold shadow-md align-self-start align-self-md-center">
                        <i class="fa-solid fa-calendar-plus me-2"></i> Programmer un RDV Mairie
                    </a>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
