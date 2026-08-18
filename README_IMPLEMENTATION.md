# 🇨🇲 Suivi Civil Cameroun (BUNEC) - Version PHP Pur & Autonome

Ce dossier **`implementation`** contient la version intégrale et autonome du projet **Suivi Civil Cameroun (BUNEC)** écrite en **PHP Pur (Native PHP)**, totalement indépendante de tout framework (sans Laravel, sans Composer, sans Artisan).

---

## 📂 Emplacement du Projet
`C:\Users\BUNEC\.gemini\antigravity\scratch\implementation`

---

## 📄 Structure des Fichiers PHP

- **`config.php`** : Fichier de configuration autonome, connexion PDO SQLite (`database.sqlite`), gestion des sessions, dictionnaire bilingue (FR/EN), détection des opérateurs mobiles et fonction d'audit des faits.
- **`header.php`** : En-tête HTML5 responsive, navigation avec Logo BUNEC, sélecteur bilingue 🇫🇷 FR / 🇬🇧 EN, mode sombre ☀️/🌙 et modale de guide visuel.
- **`footer.php`** : Pied de page officiel avec boutons flottants WhatsApp & Telegram et scripts de changement de thème.
- **`index.php`** : Page d'accueil avec formulaire de recherche rapide, statistiques dynamiques, cartes des services (Naissance, Mariage, Décès) et mention 100% Gratuit.
- **`suivi.php`** : Consultation de récépissé avec modale OTP (4 chiffres `4819`), progression 10 étapes, cloche d'abonnement aux notifications 🔔, détection des réseaux (MTN, Orange, Nexttel, Camtel) et carte d'orientation récépissé introuvable.
- **`reclamation.php`** : Formulaire de dépôt de pièces justificatives (Upload PDF, PNG, JPG jusqu'à 10 Mo) pour récépissé non reconnu ou procédure judiciaire avec géolocalisation administrative du Cameroun (10 Régions, 58 Départements, Mairies & Hôpitaux).
- **`rendez_vous.php`** : Prise de rendez-vous en mairie avec attribution automatique de guichet municipal par le système.
- **`rendez_vous_confirmation.php`** : Pass de rendez-vous imprimable avec code unique `RDV-2026-XXXXX`.
- **`login.php`** : Espace de connexion sécurisé acceptant l'identifiant `adminplacide` et vérifiant l'approbation/révocation des comptes agents.
- **`dashboard_admin.php`** : Tableau de bord de l'Administrateur Supervisant `adminplacide` avec boutons d'approbation et révocation d'agents, suivi en temps réel des demandes et traçabilité d'audit (`audit_logs`).
- **`dashboard_agent.php`** : Espace agent permettant la mise à jour des étapes de traitement des dossiers.
- **`logout.php`** : Déconnexion et fermeture de session.
- **`database.sqlite`** : Base de données pré-remplie avec tous les statuts, centres communaux & hospitaliers et utilisateurs.

---

## ⚡ Exécution & Hébergement

### 1. Lancement Rapide en Local / Réseau Wi-Fi :
Dans PowerShell / Terminal :
```powershell
$env:PATH = "C:\tools\php;" + $env:PATH
cd C:\Users\BUNEC\.gemini\antigravity\scratch\implementation
php -S 0.0.0.0:8010
```
- **Accès PC** : `http://127.0.0.1:8010/index.php`
- **Accès Smartphone** : `http://10.52.125.250:8010/index.php`

### 2. Déploiement sur n'importe quel Hébergeur Web (Apache / WAMP / XAMPP / cPanel / Hostinger / LWS / OVH) :
1. Copiez tous les fichiers du dossier `implementation` directement dans `public_html` ou `htdocs`.
2. Ouvrez votre domaine dans le navigateur. L'application s'exécute immédiatement !

---

## 🔑 Identifiants de Connexion :
- 👑 **Superviseur Administrateur** : `adminplacide` (ou `adminplacide@bunec.cm`) / Mot de passe : `rouge26R`
- 🏛 **Agent Yaoundé** : `agent.yaounde@suivicivil.cm` / Mot de passe : `Password2026!` (Approuvé)
- 🏛 **Agent Douala** : `agent.douala@suivicivil.cm` / Mot de passe : `Password2026!` (Approuvé)
- ⏳ **Agent Bafoussam** : `agent.bafoussam@suivicivil.cm` / Mot de passe : `Password2026!` (En Attente d'Approbation par `adminplacide`)
