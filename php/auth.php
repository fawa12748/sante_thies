<?php
// Fichier de session et de sécurité.

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (!function_exists('estConnecte')) {
    function estConnecte() {
        return !empty($_SESSION['utilisateur']);
    }
}

if (!function_exists('estAdmin')) {
    function estAdmin() {
        return estConnecte() && ($_SESSION['role'] ?? '') === 'admin';
    }
}

if (!function_exists('estGestionnaire')) {
    function estGestionnaire() {
        return estConnecte() && in_array($_SESSION['role'] ?? '', ['admin', 'user']);
    }
}

if (!function_exists('exigerConnexion')) {
    function exigerConnexion($json = false) {
        if (!estConnecte()) {
            if ($json) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(["erreur" => "Connexion requise"], JSON_UNESCAPED_UNICODE);
                exit;
            }
            header('Location: login.php');
            exit;
        }
    }
}

if (!function_exists('csrfToken')) {
    function csrfToken() {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }
}

if (!function_exists('verifierCsrf')) {
    function verifierCsrf() {
        $t = $_POST['csrf'] ?? '';
        if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
            http_response_code(403);
            die('Requête invalide (CSRF). Retournez à la page précédente et rechargez-la.');
        }
    }
}
// Page de retour après une action (liste blanche : jamais d'URL libre)
if (!function_exists('urlRetour')) {
    function urlRetour() {
        return (($_POST['retour'] ?? '') === 'gestion') ? '../gestion.php' : '../admin.php';
    }
}
// --- FONCTION POUR L'HISTORIQUE (Ajoutée pour corriger l'erreur) ---
if (!function_exists('logAction')) {
    function logAction($pdo, $action, $details) {
        if (isset($_SESSION['utilisateur'])) {
            try {
                $stmt = $pdo->prepare("INSERT INTO historique (utilisateur, action, details) VALUES (?, ?, ?)");
                $stmt->execute([$_SESSION['utilisateur'], $action, $details]);
            } catch (Exception $e) {
                // On ignore l'erreur si la table n'existe pas encore
                // error_log("Erreur logAction: " . $e->getMessage());
            }
        }
    }
}
?>