<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

try {
    // Compter les nouveaux signalements
    $stmt = $pdo->query("SELECT COUNT(*) FROM signalements WHERE statut = 'nouveau'");
    $nbSignalements = $stmt->fetchColumn();
    
    // Compter les nouveaux messages de contact non lus
    $stmt2 = $pdo->query("SELECT COUNT(*) FROM messages_contact WHERE lu = false");
    $nbMessages = $stmt2->fetchColumn();
    
    echo json_encode([
        "signalements" => (int)$nbSignalements,
        "messages" => (int)$nbMessages,
        "total" => (int)$nbSignalements + (int)$nbMessages
    ]);
} catch (Exception $e) {
    echo json_encode(["signalements" => 0, "messages" => 0, "total" => 0]);
}
?>