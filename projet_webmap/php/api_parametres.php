<?php
// Paramètres publics de l'application (lecture seule, sans connexion) :
// utilisés par la carte (position de départ) et par js/theme.js (thème sombre, langue).
require 'config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$defauts = [
    'app_nom' => 'Géoportail Sanitaire · Thiès', 'app_email' => '', 'app_tel' => '', 'app_adresse' => '',
    'map_lat' => '14.79', 'map_lng' => '-16.93', 'map_zoom' => '13', 'theme_sombre' => '0',
    'langue' => 'fr',
];
$res = $defauts;
try {
    $st = $pdo->query("SELECT cle, valeur FROM parametres");
    foreach ($st->fetchAll() as $r) {
        if (array_key_exists($r['cle'], $defauts)) { $res[$r['cle']] = (string)$r['valeur']; }
    }
} catch (Throwable $e) { /* table absente : valeurs par défaut */ }

// Sécurité : seules les langues connues sont renvoyées
if (!in_array($res['langue'], ['fr', 'en'], true)) { $res['langue'] = 'fr'; }

echo json_encode($res, JSON_UNESCAPED_UNICODE);