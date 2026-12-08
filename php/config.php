<?php
// Pour déboguer : enlève les // devant les deux lignes suivantes
// ini_set('display_errors', 1);
// error_reporting(E_ALL);

$host   = 'localhost';
$dbname = 'projet_webmap';
$dbuser = 'postgres';
$dbpass = 'awafaye';
$port   = 5432;

try {
    $conn = new PDO("pgsql:dbname=$dbname;host=$host;port=$port", $dbuser, $dbpass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    die("Erreur : connexion à la base de données impossible.");
}

// Alias utilisé par les API
$pdo = $conn;

// Transforme une requête SQL (avec une colonne "geometry") en GeoJSON
function featureCollection($pdo, $sql) {
    $features = [];
    foreach ($pdo->query($sql) as $row) {
        $geom = json_decode($row['geometry']);
        unset($row['geometry']);
        $features[] = ["type" => "Feature", "properties" => $row, "geometry" => $geom];
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(["type" => "FeatureCollection", "features" => $features]);
}