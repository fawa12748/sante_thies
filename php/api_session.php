<?php
// État de la session courante (utilisé par index.html pour afficher le menu du compte).
// Ne renvoie aucune donnée sensible : seulement le login et le rôle.
require 'auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!estConnecte()) {
    echo json_encode(["connecte" => false]);
    exit;
}

echo json_encode([
    "connecte"    => true,
    "utilisateur" => (string)($_SESSION['utilisateur'] ?? ''),
    "role"        => (string)($_SESSION['role'] ?? '')
], JSON_UNESCAPED_UNICODE);