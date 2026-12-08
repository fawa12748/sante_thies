<?php
// Sauvegarde SQL des structures sanitaires (réservé à l'administrateur).
require 'php/config.php';
require 'php/auth.php';

if (!estAdmin()) {
    http_response_code(403);
    die("Accès refusé.");
}

date_default_timezone_set('Africa/Dakar');
$nomFichier = 'sauvegarde_sante_thies_' . date('Y-m-d_H-i') . '.sql';

function sqlVal($pdo, $v) {
    if ($v === null)   { return 'NULL'; }
    if (is_bool($v))   { return $v ? 'TRUE' : 'FALSE'; }
    if (is_int($v) || is_float($v)) { return (string)$v; }
    return $pdo->quote((string)$v);
}

try {
    $st = $pdo->query("SELECT *, ST_AsEWKT(geom) AS geom_ewkt FROM structure_sanitaire ORDER BY id");
    $lignes = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('export_sql : ' . $e->getMessage());
    http_response_code(500);
    die("Erreur lors de la génération de la sauvegarde.");
}

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nomFichier . '"');

echo "-- Sauvegarde de la base de données - Santé Thiès\n";
echo "-- Généré le " . date('d/m/Y à H:i') . " - " . count($lignes) . " structure(s)\n";
echo "-- Pour restaurer sur une base existante, décommentez la ligne suivante :\n";
echo "-- TRUNCATE TABLE structure_sanitaire CASCADE;\n\n";
echo "BEGIN;\n";

foreach ($lignes as $row) {
    $ewkt = $row['geom_ewkt'];
    unset($row['geom'], $row['geom_ewkt']);

    $cols = [];
    $vals = [];
    foreach ($row as $col => $v) {
        $cols[] = '"' . str_replace('"', '""', $col) . '"';
        $vals[] = sqlVal($pdo, $v);
    }
    $cols[] = 'geom';
    $vals[] = $ewkt === null ? 'NULL' : "ST_GeomFromEWKT(" . $pdo->quote($ewkt) . ")";

    echo "INSERT INTO structure_sanitaire (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
}

echo "COMMIT;\n";
exit;