<?php
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __t('site_title'); ?></title>
    <meta name="description" content="<?php echo __t('footer_tagline'); ?>">

    <!-- Google Fonts & Bootstrap 5 & FontAwesome 6 -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --cm-green: #007a3d;
            --cm-red: #ce1126;
            --cm-yellow: #fcd116;
            --primary-blue: #1e40af;
            --primary-blue-dark: #1e3a8a;
            --emerald-green: #007a3d;
            --light-bg: #f8fafc;
            --light-card-bg: #ffffff;
            --text-main: #1e293b;
            --card-shadow: 0 10px 25px -5px rgba(0, 122, 61, 0.08), 0 8px 10px -6px rgba(30, 64, 175, 0.05);
        }

        [data-bs-theme="dark"] {
            --light-bg: #0f172a;
            --light-card-bg: #1e293b;
            --text-main: #f8fafc;
            --card-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-main);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        h1, h2, h3, h4, .brand-font {
            font-family: 'Outfit', sans-serif;
        }

        .cameroon-bar {
            height: 5px;
            background: linear-gradient(90deg, var(--cm-green) 33.3%, var(--cm-red) 33.3% 66.6%, var(--cm-yellow) 66.6%);
        }

        .navbar-custom {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(12px);
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
            border-bottom: 2px solid rgba(0, 122, 61, 0.2);
            transition: background-color 0.3s ease;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        [data-bs-theme="dark"] .navbar-custom {
            background: rgba(15, 23, 42, 0.98);
            border-bottom: 2px solid rgba(0, 122, 61, 0.4);
        }

        .bunec-logo-img {
            height: 48px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
        }

        .brand-badge {
            background: linear-gradient(135deg, #007a3d, #1e40af);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 1.5rem;
        }

        [data-bs-theme="dark"] .brand-badge {
            background: linear-gradient(135deg, #10b981, #60a5fa);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Liens de navigation avec Icône au-dessus du texte (Disposition Verticale des Rubriques Citoyennes) */
        .nav-link-vertical {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 4px 14px !important;
            transition: all 0.25s ease;
            border-radius: 10px;
        }

        .nav-link-vertical i {
            font-size: 1.25rem;
            margin-bottom: 3px;
            transition: transform 0.2s ease;
        }

        .nav-link-vertical:hover {
            background-color: rgba(0, 122, 61, 0.08);
        }

        .nav-link-vertical:hover i {
            transform: translateY(-2px);
        }

        .btn-emerald {
            background-color: #007a3d;
            color: white;
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 24px;
            transition: all 0.3s ease;
        }
        .btn-emerald:hover {
            background-color: #00562b;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 122, 61, 0.3);
        }

        .rubrique-vertical-container {
            display: flex;
            flex-direction: column;
            gap: 1.75rem;
            width: 100%;
        }

        .rubrique-card {
            border: none;
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            background-color: var(--light-card-bg);
            color: var(--text-main);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }

        .rubrique-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px -5px rgba(0, 122, 61, 0.12);
        }

        .card-custom {
            border: none;
            border-radius: 18px;
            box-shadow: var(--card-shadow);
            background-color: var(--light-card-bg);
            color: var(--text-main);
            transition: all 0.3s ease;
        }

        [data-bs-theme="dark"] .card-custom, [data-bs-theme="dark"] .rubrique-card {
            background-color: #1e293b;
            color: #f8fafc;
            border: 1px solid rgba(255,255,255,0.08);
        }

        [data-bs-theme="dark"] .text-dark {
            color: #f8fafc !important;
        }
        [data-bs-theme="dark"] .bg-light {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        .theme-toggle-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(0,0,0,0.1);
            background: transparent;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        [data-bs-theme="dark"] .theme-toggle-btn {
            border-color: rgba(255,255,255,0.2);
            color: #fcd116;
        }
    </style>
</head>
<body>

    <!-- Bande Tricolore Cameroun -->
    <div class="cameroon-bar"></div>

    <!-- Navigation Navbar avec Rubriques Citoyennes & Entrées Espace Agent / Admin Séparées -->
    <nav class="navbar navbar-expand-lg navbar-custom sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <img src="images/bunec_logo.png" alt="Logo BUNEC Cameroun" class="bunec-logo-img">
                <div>
                    <span class="brand-badge brand-font">Suivi Civil</span>
                    <span class="badge bg-success text-white small ms-1" style="font-size: 10px;">BUNEC 🇨🇲</span>
                </div>
            </a>
            
            <div class="d-flex align-items-center gap-2 d-lg-none">
                <div class="btn-group btn-group-sm me-1">
                    <a href="?lang=fr" class="btn <?php echo $current_lang === 'fr' ? 'btn-success' : 'btn-outline-secondary'; ?> px-2">🇫🇷 FR</a>
                    <a href="?lang=en" class="btn <?php echo $current_lang === 'en' ? 'btn-primary' : 'btn-outline-secondary'; ?> px-2">🇬🇧 EN</a>
                </div>

                <button type="button" class="theme-toggle-btn" id="themeToggleMobile" title="Mode Sombre">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="navbarMain">
                <!-- Services Citoyens Uniquement sur le Menu Principal (Icône au-dessus du texte) -->
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 align-items-center">
                    <li class="nav-item">
                        <a class="nav-link nav-link-vertical text-dark" href="index.php">
                            <i class="fa-solid fa-house text-primary"></i>
                            <span>Accueil</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-vertical text-dark" href="suivi.php">
                            <i class="fa-solid fa-magnifying-glass text-success"></i>
                            <span>Consulter un dossier</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-vertical text-dark" href="reclamation.php">
                            <i class="fa-solid fa-file-arrow-up text-warning"></i>
                            <span>Dépôt de Preuves</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-vertical text-dark" href="rendez_vous.php">
                            <i class="fa-solid fa-calendar-plus text-info"></i>
                            <span>Rendez-vous Mairie</span>
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm me-2 rounded-pill overflow-hidden border">
                        <a href="?lang=fr" class="btn <?php echo $current_lang === 'fr' ? 'btn-success' : 'btn-light text-dark'; ?> px-3 fw-bold">🇫🇷 FR</a>
                        <a href="?lang=en" class="btn <?php echo $current_lang === 'en' ? 'btn-primary' : 'btn-light text-dark'; ?> px-3 fw-bold">🇬🇧 EN</a>
                    </div>

                    <button type="button" class="theme-toggle-btn d-none d-lg-flex" id="themeToggleDesktop" title="Mode Sombre">
                        <i class="fa-solid fa-moon" id="themeIcon"></i>
                    </button>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if (is_super_admin()): ?>
                            <a href="dashboard_admin.php" class="btn btn-warning text-dark fw-bold btn-sm rounded-pill px-3 shadow-sm"><i class="fa-solid fa-crown me-1"></i> Espace Super Admin</a>
                            <a href="portail_agent.php" class="btn btn-outline-success btn-sm rounded-pill px-3"><i class="fa-solid fa-desktop me-1"></i> Portail Agent</a>
                        <?php else: ?>
                            <a href="portail_agent.php" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm"><i class="fa-solid fa-desktop me-1"></i> Espace Agent Municipal</a>
                        <?php endif; ?>
                        <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3"><i class="fa-solid fa-power-off"></i></a>
                    <?php else: ?>
                        <!-- Accès Distincts : Espace Agent VS Espace Super Admin -->
                        <a href="login.php?type=agent" class="btn btn-emerald fw-bold px-3 btn-sm rounded-pill shadow-sm"><i class="fa-solid fa-desktop me-1"></i> Espace Agent</a>
                        <a href="login.php?type=admin" class="btn btn-outline-warning text-dark fw-bold px-3 btn-sm rounded-pill"><i class="fa-solid fa-crown me-1"></i> Super Admin</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <?php if (isset($_SESSION['flash_success'])): ?>
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="fa-solid fa-circle-check me-2"></i> <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['flash_error'])): ?>
            <div class="container mt-3">
                <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        <?php endif; ?>
