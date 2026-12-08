<?php
require 'config.php';
require 'auth.php';

header('Content-Type: application/json; charset=utf-8');

// Réservé aux gestionnaires (appelée depuis ajout.php)
if (!estGestionnaire()) {
    http_response_code(403);
    echo json_encode(["erreur" => "Accès refusé"], JSON_UNESCAPED_UNICODE);
    exit;
}
// Libère le verrou de session : les requêtes suivantes ne sont pas bloquées
session_write_close();

$lng = filter_var($_GET['lng'] ?? '', FILTER_VALIDATE_FLOAT);
$lat = filter_var($_GET['lat'] ?? '', FILTER_VALIDATE_FLOAT);

if ($lng === false || $lat === false || $lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
    http_response_code(400);
    echo json_encode(["erreur" => "Coordonnées invalides."], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Le point est converti dans le SRID de la couche (et non l'inverse) :
    // l'index spatial est alors utilisé et la requête est quasi instantanée.
    $sql = "SELECT quartier, commune, milieu
            FROM quartiers
            WHERE ST_Within(
                ST_Transform(
                    ST_SetSRID(ST_MakePoint(CAST(:lng AS double precision), CAST(:lat AS double precision)), 4326),
                    Find_SRID('public', 'quartiers', 'geom')),
                geom)
            LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute([':lng' => $lng, ':lat' => $lat]);
    $q = $st->fetch();

    echo json_encode($q ? ["trouve" => true] + $q : ["trouve" => false], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('api_localiser : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(["erreur" => "Erreur lors de la localisation."], JSON_UNESCAPED_UNICODE);
}