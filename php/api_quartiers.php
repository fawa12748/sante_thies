<?php
# Connexion à la base de données
include_once('config.php');

# Filtres reçus depuis JavaScript (paramètre URL => colonne SQL)
$filtres = array(
    'commune'  => 'q.commune',
    'quartier' => 'q.quartier',
    'milieu'   => 'q.milieu'
);

$conditions = array();
$params = array();

foreach ($filtres as $param => $colonne) {
    $val = isset($_GET[$param]) ? $_GET[$param] : '';
    if (is_string($val) && $val !== '' && $val !== '*') {
        $conditions[] = "$colonne = :$param";
        $params[":$param"] = $val;
    }
}

# Quartiers + nombre de structures actives (LEFT JOIN pour garder les quartiers à 0)
$sql = "SELECT q.id, q.departement, q.commune, q.quartier, q.milieu, q.cav,
               COUNT(s.id) AS nb_structures,
               ST_AsGeoJSON(ST_Transform(q.geom, 4326)) AS geojson
        FROM quartiers q
        LEFT JOIN structure_sanitaire s
               ON ST_Within(ST_Transform(s.geom, 4326), ST_Transform(q.geom, 4326))
              AND COALESCE(s.statut::text, 'true') IN ('true', 't', '1')";
if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " GROUP BY q.id, q.departement, q.commune, q.quartier, q.milieu, q.cav, q.geom
          ORDER BY q.quartier";

try {
    $rs = $pdo->prepare($sql);
    $rs->execute($params);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-type: application/json');
    echo json_encode(array('erreur' => 'Erreur SQL.'));
    exit;
}

# Préparer une variable pour le formatage des données en Geojson
$geojson = array(
    'type'     => 'FeatureCollection',
    'features' => array()
);

# Formater les données de la requete en GEOJSON
while ($row = $rs->fetch(PDO::FETCH_ASSOC)) {
    $properties = $row;
    unset($properties['geojson']);
    $feature = array(
        'type'       => 'Feature',
        'geometry'   => json_decode($row['geojson'], true),
        'properties' => $properties
    );
    array_push($geojson['features'], $feature);
}

header('Content-type: application/json');
echo json_encode($geojson, JSON_NUMERIC_CHECK);
$pdo = NULL;
?>