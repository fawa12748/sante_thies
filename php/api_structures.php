<?php
require 'config.php';

$conditions = [];
$params = [];

// On n'affiche que les structures actives (non désactivées par l'admin),
// comme dans api_quartiers.php, api_analyses.php et api_stats.php
$conditions[] = "COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";

// paramètre de l'URL => colonne réelle (s = structure, q = quartier qui la contient)
$filtres = [
    'type'     => 's.type',
    'commune'  => 's.commune',
    'quartier' => 's.quartier',
    'milieu'   => 'q.milieu'
];

foreach ($filtres as $param => $colonne) {
    $val = $_GET[$param] ?? '';
    if ($val !== '' && $val !== '*') {
        $conditions[] = "$colonne = :$param";
        $params[":$param"] = $val;
    }
}

// Le milieu (URBAIN / RURAL) est celui du quartier qui contient la structure
$sql = "SELECT DISTINCT ON (s.id)
               s.id, s.type, s.nom, s.commune, s.quartier, s.departem,
               q.milieu AS milieu, q.milieu AS type_milieu,
               ST_AsGeoJSON(ST_Transform(s.geom, 4326)) AS geometry
        FROM structure_sanitaire s
        LEFT JOIN quartiers q
               ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))";
if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY s.id";

$st = $pdo->prepare($sql);
$st->execute($params);

$features = [];
foreach ($st as $row) {
    $geom = json_decode($row['geometry']);
    unset($row['geometry']);
    $features[] = ["type" => "Feature", "properties" => $row, "geometry" => $geom];
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(["type" => "FeatureCollection", "features" => $features]);