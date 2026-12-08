<?php
require 'config.php';

function valeurs($pdo, $col, $table, $where = '', $params = []) {
    $sql = "SELECT DISTINCT $col FROM $table WHERE $col IS NOT NULL $where ORDER BY $col";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

$commune = $_GET['commune'] ?? '';

$quartiersWhere = '';
$quartiersParams = [];
if ($commune !== '' && $commune !== '*') {
    $quartiersWhere = 'AND commune = :commune';
    $quartiersParams = [':commune' => $commune];
}

// Milieux : URBAIN et RURAL, plus toute autre valeur présente dans les quartiers
$milieux = array_values(array_unique(array_merge(['URBAIN', 'RURAL'], valeurs($pdo, 'milieu', 'quartiers'))));
sort($milieux);

header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    "types"     => valeurs($pdo, 'type', 'structure_sanitaire'),
    
    // CORRECTION 1 : Les communes doivent venir de la table 'quartiers' 
    // pour être sûr de toutes les avoir, même celles sans structure.
    "communes"  => valeurs($pdo, 'commune', 'quartiers'), 
    
    // CORRECTION 2 : Les quartiers doivent venir de la table 'quartiers' (68) 
    // et non de 'structure_sanitaire' (57).
    "quartiers" => valeurs($pdo, 'quartier', 'quartiers', $quartiersWhere, $quartiersParams),
    
    "milieux"   => $milieux
]);