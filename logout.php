<?php
require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    log_audit($pdo, $_SESSION['user_id'], 'DECONNEXION', "Déconnexion de " . ($_SESSION['user_email'] ?? 'utilisateur'));
}

// Nettoyage propre des variables de session utilisateur sans détruire la langue ni la session
unset($_SESSION['user_id']);
unset($_SESSION['user_nom']);
unset($_SESSION['user_prenom']);
unset($_SESSION['user_email']);
unset($_SESSION['user_role']);
unset($_SESSION['user_centre_id']);

$_SESSION['flash_success'] = "Vous êtes déconnecté de l'espace administrateur. Vous avez basculé sur le portail public citoyen.";
header("Location: index.php");
exit;
