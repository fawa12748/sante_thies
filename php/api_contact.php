<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['erreur' => 'Méthode non autorisée']);
    exit;
}

// Récupérer et sécuriser les données
$donnees = json_decode(file_get_contents('php://input'), true);
$nom     = trim($donnees['nom'] ?? '');
$email   = trim($donnees['email'] ?? '');
$sujet   = trim($donnees['sujet'] ?? '');
$message = trim($donnees['message'] ?? '');

if (empty($nom) || empty($email) || empty($sujet) || empty($message)) {
    echo json_encode(['erreur' => 'Veuillez remplir tous les champs.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['erreur' => 'Adresse e-mail invalide.']);
    exit;
}

try {
    $sql = "INSERT INTO messages_contact (nom, email, sujet, message) VALUES (:nom, :email, :sujet, :message)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nom' => htmlspecialchars($nom),
        ':email' => htmlspecialchars($email),
        ':sujet' => htmlspecialchars($sujet),
        ':message' => htmlspecialchars($message)
    ]);
    
    echo json_encode(['succes' => 'Votre message a bien été envoyé ! Nous vous répondrons rapidement.']);
} catch (Exception $e) {
    echo json_encode(['erreur' => 'Erreur serveur. Impossible d\'envoyer le message.']);
}
?>