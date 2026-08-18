<?php
/**
 * SCRIPT D'INITIALISATION ET MISE À JOUR DE LA BASE DE DONNÉES SUIVI CIVIL
 */

$db_file = __DIR__ . '/database.sqlite';

try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Mise à jour directe du mot de passe Super Admin vers suivi2DEV@
    $pwd_admin = password_hash('suivi2DEV@', PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE utilisateurs SET password = ? WHERE role = 'admin' OR email = 'adminplacide@bunec.cm'")->execute([$pwd_admin]);

    echo "Base de données mise à jour avec le mot de passe Super Admin suivi2DEV@ !\n";

} catch (PDOException $e) {
    echo "Erreur d'initialisation de la base de données : " . $e->getMessage() . "\n";
}
