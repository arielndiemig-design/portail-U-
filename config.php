<?php
/**
 * CONFIGURATION ET CONNEXION BASE DE DONNÉES SUIVI CIVIL CAMEROUN (BUNEC)
 * Compatibilité totale avec Hébergement Classique (Apache, cPanel) et Vercel Serverless
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Langue de l'application (Défaut : Français)
if (isset($_GET['lang'])) {
    $lang = strtolower($_GET['lang']);
    if (in_array($lang, ['fr', 'en'])) {
        $_SESSION['lang'] = $lang;
    }
}
$current_lang = $_SESSION['lang'] ?? 'fr';

// 2. Gestion de la Base de Données SQLite avec Failover Automatique Vercel / Cloud (/tmp/database.sqlite)
$db_filename = 'database.sqlite';
$root_db = __DIR__ . '/' . $db_filename;
$tmp_db = sys_get_temp_dir() . '/' . $db_filename;

// Sur Vercel / AWS Lambda, le système de fichier est en lecture seule (/var/task).
// On copie la base SQLite vers /tmp/database.sqlite pour autoriser les écriture d'actes et d'audit.
$active_db_path = $root_db;

if (!is_writable(__DIR__) || !is_writable($root_db) || (defined('VERCEL') || getenv('VERCEL'))) {
    if (!file_exists($tmp_db) || (file_exists($root_db) && filesize($root_db) > filesize($tmp_db))) {
        @copy($root_db, $tmp_db);
    }
    if (file_exists($tmp_db)) {
        $active_db_path = $tmp_db;
    }
}

try {
    $pdo = new PDO("sqlite:" . $active_db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("PRAGMA foreign_keys = ON;");
    $pdo->exec("PRAGMA journal_mode = WAL;");
} catch (PDOException $e) {
    // Si la création en écriture échoue, repli en mode temporaire
    try {
        $pdo = new PDO("sqlite:" . $tmp_db);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (PDOException $ex) {
        die("Erreur de connexion à la base de données : " . $ex->getMessage());
    }
}

// 3. Fonctions Utilitaires & Sécurité Super Admin
function is_super_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function check_user_permission($pdo, $permission_code) {
    if (is_super_admin()) return true;
    if (!isset($_SESSION['user_id'])) return false;

    $stmt = $pdo->prepare("SELECT id FROM autorisations_agents WHERE agent_id = ? AND permission_code = ? AND statut = 'APPROUVE'");
    $stmt->execute([$_SESSION['user_id'], $permission_code]);
    return (bool) $stmt->fetch();
}

function log_audit($pdo, $utilisateur_id, $action, $description = '') {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (utilisateur_id, action, description, ip_adresse, created_at) VALUES (?, ?, ?, ?, datetime('now'))");
        $stmt->execute([
            $utilisateur_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    } catch (\Throwable $e) {}
}

function detect_carrier_channels($phone) {
    $phone_clean = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone_clean) === 9 && substr($phone_clean, 0, 1) === '6') {
        $prefix = substr($phone_clean, 1, 2);
        $operator = 'Cameroun Mobile';
        if (in_array($prefix, ['70','71','72','73','74','75','76','77','78','79','80','55','56','57','58','59'])) {
            $operator = 'MTN Cameroon 🟡';
        } elseif (in_array($prefix, ['90','91','92','93','94','95','96','97','98','99','50','51','52','53','54'])) {
            $operator = 'Orange Cameroun 🟠';
        } elseif (in_array($prefix, ['60','61','62','63','64','65','66','67','68','69'])) {
            $operator = 'Nexttel Cameroun 🔴';
        }
        return [
            'operator' => $operator,
            'whatsapp' => true,
            'telegram' => true,
            'normalized' => '237' . $phone_clean
        ];
    }
    return null;
}

// 4. Dictionnaire de Traductions Bilingue FR / EN
$translations = [
    'fr' => [
        'site_title' => 'Suivi Civil Cameroun - Bureau National de l\'État Civil (BUNEC)',
        'hero_title' => 'Suivez vos démarches d\'état civil en ligne en toute simplicité',
        'hero_subtitle' => 'Un service moderne et gratuit du Bureau National de l\'État Civil pour le suivi transparent des actes de naissance, mariage et décès auprès des mairies du Cameroun.',
        'btn_recherche' => 'Consulter mon dossier',
        'btn_rendezvous' => 'Prendre rendez-vous en mairie',
        'btn_reclamation' => 'Soumettre une preuve / Réclamation',
        'gratuite_title' => 'Service Officiel 100% Gratuit',
        'gratuite_desc' => 'Le suivi en ligne de vos demandes d\'état civil sur la plateforme Suivi Civil est totalement gratuit. Aucun frais intermédiaire n\'est exigé par le BUNEC.',
        'footer_rights' => 'Tous droits réservés.',
        'footer_tagline' => 'Plateforme Nationale de Suivi des Actes d\'État Civil au Cameroun',
    ],
    'en' => [
        'site_title' => 'Suivi Civil Cameroon - National Civil Status Office (BUNEC)',
        'hero_title' => 'Track your civil status procedures online with ease',
        'hero_subtitle' => 'A modern and free service provided by the National Civil Status Office for transparent tracking of birth, marriage and death certificates across Cameroon municipal councils.',
        'btn_recherche' => 'Track my application',
        'btn_rendezvous' => 'Book municipal appointment',
        'btn_reclamation' => 'Submit proof / Claim',
        'gratuite_title' => '100% Free Official Service',
        'gratuite_desc' => 'Online tracking of your civil status applications on the Suivi Civil platform is completely free of charge. No intermediary fees are required by BUNEC.',
        'footer_rights' => 'All rights reserved.',
        'footer_tagline' => 'National Civil Status Certificate Tracking Platform in Cameroon',
    ]
];

function __t($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $translations['fr'][$key] ?? $key;
}
