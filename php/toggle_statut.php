<?php
require 'config.php';
require 'auth.php';

// 1. Vérification stricte de l'admin
if (!estAdmin()) {
    http_response_code(403);
    die("Accès refusé.");
}

// 2. Méthode POST obligatoire
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin.php');
    exit;
}

// 3. Vérification du jeton CSRF (via votre fonction)
verifierCsrf();

// 4. Récupération des données
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
$statut_actuel_brut = $_POST['statut_actuel'] ?? '1';

// On convertit la valeur reçue en booléen fiable (accepte '1' ou 1)
$etait_actif = ($statut_actuel_brut === '1' || $statut_actuel_brut === 1);
$nouveau_statut = $etait_actif ? false : true; // On inverse

if ($id > 0) {
    try {
        // Cast explicite pour PostgreSQL (true/false en texte)
        $nouveau_texte = $nouveau_statut ? 'true' : 'false';
        
        $st = $pdo->prepare("UPDATE structure_sanitaire SET statut = CAST(:statut AS boolean) WHERE id = :id");
        $st->execute([
            ':statut' => $nouveau_texte, 
            ':id' => $id
        ]);

        if ($st->rowCount() === 0) {
            $_SESSION['message_succes'] = "Structure introuvable ou déjà à jour.";
        } else if ($nouveau_statut) {
            $_SESSION['message_succes'] = "La structure a été réactivée avec succès.";
        } else {
            $_SESSION['message_succes'] = "La structure a été désactivée avec succès.";
        }

    } catch (PDOException $e) {
        error_log('toggle_statut : ' . $e->getMessage());
        $_SESSION['message_succes'] = "Erreur SQL : le statut n'a pas pu être modifié.";
    }
}

// 5. Redirection vers le tableau de bord
header('Location: ../admin.php');
exit;
?>