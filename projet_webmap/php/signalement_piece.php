<?php
// Affiche une pièce jointe d'un signalement. Réservé aux administrateurs et gestionnaires :
// le dossier uploads/signalements/ est fermé à l'accès direct (.htaccess).
require 'auth.php';

if (!estGestionnaire()) {
    http_response_code(403);
    exit('Accès refusé.');
}

$f = $_GET['f'] ?? '';
if (!is_string($f) || !preg_match('/^[a-f0-9]{24}\.(jpg|png|pdf)$/', $f)) {
    http_response_code(400);
    exit('Fichier invalide.');
}

$chemin = __DIR__ . '/../uploads/signalements/' . $f;
if (!is_file($chemin)) {
    http_response_code(404);
    exit('Fichier introuvable.');
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
$ext = pathinfo($f, PATHINFO_EXTENSION);

header('Content-Type: ' . $types[$ext]);
header('Content-Length: ' . filesize($chemin));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'");
header('Content-Disposition: inline; filename="' . $f . '"');
header('Cache-Control: private, max-age=0');
readfile($chemin);